<?php

namespace App\Services;

use App\Models\HadKifayahSetting;
use App\Models\ProfilAsnaf;
use Illuminate\Support\Facades\Cache;

class HadAlKifayahService
{
    public const CACHE_KEY = 'had_kifayah_settings:active';

    public const CACHE_TTL = 300;

    public const STATUS_LAYAK = 'Layak';

    public const STATUS_TIDAK_LAYAK = 'Tidak Layak';

    public const STATUS_DALAM_SEMAKAN = 'Dalam Semakan';

    public const CATEGORY_HEAD = 'Ketua Keluarga';

    public const CATEGORY_ADULT = 'Dewasa';

    public const CATEGORY_ADULT_STUDY = 'Dewasa Bersekolah';

    public const CATEGORY_TEEN = 'Remaja Bersekolah';

    public const CATEGORY_CHILD_SCHOOL = 'Kanak-Kanak Bersekolah';

    public const CATEGORY_CHILD_NOT_SCHOOL = 'Kanak-Kanak Tidak Bersekolah';

    public const CATEGORY_CHILD_UNDER_5 = 'Kanak-Kanak Bawah 5';

    public static function categories(): array
    {
        return [
            self::CATEGORY_HEAD,
            self::CATEGORY_ADULT,
            self::CATEGORY_ADULT_STUDY,
            self::CATEGORY_TEEN,
            self::CATEGORY_CHILD_SCHOOL,
            self::CATEGORY_CHILD_NOT_SCHOOL,
            self::CATEGORY_CHILD_UNDER_5,
        ];
    }

    public static function locations(): array
    {
        return ['bandaraya', 'bandar', 'luar_bandar'];
    }

    public static function houseStatuses(): array
    {
        return ['percuma', 'berbayar'];
    }

