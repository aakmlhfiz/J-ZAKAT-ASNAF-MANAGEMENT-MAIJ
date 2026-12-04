# J-ZAKAT OCR Service

Self-hosted OCR service for MAIJ assistance forms. Supports **PaddleOCR** and **Tesseract** through the `OCR_ENGINE` setting.

## Run with Docker

```bash
cd ocr-service
cp .env.example .env
docker compose up -d --build
```

Check health:

```bash
curl http://127.0.0.1:8001/health
```

The first PaddleOCR run downloads the models into the `paddle-models` volume and may take several minutes.

Choose the engine before starting:

```bash
# PaddleOCR (default)
$env:OCR_ENGINE="paddle"

# Tesseract
$env:OCR_ENGINE="tesseract"

docker compose up -d --force-recreate
```

## Laravel configuration

Add to `.env`:

```env
OCR_ENABLED=true
PADDLEOCR_URL=http://127.0.0.1:8001
PADDLEOCR_TOKEN=
PADDLEOCR_TIMEOUT=900
OCR_MAX_UPLOAD_KB=10240
OCR_CONFIDENCE_THRESHOLD=0.75
```

If `PADDLEOCR_TOKEN` is set, the same value must be set as `OCR_SERVICE_TOKEN` for the Docker service.

Optional service variables:

```env
OCR_SERVICE_TOKEN=
OCR_MAX_MB=20
OCR_ENGINE=paddle            # paddle | tesseract
PADDLEOCR_LANG=en
OCR_TESSERACT_LANG=msa+eng
OCR_TESSERACT_PSM=12
OCR_TESSERACT_DPI=300
OCR_TABLES=false             # only used by PaddleOCR
```

## API

```text
POST /ocr
Content-Type: multipart/form-data
fields: file, engine (optional: paddle | tesseract)
header: X-OCR-Token (optional)
```

`engine` per request overrides `OCR_ENGINE`. The same service can process one document with PaddleOCR and another with Tesseract.

Response:

```json
{
  "text": "full text",
  "lines": [
    { "page": 1, "text": "NAMA: ALI", "confidence": 0.98, "box": [[0,0],[1,0],[1,1],[0,1]] }
  ],
  "page_sizes": [
    { "page": 1, "width": 1654, "height": 2339 }
  ],
  "pages": 1,
  "confidence": 0.93,
  "tables": [
    {
      "page": 1,
      "bbox": [0, 0, 100, 100],
      "rows": [["Bil", "Sumber Pendapatan", "RM"]]
    }
  ]
}
```

## Notes

- PDFs are rasterised at 200 DPI for PaddleOCR and 300 DPI for Tesseract.
- Malay forms use `PADDLEOCR_LANG=en` because Malay is not a separate PaddleOCR language model; the Latin model handles printed Malay text.
- Tesseract uses `OCR_TESSERACT_LANG=msa+eng` with the Debian `tesseract-ocr-msa` language pack.
- PP-Structure table extraction is optional (`OCR_TABLES=true`) and PaddleOCR-only. Some CPUs without AVX crash with `Illegal instruction`; keep it `false` on those machines.
- Tesseract does not produce PP-Structure tables. Section 6 and 10 are still read by the Laravel line-based fallback from OCR word positions.
- Field-to-form mapping lives in Laravel at `config/ocr_templates.php` (anchor labels and table rows).
- Handwritten text should always be reviewed manually.
- Keep the service on an internal network. Do not expose it publicly without a token.
