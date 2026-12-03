# J-ZAKAT PaddleOCR Service

Self-hosted OCR service for MAIJ assistance forms.

## Run with Docker

```bash
cd ocr-service
docker compose up -d --build
```

Check health:

```bash
curl http://127.0.0.1:8001/health
```

The first run downloads the PaddleOCR models into the `paddle-models` volume and may take several minutes.

## Laravel configuration

Add to `.env`:

```env
OCR_ENABLED=true
PADDLEOCR_URL=http://127.0.0.1:8001
PADDLEOCR_TOKEN=
PADDLEOCR_TIMEOUT=120
OCR_MAX_UPLOAD_KB=10240
OCR_CONFIDENCE_THRESHOLD=0.75
```

If `PADDLEOCR_TOKEN` is set, the same value must be set as `OCR_SERVICE_TOKEN` for the Docker service.

Optional service variables:

```env
OCR_SERVICE_TOKEN=
OCR_MAX_MB=20
PADDLEOCR_LANG=en
OCR_TABLES=true
```

## API

```text
POST /ocr
Content-Type: multipart/form-data
field: file
header: X-OCR-Token (optional)
```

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

- PDFs are rasterised at 200 DPI with `pdf2image`/Poppler.
- Malay forms use `PADDLEOCR_LANG=en` because Malay is not a separate PaddleOCR language model; the Latin model handles printed Malay text.
- PP-Structure table extraction is optional (`OCR_TABLES=true`). Some CPUs without AVX crash with `Illegal instruction`; keep it `false` on those machines.
- Field-to-form mapping lives in Laravel at `config/ocr_templates.php` (anchor labels and table rows).
- Handwritten text should always be reviewed manually.
- Keep the service on an internal network. Do not expose it publicly without a token.
