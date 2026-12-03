<?php

namespace App\Services\Ocr;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PaddleOcrClient
{
    /**
     * @return array{text:string, lines:array, page_sizes:array, tables:array, pages:int, confidence:float}
     */
    public function recognize(string $absolutePath, string $filename, string $mimeType): array
    {
        if (! config('ocr.enabled')) {
            throw new RuntimeException('OCR is disabled. Set OCR_ENABLED=true and start the PaddleOCR service.');
        }

        try {
            $response = Http::withHeaders($this->headers())
                ->acceptJson()
                ->timeout((int) config('ocr.timeout', 120))
                ->attach('file', fopen($absolutePath, 'r'), $filename, ['Content-Type' => $mimeType])
                ->post($this->endpoint('/ocr'));
        } catch (ConnectionException $e) {
            throw new RuntimeException('PaddleOCR service is not reachable: '.$e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            throw new RuntimeException('PaddleOCR failed with HTTP '.$response->status().': '.$response->body());
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw new RuntimeException('PaddleOCR returned an invalid response.');
        }

        return [
            'text' => (string) ($payload['text'] ?? ''),
            'lines' => is_array($payload['lines'] ?? null) ? $payload['lines'] : [],
            'page_sizes' => is_array($payload['page_sizes'] ?? null) ? $payload['page_sizes'] : [],
            'tables' => is_array($payload['tables'] ?? null) ? $payload['tables'] : [],
            'pages' => (int) ($payload['pages'] ?? 1),
            'confidence' => (float) ($payload['confidence'] ?? 0),
        ];
    }

    public function healthy(): bool
    {
        try {
            return Http::withHeaders($this->headers())
                ->timeout(5)
                ->get($this->endpoint('/health'))
                ->successful();
        } catch (\Throwable) {
            return false;
        }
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
