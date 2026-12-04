<?php

namespace App\Jobs;

use App\Models\OcrDocument;
use App\Services\Ocr\OcrFieldExtractor;
use App\Services\Ocr\PaddleOcrClient;
use App\Services\RealtimeService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProcessOcrDocument implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 900;

    public function __construct(public int $documentId) {}

    public function handle(PaddleOcrClient $client): void
    {
        $document = OcrDocument::find($this->documentId);

        if (! $document) {
            return;
        }

        $document->update([
            'status' => 'processing',
            'error_message' => null,
        ]);

        RealtimeService::resource('ocr', 'processing', $document->id);

        try {
            $disk = Storage::disk('local');

            if (! $disk->exists($document->stored_path)) {
                throw new \RuntimeException('Fail OCR tidak dijumpai dalam storan.');
            }

            $result = $client->recognize(
                $disk->path($document->stored_path),
                $document->original_filename,
                $document->mime_type,
                $document->engine ?: (string) config('ocr.engine', 'paddle'),
            );

            $fields = OcrFieldExtractor::extract($result);
            $sections = collect($fields)->groupBy('section')->map->values()->all();

            $document->fields()->delete();

            foreach ($fields as $field) {
                $document->fields()->create($field);
            }

            $document->update([
                'status' => 'completed',
                'page_count' => $result['pages'] ?: 1,
                'confidence' => round((float) $result['confidence'], 2),
                'raw_result' => $result,
                'sections' => $sections,
                'error_message' => null,
            ]);

            RealtimeService::resource('ocr', 'completed', $document->id);
        } catch (Throwable $e) {
            $document->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            RealtimeService::resource('ocr', 'failed', $document->id);

            Log::error('OCR dokumen gagal diproses.', [
                'document_id' => $document->id,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    public function failed(Throwable $exception): void
    {
        OcrDocument::whereKey($this->documentId)->update([
            'status' => 'failed',
            'error_message' => $exception->getMessage(),
            'updated_at' => now(),
        ]);
    }
}
