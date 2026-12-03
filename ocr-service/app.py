import os
import tempfile
from pathlib import Path

import numpy as np
from bs4 import BeautifulSoup
from fastapi import FastAPI, File, Header, HTTPException, UploadFile
from pdf2image import convert_from_path
from PIL import Image
from paddleocr import PaddleOCR

try:
    from paddleocr import PPStructure
except ImportError:  # pragma: no cover - optional depending on PaddleOCR build
    PPStructure = None

app = FastAPI(title="J-ZAKAT PaddleOCR Service", version="1.1.0")

_service_token = os.getenv("OCR_SERVICE_TOKEN", "")
_max_mb = int(os.getenv("OCR_MAX_MB", "20"))
_lang = os.getenv("PADDLEOCR_LANG", "en")
_tables_enabled = os.getenv("OCR_TABLES", "true").lower() in ("1", "true", "yes")
_engine = None
_structure = None


def ocr_engine() -> PaddleOCR:
    global _engine
    if _engine is None:
        _engine = PaddleOCR(use_angle_cls=True, lang=_lang, show_log=False)
    return _engine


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


def run_ocr(image: Image.Image) -> list[dict]:
    result = ocr_engine().ocr(np.array(image), cls=True)
    lines: list[dict] = []
    for page in result or []:
        lines.extend(parse_page(page))
    return lines


def run_tables(image: Image.Image) -> list[dict]:
    if not _tables_enabled:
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
        "service": "paddleocr",
        "language": _lang,
        "max_mb": _max_mb,
        "tables": _tables_enabled,
    }


@app.post("/ocr")
async def ocr(file: UploadFile = File(...), x_ocr_token: str | None = Header(default=None)):
    check_token(x_ocr_token)

    data = await file.read()
    if len(data) > _max_mb * 1024 * 1024:
        raise HTTPException(status_code=413, detail=f"File exceeds {_max_mb} MB")

    suffix = Path(file.filename or "document").suffix.lower() or ".png"
    tmp_path = None

    try:
        with tempfile.NamedTemporaryFile(delete=False, suffix=suffix) as tmp:
            tmp.write(data)
            tmp_path = tmp.name

        if suffix == ".pdf":
            images = [image.convert("RGB") for image in convert_from_path(tmp_path, dpi=200)]
        else:
            images = [Image.open(tmp_path).convert("RGB")]

        all_lines: list[dict] = []
        page_sizes: list[dict] = []
        tables: list[dict] = []

        for index, image in enumerate(images, start=1):
            width, height = image.size
            page_sizes.append({"page": index, "width": width, "height": height})

            for line in run_ocr(image):
                line["page"] = index
                all_lines.append(line)

            for table in run_tables(image):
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
        }
    except HTTPException:
        raise
    except Exception as exc:  # noqa: BLE001
        raise HTTPException(status_code=500, detail=f"OCR failed: {exc}") from exc
    finally:
        if tmp_path and os.path.exists(tmp_path):
            os.unlink(tmp_path)
