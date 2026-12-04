import os
import re
import subprocess
import tempfile
from pathlib import Path

import numpy as np
from bs4 import BeautifulSoup
from fastapi import FastAPI, File, Form, Header, HTTPException, UploadFile
from PIL import Image
from paddleocr import PaddleOCR

try:
    from paddleocr import PPStructure
except ImportError:  # pragma: no cover - optional depending on PaddleOCR build
    PPStructure = None

app = FastAPI(title="J-ZAKAT OCR Service", version="1.2.0")

_service_token = os.getenv("OCR_SERVICE_TOKEN", "")
_max_mb = int(os.getenv("OCR_MAX_MB", "20"))
_lang = os.getenv("PADDLEOCR_LANG", "en")
_selected_engine = os.getenv("OCR_ENGINE", "paddle").strip().lower()
if _selected_engine not in ("paddle", "tesseract"):
    _selected_engine = "paddle"
_tesseract_lang = os.getenv("OCR_TESSERACT_LANG", "msa+eng")
_tesseract_psm = os.getenv("OCR_TESSERACT_PSM", "6")
_tesseract_dpi = int(os.getenv("OCR_TESSERACT_DPI", "300"))
_tables_enabled = os.getenv("OCR_TABLES", "true").lower() in ("1", "true", "yes")
_paddle_engine = None
_structure = None


def ocr_engine() -> PaddleOCR:
    global _paddle_engine
    if _paddle_engine is None:
        _paddle_engine = PaddleOCR(use_angle_cls=True, lang=_lang, show_log=False)
    return _paddle_engine


def structure_engine():
    global _structure
    if PPStructure is None:
        return None
    if _structure is None:
        _structure = PPStructure(show_log=False, image_orientation=True)
    return _structure


def check_token(token: str | None) -> None:
    if _service_token and token != _service_token:
        raise HTTPException(status_code=401, detail="Invalid OCR token")


def rasterize_pdf(path: str, dpi: int) -> list[Image.Image]:
    with tempfile.TemporaryDirectory() as tmp_dir:
        prefix = os.path.join(tmp_dir, "page")

        try:
            subprocess.run(
                ["pdftoppm", "-r", str(dpi), "-png", path, prefix],
                capture_output=True,
                text=True,
                check=True,
                timeout=300,
            )
        except FileNotFoundError as exc:
            raise RuntimeError("pdftoppm/Poppler is not installed") from exc
        except subprocess.CalledProcessError as exc:
            raise RuntimeError(exc.stderr.strip() or "PDF rasterisation failed") from exc

        files = sorted(
            Path(tmp_dir).glob("page-*.png"),
            key=lambda item: int(re.search(r"-(\d+)\.png$", item.name).group(1)),
        )

        return [Image.open(file).convert("RGB") for file in files]


def parse_page(page) -> list[dict]:
    lines = []
    for item in page or []:
        try:
            box, (text, confidence) = item
        except (TypeError, ValueError):
            continue
        if not text:
            continue
        lines.append({
            "text": str(text),
            "confidence": round(float(confidence), 4),
            "box": [[int(p[0]), int(p[1])] for p in box],
        })
    return lines


def table_rows(html: str | None) -> list[list[str]]:
    if not html:
        return []
    soup = BeautifulSoup(html, "html.parser")
    rows = []
    for tr in soup.find_all("tr"):
        cells = [c.get_text(" ", strip=True) for c in tr.find_all(["td", "th"])]
        if any(cells):
            rows.append(cells)
    return rows


