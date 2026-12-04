<?php

return [
    /*
    |--------------------------------------------------------------------------
    | OCR service
    |--------------------------------------------------------------------------
    |
    | Self-hosted PaddleOCR service (see ocr-service/). OCR is optional and
    | disabled by default so local installs and tests do not require Python.
    |
    */
    'enabled' => env('OCR_ENABLED', false),

    'url' => env('PADDLEOCR_URL', 'http://127.0.0.1:8001'),

    'engine' => env('OCR_ENGINE', 'paddle'),

    'token' => env('PADDLEOCR_TOKEN'),

    'timeout' => (int) env('PADDLEOCR_TIMEOUT', 900),

    'max_upload_kb' => (int) env('OCR_MAX_UPLOAD_KB', 10240),

    'confidence_threshold' => (float) env('OCR_CONFIDENCE_THRESHOLD', 0.75),
];
