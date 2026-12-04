<?php

namespace App\Services\Ocr;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class OcrSystemStatus
{
    /**
     * @return array{service_healthy: bool, engine: ?string, language: ?string, tables: bool, pending_jobs: int, stalled: bool, error: ?string}
     */
    public static function snapshot(): array
    {
        $health = Cache::remember('ocr.service.health', now()->addSeconds(15), function (): array {
            try {
                return app(PaddleOcrClient::class)->healthDetails();
            } catch (\Throwable $e) {
                return ['healthy' => false, 'error' => $e->getMessage()];
            }
        });

        $pending = 0;

        try {
            $pending = DB::table('jobs')
                ->where('payload', 'like', '%ProcessOcrDocument%')
                ->count();
        } catch (\Throwable) {
            $pending = 0;
        }

        return [
            'service_healthy' => (bool) ($health['healthy'] ?? false),
            'engine' => $health['engine'] ?? null,
            'language' => $health['language'] ?? null,
            'tables' => (bool) ($health['tables'] ?? false),
            'pending_jobs' => $pending,
            'stalled' => $pending > 0,
            'error' => $health['error'] ?? null,
        ];
    }
}
