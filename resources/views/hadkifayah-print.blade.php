@php
    $statusClass = match ($result['status']) {
        'Layak' => 'layak',
        'Tidak Layak' => 'tidak-layak',
        default => 'semakan',
    };
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('hadkifayah.print.title') }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', 'Inter', sans-serif;
            color: #1D1D1F;
            margin: 0;
            padding: 32px;
            background: #fff;
        }
        h1 { font-size: 22px; margin: 0 0 4px; }
        h2 { font-size: 15px; margin: 24px 0 8px; color: #6E6E73; text-transform: uppercase; letter-spacing: 0.5px; }
        h3 { font-size: 13px; margin: 16px 0 6px; }
        table { width: 100%; border-collapse: collapse; margin: 8px 0 16px; }
        th, td { padding: 8px 12px; text-align: left; border-bottom: 1px solid #E5E5EA; font-size: 13px; }
        th { background: transparent; color: #6E6E73; font-weight: 600; text-transform: uppercase; font-size: 12px; letter-spacing: 0.5px; }
        td.num, th.num { text-align: right; font-variant-numeric: tabular-nums; }
        .header { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 2px solid #0066CC; padding-bottom: 12px; margin-bottom: 16px; }
        .meta { font-size: 11px; color: #6E6E73; }
        .summary { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin: 16px 0; }
        .summary .card { padding: 12px; border: 1px solid #E5E5EA; border-radius: 10px; }
        .summary .card .label { font-size: 11px; color: #6E6E73; text-transform: uppercase; letter-spacing: 0.5px; }
        .summary .card .value { font-size: 22px; font-weight: 700; margin-top: 4px; }
        .status { display: inline-block; padding: 4px 10px; border-radius: 9999px; font-size: 11px; font-weight: 600; text-transform: uppercase; }
        .status.layak { background: #34C759; color: #fff; }
        .status.tidak-layak { background: #FF3B30; color: #fff; }
        .status.semakan { background: #FF9F0A; color: #fff; }
        ul.reasoning { padding-left: 20px; margin: 8px 0; }
        ul.reasoning li { margin: 4px 0; font-size: 13px; }
        .footer { margin-top: 32px; padding-top: 12px; border-top: 1px solid #E5E5EA; font-size: 11px; color: #6E6E73; text-align: center; }
        @media print {
            body { padding: 16px; }
            .no-print { display: none; }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print" style="position: fixed; top: 16px; right: 16px;">
        <button onclick="window.print()" style="padding: 8px 16px; background: #0066CC; color: #fff; border: none; border-radius: 8px; cursor: pointer; font-size: 13px;">
            <i style="font-style: normal;">🖨</i> {{ __('hadkifayah.print.button') }}
        </button>
    </div>

    <div class="header">
        <div>
            <h1>{{ __('hadkifayah.print.heading') }}</h1>
            <p class="meta">J-ZAKAT — Sistem Pengurusan Kelayakan Asnaf</p>
        </div>
        <div class="meta">
            <p>{{ __('hadkifayah.print.date') }}: {{ now()->locale(app()->getLocale())->translatedFormat('d F Y, H:i') }}</p>
            <p>{{ __('hadkifayah.print.methodology') }}: {{ __('hadkifayah.print.methodology_value') }}</p>
        </div>
    </div>

    @php $r = $result; @endphp

    <div class="summary">
        <div class="card">
            <div class="label">{{ __('hadkifayah.print.income_total') }}</div>
            <div class="value">RM {{ number_format($r['pendapatan_total'], 2) }}</div>
        </div>
        <div class="card">
            <div class="label">{{ __('hadkifayah.print.threshold_total') }}</div>
            <div class="value">RM {{ number_format($r['had_kifayah_total'], 2) }}</div>
        </div>
        <div class="card">
            <div class="label">{{ __('hadkifayah.print.difference') }}</div>
            <div class="value">RM {{ number_format($r['baki'], 2) }}</div>
        </div>
    </div>

    <p>
        {{ __('hadkifayah.print.status') }}:
        <span class="status {{ $statusClass }}">
            {{ match ($r['status']) {
                'Layak' => __('common.status.layak'),
                'Tidak Layak' => __('common.status.tidak_layak'),
                default => __('common.status.dalam_semakan'),
            } }}
        </span>
        &nbsp;&nbsp;
        {{ __('hadkifayah.print.confidence') }}: <strong>{{ $r['confidence'] }}%</strong>
    </p>

    <p>
        {{ __('hadkifayah.print.asnaf_category') }}:
        <strong>{{ __('hadkifayah.asnaf.'.($r['asnaf_category'] ?? 'dalam_semakan')) }}</strong>
        @if(($r['income_ratio'] ?? null) !== null)
            &nbsp;&nbsp;
            {{ __('hadkifayah.print.income_ratio') }}: <strong>{{ $r['income_ratio'] }}%</strong>
        @endif
    </p>

    <h2>{{ __('hadkifayah.print.recommendation') }}</h2>
    <p style="font-size: 14px;">{{ $r['recommendation'] }}</p>

    <h2>{{ __('hadkifayah.print.reasoning') }}</h2>
    <ul class="reasoning">
        @foreach($r['reasoning'] as $line)
            <li>{{ $line }}</li>
        @endforeach
    </ul>

    <h2>{{ __('hadkifayah.print.breakdown') }}</h2>
    <table>
        <thead>
            <tr>
                <th>{{ __('hadkifayah.print.component') }}</th>
                <th class="num">{{ __('hadkifayah.print.rate') }}</th>
                <th class="num">{{ __('hadkifayah.print.subtotal') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($r['breakdown'] as $row)
                <tr>
                    <td>{{ $row['label'] }}</td>
                    <td class="num">{{ number_format($row['nilai'], 2) }}</td>
                    <td class="num">{{ number_format($row['subtotal'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if(($r['kos_perubatan'] ?? 0) > 0)
        <h2>{{ __('hadkifayah.print.medical_assistance') }}</h2>
        <table>
            <tbody>
                <tr>
                    <td>{{ __('hadkifayah.print.medical_cost') }}</td>
                    <td class="num">RM {{ number_format($r['kos_perubatan'], 2) }}</td>
                </tr>
                <tr>
                    <td>{{ __('hadkifayah.print.medical_value') }}</td>
                    <td class="num">{{ $r['jumlah_nilai_perubatan'] !== null ? 'RM '.number_format($r['jumlah_nilai_perubatan'], 2) : '—' }}</td>
                </tr>
                <tr>
                    <td>{{ __('hadkifayah.print.medical_aid') }}</td>
                    <td class="num">RM {{ number_format($r['bantuan_perubatan'], 2) }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    <h2>{{ __('hadkifayah.print.user_input') }}</h2>
    <table>
        <thead>
            <tr><th>{{ __('hadkifayah.print.field') }}</th><th class="num">{{ __('hadkifayah.print.value') }}</th></tr>
        </thead>
        <tbody>
            <tr><td>{{ __('hadkifayah.fields.applicant_income') }}</td><td class="num">RM {{ number_format((float)($input['pendapatan_pemohon'] ?? 0), 2) }}</td></tr>
            <tr><td>{{ __('hadkifayah.fields.spouse_income') }}</td><td class="num">RM {{ number_format((float)($input['pendapatan_pasangan'] ?? 0), 2) }}</td></tr>
            <tr><td>{{ __('hadkifayah.fields.child_income') }}</td><td class="num">RM {{ number_format((float)($input['pendapatan_anak'] ?? 0), 2) }}</td></tr>
            <tr><td>{{ __('hadkifayah.fields.other_income') }}</td><td class="num">RM {{ number_format((float)($input['pendapatan_lain'] ?? 0), 2) }}</td></tr>
            <tr><td>{{ __('hadkifayah.fields.location') }}</td><td class="num">{{ __('hadkifayah.locations.'.($input['lokasi'] ?? 'bandar')) }}</td></tr>
            <tr><td>{{ __('hadkifayah.fields.house_status') }}</td><td class="num">{{ __('hadkifayah.house_statuses.'.($input['status_rumah'] ?? 'percuma')) }}</td></tr>
            <tr><td>{{ __('hadkifayah.fields.adult_total') }}</td><td class="num">{{ trans_choice('hadkifayah.print.person_count', (int)($input['n_isteri_suami'] ?? 0) + (int)($input['n_ibu_bapa'] ?? 0) + (int)($input['n_dewasa_tidak_bekerja'] ?? 0) + (int)($input['n_dewasa_bekerja_tanggung'] ?? 0)) }}</td></tr>
            <tr><td>{{ __('hadkifayah.fields.higher_education') }}</td><td class="num">{{ trans_choice('hadkifayah.print.person_count', (int)($input['n_ipt'] ?? 0)) }}</td></tr>
            <tr><td>{{ __('hadkifayah.fields.teenager') }}</td><td class="num">{{ trans_choice('hadkifayah.print.person_count', (int)($input['n_remaja'] ?? 0)) }}</td></tr>
            <tr><td>{{ __('hadkifayah.fields.primary_school') }}</td><td class="num">{{ trans_choice('hadkifayah.print.person_count', (int)($input['n_kanak_rendah'] ?? 0) + (int)($input['n_kanak_tadika'] ?? 0)) }}</td></tr>
            <tr><td>{{ __('hadkifayah.fields.child_not_school') }}</td><td class="num">{{ trans_choice('hadkifayah.print.person_count', (int)($input['n_kanak_tidak_bersekolah'] ?? 0)) }}</td></tr>
            <tr><td>{{ __('hadkifayah.fields.child_under_5') }}</td><td class="num">{{ trans_choice('hadkifayah.print.person_count', (int)($input['n_kanak_bawah_5'] ?? 0)) }}</td></tr>
            @if(($input['kos_sebut_harga_perubatan'] ?? 0) > 0)
                <tr><td>{{ __('hadkifayah.fields.medical') }}</td><td class="num">RM {{ number_format((float) $input['kos_sebut_harga_perubatan'], 2) }}</td></tr>
            @endif
        </tbody>
    </table>

    <div class="footer">
        &copy; {{ date('Y') }} J-ZAKAT — Sistem Pengurusan Kelayakan Asnaf
    </div>
</body>
</html>
