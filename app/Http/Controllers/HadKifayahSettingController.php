<?php

namespace App\Http\Controllers;

use App\Models\HadKifayahSetting;
use App\Models\ProfilAsnaf;
use App\Services\AuditLogger;
use App\Services\HadAlKifayahService;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        HadAlKifayahService::bustCache();

        $processed = 0;
        $changed = 0;

        ProfilAsnaf::query()
            ->orderBy('id')
            ->chunkById(100, function ($profiles) use (&$processed, &$changed) {
                foreach ($profiles as $profile) {
                    HadAlKifayahService::apply($profile);

                    if ($profile->isDirty()) {
                        $profile->save();
                        $changed++;
                    }

                    $processed++;
                }
            });

        AuditLogger::hadKifayahProfilesRecalculated(
            auth('web')->user(),
            $processed,
            $changed,
            $request,
        );

        return redirect()
            ->route('hadkifayah.settings')
            ->with('success', __('hadkifayah.settings.recalculated', [
                'processed' => $processed,
                'changed' => $changed,
            ]));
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