def run_tesseract(image: Image.Image) -> list[dict]:
    with tempfile.NamedTemporaryFile(delete=False, suffix=".png") as tmp:
        image.save(tmp.name, dpi=(_tesseract_dpi, _tesseract_dpi))
        image_path = tmp.name

    try:
        try:
            result = subprocess.run(
                [
                    "tesseract",
                    image_path,
                    "stdout",
                    "-l",
                    _tesseract_lang,
                    "--psm",
                    _tesseract_psm,
                    "tsv",
                ],
                capture_output=True,
                text=True,
                timeout=300,
            )
        except FileNotFoundError as exc:
            raise RuntimeError("Tesseract binary is not installed") from exc
    finally:
        if os.path.exists(image_path):
            os.unlink(image_path)

    if result.returncode != 0:
        raise RuntimeError(result.stderr.strip() or "Tesseract failed")

    rows: list[dict] = []
    current_key = None
    current: dict | None = None

    for raw_line in result.stdout.splitlines():
        parts = raw_line.split("\t", 11)

        if len(parts) < 12 or parts[0] == "level":
            continue

        text = parts[11].strip()

        if text == "":
            continue

        try:
            confidence = float(parts[10])
            key = (int(parts[1]), int(parts[2]), int(parts[3]), int(parts[4]))
            left = int(parts[6])
            top = int(parts[7])
            width = int(parts[8])
            height = int(parts[9])
        except ValueError:
            continue

        if confidence < 0:
            continue

        if key != current_key:
            if current is not None:
                rows.append(current)
            current_key = key
            current = {
                "words": [],
                "confidences": [],
                "left": None,
                "top": None,
                "right": None,
                "bottom": None,
            }

        if current is None:
            continue

        current["words"].append(text)
        current["confidences"].append(confidence)
        current["left"] = left if current["left"] is None else min(current["left"], left)
        current["top"] = top if current["top"] is None else min(current["top"], top)
        current["right"] = left + width if current["right"] is None else max(current["right"], left + width)
        current["bottom"] = top + height if current["bottom"] is None else max(current["bottom"], top + height)

    if current is not None:
        rows.append(current)

    lines: list[dict] = []

    for row in rows:
        if not row["words"]:
            continue

        confidence = sum(row["confidences"]) / len(row["confidences"])
        lines.append({
            "text": " ".join(row["words"]),
            "confidence": round(confidence / 100, 4),
            "box": [
                [row["left"], row["top"]],
                [row["right"], row["top"]],
                [row["right"], row["bottom"]],
                [row["left"], row["bottom"]],
            ],
        })

    return lines


def run_ocr(image: Image.Image, engine: str) -> list[dict]:
    if engine == "tesseract":
        return run_tesseract(image)

    result = ocr_engine().ocr(np.array(image), cls=True)
    lines: list[dict] = []
    for page in result or []:
        lines.extend(parse_page(page))
    return lines


def run_tables(image: Image.Image, engine: str) -> list[dict]:
    if engine != "paddle" or not _tables_enabled:
        return []

    try:
        engine = structure_engine()

        if engine is None:
            return []

        regions = engine(np.array(image))
    except Exception:
        return []

    tables = []
    for region in regions or []:
        if region.get("type") != "table":
            continue
        res = region.get("res") or {}
        html = res.get("html") if isinstance(res, dict) else None
        tables.append({
            "bbox": region.get("bbox"),
            "html": html,
            "rows": table_rows(html),
        })
    return tables


@app.get("/health")
def health():
    return {
        "status": "ok",
        "service": "ocr",
        "engine": _selected_engine,
        "language": _tesseract_lang if _selected_engine == "tesseract" else _lang,
        "max_mb": _max_mb,
        "tables": _tables_enabled and _selected_engine == "paddle",
    }


@app.post("/ocr")
async def ocr(
    file: UploadFile = File(...),
    engine: str | None = Form(default=None),
    x_ocr_token: str | None = Header(default=None),
):
    check_token(x_ocr_token)

    selected_engine = (engine or _selected_engine).strip().lower()

    if selected_engine not in ("paddle", "tesseract"):
        selected_engine = _selected_engine

    data = await file.read()
    if len(data) > _max_mb * 1024 * 1024:
        raise HTTPException(status_code=413, detail=f"File exceeds {_max_mb} MB")

    suffix = Path(file.filename or "document").suffix.lower() or ".png"
    tmp_path = None

    try:
        with tempfile.NamedTemporaryFile(delete=False, suffix=suffix) as tmp:
            tmp.write(data)
            tmp_path = tmp.name

        dpi = _tesseract_dpi if selected_engine == "tesseract" else 200

        if suffix == ".pdf":
            images = rasterize_pdf(tmp_path, dpi)
        else:
            images = [Image.open(tmp_path).convert("RGB")]

        if not images:
            raise HTTPException(status_code=422, detail="No pages found in the document")

        all_lines: list[dict] = []
        page_sizes: list[dict] = []
        tables: list[dict] = []

        for index, image in enumerate(images, start=1):
            width, height = image.size
            page_sizes.append({"page": index, "width": width, "height": height})

            for line in run_ocr(image, selected_engine):
                line["page"] = index
                all_lines.append(line)

            for table in run_tables(image, selected_engine):
                table["page"] = index
                tables.append(table)

        confidence = (
            sum(line["confidence"] for line in all_lines) / len(all_lines)
            if all_lines else 0.0
        )

        return {
            "text": "\n".join(line["text"] for line in all_lines),
            "lines": all_lines,
            "page_sizes": page_sizes,
            "tables": tables,
            "pages": len(images),
            "confidence": round(confidence, 4),
            "engine": selected_engine,
        }
    except HTTPException:
        raise
    except Exception as exc:  # noqa: BLE001
        raise HTTPException(status_code=500, detail=f"OCR failed: {exc}") from exc
    finally:
        if tmp_path and os.path.exists(tmp_path):
            os.unlink(tmp_path)
