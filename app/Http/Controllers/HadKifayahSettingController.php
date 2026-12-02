<?php

namespace App\Http\Controllers;

use App\Jobs\RecalculateHadKifayahProfiles;
use App\Models\HadKifayahSetting;
use App\Models\ProfilAsnaf;
use App\Services\AuditLogger;
use App\Services\HadAlKifayahService;
use App\Services\NotificationService;
use App\Services\RealtimeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class HadKifayahSettingController extends Controller
{
    public function index(): View
    {
        $settings = HadKifayahSetting::with('updatedBy')
            ->orderBy('kategori')
            ->orderBy('lokasi')
            ->orderBy('status_rumah')
            ->get();
        $grouped = $settings->groupBy('kategori');
        $lastUpdated = $settings->sortByDesc('updated_at')->first();

        return view('hadkifayah-settings', [
            'grouped' => $grouped,
            'order' => $this->kategoriOrder(),
            'lastUpdated' => $lastUpdated,
            'isSuperAdmin' => $this->isSuperAdmin(),
            'recalculateProgress' => Cache::get(RecalculateHadKifayahProfiles::PROGRESS_KEY),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->ensureSuperAdmin();

        $data = $request->validate([
            'rows' => 'required|array',
            'rows.*.id' => 'required|integer|exists:had_kifayah_settings,id',
            'rows.*.nilai' => 'required|numeric|min:0',
            'rows.*.status' => 'required|in:active,inactive',
        ]);

        $admin = auth('web')->user();
        $changes = [];

        foreach ($data['rows'] as $row) {
            $setting = HadKifayahSetting::find($row['id']);

            if (! $setting) {
                continue;
            }

            $newValue = (float) $row['nilai'];
            $newStatus = (string) $row['status'];

            if ((float) $setting->nilai === $newValue && $setting->status === $newStatus) {
                continue;
            }

            $changes[] = [
                'id' => $setting->id,
                'kategori' => $setting->kategori,
                'lokasi' => $setting->lokasi,
                'status_rumah' => $setting->status_rumah,
                'old_nilai' => (float) $setting->nilai,
                'new_nilai' => $newValue,
                'old_status' => $setting->status,
                'new_status' => $newStatus,
            ];

            $setting->update([
                'nilai' => $newValue,
                'status' => $newStatus,
                'updated_by_admin_id' => $admin->id,
            ]);
        }

        HadAlKifayahService::bustCache();

        if ($changes === []) {
            return redirect()
                ->route('hadkifayah.settings')
                ->with('success', __('hadkifayah.settings.no_changes'));
        }

        AuditLogger::hadKifayahRatesUpdated($admin, $changes, $request);

        RealtimeService::hadKifayah('rates_updated', ['changed' => count($changes)]);

        $ketuaKeluargaChange = collect($changes)->first(fn ($change) => $change['kategori'] === HadAlKifayahService::CATEGORY_HEAD);
        $nilaiKetua = $ketuaKeluargaChange
            ? number_format((float) $ketuaKeluargaChange['new_nilai'], 2)
            : null;

        NotificationService::notifyRoles(
            ['admin', 'pegawai'],
            'had_kifayah_updated',
            __('hadkifayah.notification.updated_title'),
            $nilaiKetua
                ? __('hadkifayah.notification.updated_body', [
                    'value' => $nilaiKetua,
                    'time' => now()->locale(app()->getLocale())->diffForHumans(),
                ])
                : now()->locale(app()->getLocale())->diffForHumans(),
            'fa-solid fa-calculator',
            'primary',
            route('hadkifayah.settings')
        );

        return redirect()
            ->route('hadkifayah.settings')
            ->with('success', __('hadkifayah.settings.updated'));
    }

    public function recalculate(Request $request): RedirectResponse
    {
        $this->ensureSuperAdmin();

        $progress = Cache::get(RecalculateHadKifayahProfiles::PROGRESS_KEY);
        $status = $progress['status'] ?? null;
        $startedAt = isset($progress['started_at']) ? Carbon::parse($progress['started_at']) : null;
        $staleAfter = $status === 'running' ? 120 : 15;

        if (in_array($status, ['queued', 'running'], true)
            && $startedAt
            && $startedAt->gt(now()->subMinutes($staleAfter))) {
            return redirect()
                ->route('hadkifayah.settings')
                ->with('error', __('hadkifayah.settings.recalculate_running'));
        }

        HadAlKifayahService::bustCache();

        $progress = [
            'status' => 'queued',
            'total' => ProfilAsnaf::query()->count(),
            'processed' => 0,
            'changed' => 0,
            'started_at' => now()->toIso8601String(),
            'finished_at' => null,
            'error' => null,
        ];

        Cache::put(RecalculateHadKifayahProfiles::PROGRESS_KEY, $progress, now()->addDay());
        RealtimeService::recalculationProgress($progress, (int) auth('web')->id());

        RecalculateHadKifayahProfiles::dispatch(
            (int) auth('web')->id(),
            $request->ip(),
            $request->userAgent(),
        );

        return redirect()
            ->route('hadkifayah.settings')
            ->with('success', __('hadkifayah.settings.recalculate_queued'));
    }

    private function kategoriOrder(): array
    {
        return HadAlKifayahService::categories();
    }

    private function isSuperAdmin(): bool
    {
        $email = auth('web')->user()?->email;

        return $email !== null && in_array($email, (array) config('app.super_admin_emails'), true);
    }

    private function ensureSuperAdmin(): void
    {
        abort_unless($this->isSuperAdmin(), 403, 'Akses terhad kepada Super Admin sahaja.');
    }
}