    /**
     * All active MAIJ rate rows.
     *
     * @return array<int, array{kategori:string, subkategori:?string, lokasi:string, status_rumah:string, nilai:float}>
     */
    public static function active(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function () {
            return HadKifayahSetting::active()
                ->get(['kategori', 'subkategori', 'lokasi', 'status_rumah', 'nilai'])
                ->map(fn ($s) => [
                    'kategori' => (string) $s->kategori,
                    'subkategori' => $s->subkategori !== null ? (string) $s->subkategori : null,
                    'lokasi' => (string) ($s->lokasi ?? 'bandar'),
                    'status_rumah' => (string) ($s->status_rumah ?? 'percuma'),
                    'nilai' => (float) $s->nilai,
                ])
                ->all();
        });
    }

    public static function bustCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Look up a MAIJ rate for a category, location and house status.
     */
    public static function getRate(
        string $category,
        string $location = 'bandar',
        string $houseStatus = 'percuma',
    ): float {
        $location = in_array($location, self::locations(), true) ? $location : 'bandar';
        $houseStatus = in_array($houseStatus, self::houseStatuses(), true) ? $houseStatus : 'percuma';

        foreach (self::active() as $row) {
            if ($row['kategori'] === $category
                && $row['lokasi'] === $location
                && $row['status_rumah'] === $houseStatus) {
                return (float) $row['nilai'];
            }
        }

        foreach (self::active() as $row) {
            if ($row['kategori'] === $category) {
                return (float) $row['nilai'];
            }
        }

        return 0.0;
    }

    /**
     * Whether every category present in the household has a configured rate.
     *
     * When $counts is null, the legacy behaviour requires all categories to
     * have a rate. Callers that know the household composition should pass
     * their counts so categories with zero members do not block a decision.
     *
     * @param  array<string, int>|null  $counts
     */
    public static function ratesConfigured(
        string $location = 'bandar',
        string $houseStatus = 'percuma',
        ?array $counts = null,
    ): bool {
        if ($counts === null) {
            $counts = array_fill_keys(self::categories(), 1);
        }

        foreach ($counts as $category => $count) {
            if ((int) $count > 0 && self::getRate($category, $location, $houseStatus) <= 0) {
                return false;
            }
        }

        return true;
    }

    /**
     * Flat rate map for the selected location/status, used by UI hints.
     *
     * @return array<string, float>
     */
    public static function ratesMap(?string $location = null, ?string $houseStatus = null): array
    {
        $location ??= 'bandar';
        $houseStatus ??= 'percuma';

        $adult = self::getRate(self::CATEGORY_ADULT, $location, $houseStatus);
        $child = self::getRate(self::CATEGORY_CHILD_SCHOOL, $location, $houseStatus);

        // Keep the legacy shape for the existing calculator hints while the
        // MAIJ fields are progressively moved into the main forms.
        return [
            'Ketua Keluarga' => self::getRate(self::CATEGORY_HEAD, $location, $houseStatus),
            'Dewasa' => [
                'Isteri / Suami' => $adult,
                'Ibu Bapa Tanggungan' => $adult,
                'Dewasa Tidak Bekerja' => $adult,
                'Dewasa Bekerja Tetapi Masih Ditanggung' => $adult,
            ],
            'IPT' => self::getRate(self::CATEGORY_ADULT_STUDY, $location, $houseStatus),
            'Remaja' => self::getRate(self::CATEGORY_TEEN, $location, $houseStatus),
            'Kanak-Kanak' => [
                'Sekolah Rendah' => $child,
                'Tadika' => $child,
            ],
            'Rumah Sewa' => 0.0,
            'Utiliti' => 0.0,
            'Pengangkutan' => 0.0,
            'Perubatan' => 0.0,
        ];
    }

    /**
     * MAIJ Had Kifayah calculation.
     *
     * Input supports the new MAIJ keys and the legacy keys so existing callers
     * (portal calculator and AI tools) continue to work during migration.
     *
     * @return array{pendapatan_total:float, had_kifayah_total:float, baki:float, status:string, asnaf_category:string, income_ratio:?float, confidence:int, recommendation:string, reasoning:array<int,string>, breakdown:array<int,array{key:string,label:string,count:int,nilai:float,subtotal:float}>, rates_configured:bool, lokasi:string, status_rumah:string, kos_perubatan:float, jumlah_nilai_perubatan:?float, bantuan_perubatan:float}
     */
    public static function calculate(array $input): array
    {
        $pendapatanPemohon = (float) ($input['pendapatan_pemohon'] ?? $input['pendapatan'] ?? 0);
        $pendapatanPasangan = (float) ($input['pendapatan_pasangan'] ?? $input['spouse_income'] ?? 0);
        $pendapatanAnak = (float) ($input['pendapatan_anak'] ?? 0);
        $pendapatanLain = (float) ($input['pendapatan_lain'] ?? $input['other_income'] ?? 0);

        $pendapatanTotal = $pendapatanPemohon + $pendapatanPasangan + $pendapatanAnak + $pendapatanLain;

        $lokasi = (string) ($input['lokasi'] ?? 'bandar');
        if (! in_array($lokasi, self::locations(), true)) {
            $lokasi = 'bandar';
        }

        $statusRumah = (string) ($input['status_rumah'] ?? '');
        if (! in_array($statusRumah, self::houseStatuses(), true)) {
            $statusRumah = (($input['perumahan'] ?? 'sendiri') === 'sewa') ? 'berbayar' : 'percuma';
        }

        $nDewasa = (int) ($input['n_dewasa'] ?? (
            (int) ($input['n_isteri_suami'] ?? 0)
            + (int) ($input['n_ibu_bapa'] ?? 0)
            + (int) ($input['n_dewasa_tidak_bekerja'] ?? 0)
            + (int) ($input['n_dewasa_bekerja_tanggung'] ?? 0)
        ));
        $nDewasaBersekolah = (int) ($input['n_dewasa_bersekolah'] ?? $input['n_ipt'] ?? 0);
        $nRemaja = (int) ($input['n_remaja_bersekolah'] ?? $input['n_remaja'] ?? 0);
        $nKanakBersekolah = (int) ($input['n_kanak_bersekolah'] ?? (
            (int) ($input['n_kanak_rendah'] ?? 0)
            + (int) ($input['n_kanak_tadika'] ?? 0)
        ));
        $nKanakTidakBersekolah = (int) ($input['n_kanak_tidak_bersekolah'] ?? 0);
        $nKanakBawah5 = (int) ($input['n_kanak_bawah_5'] ?? 0);

        $counts = [
            self::CATEGORY_HEAD => 1,
            self::CATEGORY_ADULT => max(0, $nDewasa),
            self::CATEGORY_ADULT_STUDY => max(0, $nDewasaBersekolah),
            self::CATEGORY_TEEN => max(0, $nRemaja),
            self::CATEGORY_CHILD_SCHOOL => max(0, $nKanakBersekolah),
            self::CATEGORY_CHILD_NOT_SCHOOL => max(0, $nKanakTidakBersekolah),
            self::CATEGORY_CHILD_UNDER_5 => max(0, $nKanakBawah5),
        ];

        $breakdown = [];
        $hadKifayahTotal = 0.0;

        foreach ($counts as $category => $count) {
            $rate = self::getRate($category, $lokasi, $statusRumah);
            $subtotal = $count * $rate;
            $hadKifayahTotal += $subtotal;

            $breakdown[] = [
                'key' => $category,
                'label' => __('hadkifayah.categories.'.$category),
                'count' => $count,
                'nilai' => round($rate, 2),
                'subtotal' => round($subtotal, 2),
            ];
        }

        $ratesConfigured = self::ratesConfigured($lokasi, $statusRumah, $counts);
        $baki = $pendapatanTotal - $hadKifayahTotal;

        $incomeRatio = $hadKifayahTotal > 0 ? $pendapatanTotal / $hadKifayahTotal : null;
        $asnafCategory = 'dalam_semakan';

        if ($ratesConfigured && $incomeRatio !== null) {
            $asnafCategory = match (true) {
                $incomeRatio < 0.5 => 'fakir',
                $incomeRatio < 1.0 => 'miskin',
                default => 'tidak_layak',
            };
        }

        $kosPerubatan = max(0.0, (float) ($input['kos_sebut_harga_perubatan'] ?? $input['perubatan_input'] ?? 0));
        $jumlahNilaiPerubatan = ($ratesConfigured && $kosPerubatan > 0)
            ? round($pendapatanTotal - $hadKifayahTotal - $kosPerubatan, 2)
            : null;
        $bantuanPerubatan = 0.0;

        if ($jumlahNilaiPerubatan !== null && $jumlahNilaiPerubatan < 0) {
            $bantuanPerubatan = match (true) {
                $jumlahNilaiPerubatan >= -500 => 300.0,
                $jumlahNilaiPerubatan >= -1000 => 500.0,
                $jumlahNilaiPerubatan >= -1500 => 700.0,
                default => 1000.0,
            };
        }

        if (! $ratesConfigured) {
            $status = self::STATUS_DALAM_SEMAKAN;
            $confidence = 0;
            $recommendation = __('service.hadkifayah.recommendation.rates_missing');
            $reasoning = [__('service.hadkifayah.reasoning.rates_missing')];
        } else {
            $status = ($baki < 0) ? self::STATUS_LAYAK : self::STATUS_TIDAK_LAYAK;
            $gapPct = ($hadKifayahTotal > 0) ? (abs($baki) / $hadKifayahTotal) * 100 : 0.0;
            $confidence = (int) max(50, min(99, round(50 + $gapPct * 0.5)));
            $recommendation = ($status === self::STATUS_LAYAK)
                ? __('service.hadkifayah.recommendation.eligible')
                : __('service.hadkifayah.recommendation.not_eligible');

            $totalTanggungan = array_sum($counts) - 1;
            $reasoning = [];
            $reasoning[] = ($baki < 0)
                ? __('service.hadkifayah.reasoning.income_below', [
                    'income' => number_format($pendapatanTotal, 2),
                    'threshold' => number_format($hadKifayahTotal, 2),
                ])
                : __('service.hadkifayah.reasoning.income_not_below', [
                    'income' => number_format($pendapatanTotal, 2),
                    'threshold' => number_format($hadKifayahTotal, 2),
                ]);
            $reasoning[] = ($totalTanggungan >= 3)
                ? __('service.hadkifayah.reasoning.dependants_high', ['count' => $totalTanggungan])
                : __('service.hadkifayah.reasoning.dependants_low', ['count' => $totalTanggungan]);
            if ($baki < 0) {
                $gapStr = number_format($gapPct, 1).'%';
                $reasoning[] = ($gapPct >= 30)
                    ? __('service.hadkifayah.reasoning.gap_large', ['gap' => $gapStr])
                    : __('service.hadkifayah.reasoning.gap_small', ['gap' => $gapStr]);
            }
        }

        return [
            'pendapatan_total' => round($pendapatanTotal, 2),
            'had_kifayah_total' => round($hadKifayahTotal, 2),
            'baki' => round($baki, 2),
            'status' => $status,
            'asnaf_category' => $asnafCategory,
            'income_ratio' => $incomeRatio !== null ? round($incomeRatio * 100, 1) : null,
            'confidence' => $confidence,
            'recommendation' => $recommendation,
            'reasoning' => $reasoning,
            'breakdown' => $breakdown,
            'rates_configured' => $ratesConfigured,
            'lokasi' => $lokasi,
            'status_rumah' => $statusRumah,
            'kos_perubatan' => round($kosPerubatan, 2),
            'jumlah_nilai_perubatan' => $jumlahNilaiPerubatan,
            'bantuan_perubatan' => $bantuanPerubatan,
        ];
    }

    /**
     * Apply the MAIJ calculation to a ProfilAsnaf model and mutate it in place.
     */
    public static function apply(ProfilAsnaf $p): ProfilAsnaf
    {
        $r = self::calculate([
            'pendapatan_pemohon' => (float) $p->pendapatan,
            'pendapatan_pasangan' => (float) ($p->pendapatan_pasangan ?? 0),
            'pendapatan_lain' => (float) ($p->pendapatan_lain ?? 0),
            'lokasi' => $p->lokasi ?? 'bandar',
            'status_rumah' => $p->status_rumah ?? (($p->perumahan ?? 'sendiri') === 'sewa' ? 'berbayar' : 'percuma'),
            'n_dewasa' => (int) $p->n_isteri_suami
                + (int) $p->n_ibu_bapa
                + (int) $p->n_dewasa_tidak_bekerja
                + (int) $p->n_dewasa_bekerja_tanggung,
            'n_dewasa_bersekolah' => (int) $p->n_ipt,
            'n_remaja_bersekolah' => (int) $p->n_remaja,
            'n_kanak_bersekolah' => (int) $p->n_kanak_rendah + (int) $p->n_kanak_tadika,
            'n_kanak_tidak_bersekolah' => (int) ($p->n_kanak_tidak_bersekolah ?? 0),
            'n_kanak_bawah_5' => (int) ($p->n_kanak_bawah_5 ?? 0),
            'kos_sebut_harga_perubatan' => (float) ($p->kos_sebut_harga_perubatan ?? 0),
        ]);

        $p->had_kifayah = $r['had_kifayah_total'];
        $p->status_kelayakan = $r['status'];
        $p->ai_score = $r['confidence'];
        $p->kos_sebut_harga_perubatan = $r['kos_perubatan'];
        $p->jumlah_nilai_perubatan = $r['jumlah_nilai_perubatan'];
        $p->bantuan_perubatan = $r['bantuan_perubatan'];

        return $p;
    }
}
