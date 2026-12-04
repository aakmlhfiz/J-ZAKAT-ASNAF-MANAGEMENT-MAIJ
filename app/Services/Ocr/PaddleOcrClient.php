<?php

namespace App\Services\Ocr;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PaddleOcrClient
{
    /**
     * @return array{text:string, lines:array, page_sizes:array, tables:array, pages:int, confidence:float, engine:string}
     */
    public function recognize(string $absolutePath, string $filename, string $mimeType, ?string $engine = null): array
    {
        if (! config('ocr.enabled')) {
            throw new RuntimeException('OCR is disabled. Set OCR_ENABLED=true and start the OCR service.');
        }

        $engine = in_array($engine, ['paddle', 'tesseract'], true)
            ? $engine
            : (string) config('ocr.engine', 'paddle');

        try {
            $response = Http::withHeaders($this->headers())
                ->acceptJson()
                ->timeout((int) config('ocr.timeout', 120))
                ->attach('file', fopen($absolutePath, 'r'), $filename, ['Content-Type' => $mimeType])
                ->post($this->endpoint('/ocr'), ['engine' => $engine]);
        } catch (ConnectionException $e) {
            throw new RuntimeException('OCR service is not reachable: '.$e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            throw new RuntimeException('OCR service failed with HTTP '.$response->status().': '.$response->body());
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw new RuntimeException('OCR service returned an invalid response.');
        }

        return [
            'text' => (string) ($payload['text'] ?? ''),
            'lines' => is_array($payload['lines'] ?? null) ? $payload['lines'] : [],
            'page_sizes' => is_array($payload['page_sizes'] ?? null) ? $payload['page_sizes'] : [],
            'tables' => is_array($payload['tables'] ?? null) ? $payload['tables'] : [],
            'pages' => (int) ($payload['pages'] ?? 1),
            'confidence' => (float) ($payload['confidence'] ?? 0),
            'engine' => (string) ($payload['engine'] ?? $engine),
        ];
    }

    /**
     * @return array{healthy: bool, engine: ?string, language: ?string, tables: bool, error?: string}
     */
    public function healthDetails(): array
    {
        try {
            $response = Http::withHeaders($this->headers())
                ->timeout(3)
                ->get($this->endpoint('/health'));

            $payload = $response->json();

            return [
                'healthy' => $response->successful(),
                'engine' => is_array($payload) ? ($payload['engine'] ?? null) : null,
                'language' => is_array($payload) ? ($payload['language'] ?? null) : null,
                'tables' => is_array($payload) ? (bool) ($payload['tables'] ?? false) : false,
            ];
        } catch (\Throwable $e) {
            return [
                'healthy' => false,
                'engine' => null,
                'language' => null,
                'tables' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function healthy(): bool
    {
        return (bool) ($this->healthDetails()['healthy'] ?? false);
    }

    /**
     * @return array<string, string>
     */
    private function headers(): array
    {
        $token = (string) config('ocr.token', '');

        return $token !== '' ? ['X-OCR-Token' => $token] : [];
    }

    private function endpoint(string $path): string
    {
        return rtrim((string) config('ocr.url'), '/').$path;
    }
}
