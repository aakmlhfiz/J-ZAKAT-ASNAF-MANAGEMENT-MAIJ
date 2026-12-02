<?php

namespace App\Jobs;

use App\Models\Admin;
use App\Models\ProfilAsnaf;
use App\Services\AuditLogger;
use App\Services\HadAlKifayahService;
use App\Services\NotificationService;
use App\Services\RealtimeService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class RecalculateHadKifayahProfiles implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public const PROGRESS_KEY = 'hadkifayah:recalculate:progress';

    public const LOCK_KEY = 'hadkifayah:recalculate:lock';

    public int $tries = 1;

    public int $timeout = 3600;

    public function __construct(
        public int $adminId,
        public ?string $ipAddress = null,
        public ?string $userAgent = null,
    ) {}

    public function handle(): void
    {
        $lock = Cache::lock(self::LOCK_KEY, 3600);

        if (! $lock->get()) {
            return;
        }

        $processed = 0;
        $changed = 0;
        $total = ProfilAsnaf::query()->count();
        $startedAt = now();

        $this->writeProgress([
            'status' => 'running',
            'total' => $total,
            'processed' => 0,
            'changed' => 0,
            'started_at' => $startedAt->toIso8601String(),
            'finished_at' => null,
            'error' => null,
        ]);

        try {
            HadAlKifayahService::bustCache();

            ProfilAsnaf::query()
                ->orderBy('id')
                ->chunkById(100, function ($profiles) use (&$processed, &$changed, $total, $startedAt) {
                    foreach ($profiles as $profile) {
                        HadAlKifayahService::apply($profile);

                        if ($profile->isDirty()) {
                            $profile->save();
                            $changed++;
                        }

                        $processed++;
                    }

                    $this->writeProgress([
                        'status' => 'running',
                        'total' => $total,
                        'processed' => $processed,
                        'changed' => $changed,
                        'started_at' => $startedAt->toIso8601String(),
                        'finished_at' => null,
                        'error' => null,
                    ]);
                });

            $finishedAt = now();
            $this->writeProgress([
                'status' => 'completed',
                'total' => $total,
                'processed' => $processed,
                'changed' => $changed,
                'started_at' => $startedAt->toIso8601String(),
                'finished_at' => $finishedAt->toIso8601String(),
                'error' => null,
            ]);

            RealtimeService::profile('recalculated', 0);
            RealtimeService::dashboard();

            $admin = Admin::query()->find($this->adminId);

            if ($admin) {
                AuditLogger::hadKifayahProfilesRecalculated($admin, $processed, $changed);

                NotificationService::notifyRole(
                    'admin',
                    'hadkifayah_recalculated',
                    __('hadkifayah.notification.recalculated_title'),
                    __('hadkifayah.notification.recalculated_body', [
                        'processed' => $processed,
                        'changed' => $changed,
                    ]),
                    'fa-solid fa-calculator',
                    'success',
                    route('hadkifayah.settings'),
                );
            }
        } catch (Throwable $e) {
            $this->writeProgress([
                'status' => 'failed',
                'total' => $total,
                'processed' => $processed,
                'changed' => $changed,
                'started_at' => $startedAt->toIso8601String(),
                'finished_at' => now()->toIso8601String(),
                'error' => $e->getMessage(),
            ]);

            Log::error('Kira semula Had Kifayah gagal.', [
                'admin_id' => $this->adminId,
                'processed' => $processed,
                'changed' => $changed,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        } finally {
            $lock->release();
        }
    }

    public function failed(Throwable $exception): void
    {
        $progress = Cache::get(self::PROGRESS_KEY, []);

        $this->writeProgress([
            'status' => 'failed',
            'total' => (int) ($progress['total'] ?? 0),
            'processed' => (int) ($progress['processed'] ?? 0),
            'changed' => (int) ($progress['changed'] ?? 0),
            'started_at' => $progress['started_at'] ?? now()->toIso8601String(),
            'finished_at' => now()->toIso8601String(),
            'error' => $exception->getMessage(),
        ]);
    }

    private function writeProgress(array $progress): void
    {
        Cache::put(self::PROGRESS_KEY, $progress, now()->addDay());

        RealtimeService::recalculationProgress($progress, $this->adminId);
    }
}
