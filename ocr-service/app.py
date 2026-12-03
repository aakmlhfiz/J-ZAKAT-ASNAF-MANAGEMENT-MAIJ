import os
import tempfile
from pathlib import Path

import numpy as np
from fastapi import FastAPI, File, Header, HTTPException, UploadFile
from pdf2image import convert_from_path
from paddleocr import PaddleOCR

app = FastAPI(title="J-ZAKAT PaddleOCR Service", version="1.0.0")

_service_token = os.getenv("OCR_SERVICE_TOKEN", "")
_max_mb = int(os.getenv("OCR_MAX_MB", "20"))
_lang = os.getenv("PADDLEOCR_LANG", "en")
_engine = None


def engine() -> PaddleOCR:
    global _engine
    if _engine is None:
        _engine = PaddleOCR(use_angle_cls=True, lang=_lang, show_log=False)
    return _engine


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


def run_ocr(image) -> list[dict]:
    result = engine().ocr(image, cls=True)
    lines: list[dict] = []
    for page in result or []:
        lines.extend(parse_page(page))
    return lines


@app.get("/health")
def health():
    return {
        "status": "ok",
        "service": "paddleocr",
        "language": _lang,
        "max_mb": _max_mb,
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

        chunks: list[list[dict]] = []

        if suffix == ".pdf":
            images = convert_from_path(tmp_path, dpi=200)
            for image in images:
                chunks.append(run_ocr(np.array(image.convert("RGB"))))
        else:
            chunks.append(run_ocr(tmp_path))

        all_lines = [line for page in chunks for line in page]
        confidence = (
            sum(line["confidence"] for line in all_lines) / len(all_lines)
            if all_lines else 0.0
        )

        return {
            "text": "\n".join(line["text"] for line in all_lines),
            "lines": all_lines,
            "pages": len(chunks),
            "confidence": round(confidence, 4),
            "tables": [],
        }
    except HTTPException:
        raise
    except Exception as exc:  # noqa: BLE001
        raise HTTPException(status_code=500, detail=f"OCR failed: {exc}") from exc
    finally:
        if tmp_path and os.path.exists(tmp_path):
            os.unlink(tmp_path)
