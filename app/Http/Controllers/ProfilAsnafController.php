<?php

namespace App\Http\Controllers;

use App\Models\ProfilAsnaf;
use App\Services\AuditLogger;
use App\Services\EligibilityService;
use App\Services\HadAlKifayahService;
use App\Services\NotificationService;
use App\Services\RealtimeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfilAsnafController extends Controller
{
    public function index(): View
    {
        return view('profilasnaf', [
            'rates' => HadAlKifayahService::ratesMap(),
        ]);
    }

    public function create(): View
    {
        return view('profilasnaf', [
            'rates' => HadAlKifayahService::ratesMap(),
        ]);
    }

    public function preview(Request $request): JsonResponse
    {
        $data = $request->validate($this->financialRules());

        $result = HadAlKifayahService::calculate([
            'pendapatan_pemohon' => (float) ($data['pendapatan'] ?? 0),
            'pendapatan_pasangan' => (float) ($data['pendapatan_pasangan'] ?? 0),
            'pendapatan_lain' => (float) ($data['pendapatan_lain'] ?? 0),
            'lokasi' => $data['lokasi'] ?? 'bandar',
            'status_rumah' => $data['status_rumah'] ?? 'percuma',
            'n_dewasa' => (int) ($data['n_isteri_suami'] ?? 0)
                + (int) ($data['n_ibu_bapa'] ?? 0)
                + (int) ($data['n_dewasa_tidak_bekerja'] ?? 0)
                + (int) ($data['n_dewasa_bekerja_tanggung'] ?? 0),
            'n_dewasa_bersekolah' => (int) ($data['n_ipt'] ?? 0),
            'n_remaja_bersekolah' => (int) ($data['n_remaja'] ?? 0),
            'n_kanak_bersekolah' => (int) ($data['n_kanak_rendah'] ?? 0)
                + (int) ($data['n_kanak_tadika'] ?? 0),
            'n_kanak_tidak_bersekolah' => (int) ($data['n_kanak_tidak_bersekolah'] ?? 0),
            'n_kanak_bawah_5' => (int) ($data['n_kanak_bawah_5'] ?? 0),
        ]);

        return response()->json($result);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rulesForProfil());

        $data = $this->withDefaults($data);

        $profil = new ProfilAsnaf($data);
        EligibilityService::apply($profil);
        $profil->save();

        RealtimeService::profile('created', $profil->id);
        RealtimeService::dashboard();

        AuditLogger::applicationCreated(auth('web')->user(), $profil, $request);

        NotificationService::notifyRoles(
            ['admin', 'pegawai'],
            'application_new',
            __('asnaf.notifications.application_new_title'),
            __('asnaf.notifications.application_new_body', [
                'name' => $profil->nama,
                'time' => now()->subMinutes(rand(0, 5))->locale(app()->getLocale())->diffForHumans(),
            ]),
            'fa-solid fa-user-plus',
            'success',
            route('viewprofile', $profil->ic)
        );

        return redirect()
            ->route('viewprofile', $profil->ic)
            ->with('success', __('asnaf.flash.created', [
                'status' => $this->statusLabel($profil),
                'score' => $profil->ai_score,
            ]));
    }

    public function edit(string $ic): View
    {
        $profil = ProfilAsnaf::where('ic', $ic)->firstOrFail();

        return view('profilasnaf', [
            'profil' => $profil,
            'mode' => 'edit',
            'rates' => HadAlKifayahService::ratesMap(),
        ]);
    }

    public function update(Request $request, string $ic): RedirectResponse
    {
        $profil = ProfilAsnaf::where('ic', $ic)->firstOrFail();

        $data = $request->validate($this->rulesForProfil($profil->id));

        $data = $this->withDefaults($data);

        $profil->fill($data);
        EligibilityService::apply($profil);
        $profil->save();

        RealtimeService::profile('updated', $profil->id);
        RealtimeService::dashboard();

        AuditLogger::applicationUpdated(auth('web')->user(), $profil, $request);

        return redirect()
            ->route('viewprofile', $profil->ic)
            ->with('success', __('asnaf.flash.updated', [
                'status' => $this->statusLabel($profil),
                'score' => $profil->ai_score,
            ]));
    }

    public function destroy(string $ic): RedirectResponse
    {
        $profil = ProfilAsnaf::where('ic', $ic)->firstOrFail();
        $profil->delete();

        RealtimeService::profile('deleted', $profil->id);
        RealtimeService::dashboard();

        return redirect()
            ->route('viewprofile.index')
            ->with('success', __('asnaf.flash.deleted', ['name' => $profil->nama]));
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $request->input('ids', []);

        if (empty($ids)) {
            return redirect()->route('viewprofile.index')->with('error', __('asnaf.flash.no_selection'));
        }

        $count = ProfilAsnaf::destroy($ids);

        RealtimeService::profile('bulk_deleted', 0);
        RealtimeService::dashboard();

        return redirect()->route('viewprofile.index')->with('success', __('asnaf.flash.bulk_deleted', ['count' => $count]));
    }

    private function statusLabel(ProfilAsnaf $profil): string
    {
        $key = 'common.status.'.str_replace('-', '_', $profil->statusSlug());

        return trans()->has($key) ? __($key) : (string) $profil->status_kelayakan;
    }

    private function rulesForProfil(?int $excludeId = null): array
    {
        $icUnique = $excludeId
            ? "unique:profil_asnafs,ic,{$excludeId}"
            : 'unique:profil_asnafs,ic';

        return [
            'nama' => 'required|string|max:255',
            'ic' => "required|string|max:255|{$icUnique}",
            'ic_ketua_rumah' => 'nullable|string|max:255',
            'hubungan' => 'nullable|string|max:255',
            'telefon' => 'nullable|string|max:255',
            'alamat' => 'nullable|string',
            'pendapatan' => 'nullable|numeric|min:0',
            'pendapatan_pasangan' => 'nullable|numeric|min:0',
            'pendapatan_lain' => 'nullable|numeric|min:0',
            'lokasi' => 'nullable|in:bandaraya,bandar,luar_bandar',
            'status_rumah' => 'nullable|in:percuma,berbayar',
            'bilangan_tanggungan' => 'nullable|integer|min:0',
            'sewa' => 'nullable|numeric|min:0',
            'utiliti' => 'nullable|numeric|min:0',
            'n_isteri_suami' => 'nullable|integer|min:0|max:20',
            'n_ibu_bapa' => 'nullable|integer|min:0|max:20',
            'n_dewasa_tidak_bekerja' => 'nullable|integer|min:0|max:20',
            'n_dewasa_bekerja_tanggung' => 'nullable|integer|min:0|max:20',
            'n_ipt' => 'nullable|integer|min:0|max:20',
            'n_remaja' => 'nullable|integer|min:0|max:20',
            'n_kanak_rendah' => 'nullable|integer|min:0|max:20',
            'n_kanak_tadika' => 'nullable|integer|min:0|max:20',
            'n_kanak_tidak_bersekolah' => 'nullable|integer|min:0|max:20',
            'n_kanak_bawah_5' => 'nullable|integer|min:0|max:20',
            'perumahan' => 'nullable|in:sendiri,sewa',
            'pengangkutan_input' => 'nullable|numeric|min:0',
            'perubatan_input' => 'nullable|numeric|min:0',
        ];
    }

    private function withDefaults(array $data): array
    {
        $defaults = [
            'pendapatan_pasangan' => 0, 'pendapatan_lain' => 0,
            'lokasi' => 'bandar', 'status_rumah' => 'percuma',
            'n_isteri_suami' => 0, 'n_ibu_bapa' => 0,
            'n_dewasa_tidak_bekerja' => 0, 'n_dewasa_bekerja_tanggung' => 0,
            'n_ipt' => 0, 'n_remaja' => 0, 'n_kanak_rendah' => 0, 'n_kanak_tadika' => 0,
            'n_kanak_tidak_bersekolah' => 0, 'n_kanak_bawah_5' => 0,
            'perumahan' => 'sendiri',
            'pengangkutan_input' => 0, 'perubatan_input' => 0,
        ];
        foreach ($defaults as $k => $v) {
            $data[$k] = $data[$k] ?? $v;
        }

        return $data;
    }

    private function financialRules(): array
    {
        return [
            'pendapatan' => 'nullable|numeric|min:0',
            'pendapatan_pasangan' => 'nullable|numeric|min:0',
            'pendapatan_lain' => 'nullable|numeric|min:0',
            'lokasi' => 'nullable|in:bandaraya,bandar,luar_bandar',
            'status_rumah' => 'nullable|in:percuma,berbayar',
            'n_isteri_suami' => 'nullable|integer|min:0|max:20',
            'n_ibu_bapa' => 'nullable|integer|min:0|max:20',
            'n_dewasa_tidak_bekerja' => 'nullable|integer|min:0|max:20',
            'n_dewasa_bekerja_tanggung' => 'nullable|integer|min:0|max:20',
            'n_ipt' => 'nullable|integer|min:0|max:20',
            'n_remaja' => 'nullable|integer|min:0|max:20',
            'n_kanak_rendah' => 'nullable|integer|min:0|max:20',
            'n_kanak_tadika' => 'nullable|integer|min:0|max:20',
            'n_kanak_tidak_bersekolah' => 'nullable|integer|min:0|max:20',
            'n_kanak_bawah_5' => 'nullable|integer|min:0|max:20',
        ];
    }
}
