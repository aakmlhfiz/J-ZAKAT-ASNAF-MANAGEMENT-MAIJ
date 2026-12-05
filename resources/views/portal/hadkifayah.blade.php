@extends('portal.layouts.app')
@section('title', __('portal_household.hadkifayah.title').' — '.__('navigation.brand.portal'))
@section('page-title', __('portal_household.hadkifayah.title'))

@section('content')
@php $user = auth('portal')->user(); @endphp

<div class="w-full">
    <div class="mb-6">
        <h1 class="text-title text-text">{{ __('portal_household.hadkifayah.title') }}</h1>
        <p class="text-body text-secondary mt-1">{{ __('portal_household.hadkifayah.subtitle') }}</p>
    </div>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1.2fr)_minmax(0,0.8fr)] lg:items-start">
        <div class="min-w-0">
            <x-app-card class="p-5">
                <h3 class="text-h3 text-text mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-calculator text-tertiary text-[14px]"></i>
                    {{ __('portal_household.hadkifayah.household_info') }}
                </h3>
                <form method="POST" action="{{ route('user.hadkifayah.calculate') }}">
                    @csrf
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        <div>
                            <label class="block text-small font-medium text-text mb-1.5">{{ __('portal_household.hadkifayah.fields.applicant_income') }} <span class="text-danger">*</span></label>
                            <input type="number" name="pendapatan_pemohon" required min="0" step="0.01"
                                value="{{ old('pendapatan_pemohon', $validated['pendapatan_pemohon'] ?? '') }}"
                                class="input-base w-full @error('pendapatan_pemohon') input-error @enderror">
                            @error('pendapatan_pemohon') <p class="text-small text-danger mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-small font-medium text-text mb-1.5">{{ __('portal_household.hadkifayah.fields.spouse_income') }}</label>
                            <input type="number" name="pendapatan_pasangan" min="0" step="0.01"
                                value="{{ old('pendapatan_pasangan', $validated['pendapatan_pasangan'] ?? '') }}"
                                class="input-base w-full">
                        </div>
                        <div>
                            <label class="block text-small font-medium text-text mb-1.5">{{ __('portal_household.hadkifayah.fields.other_income') }}</label>
                            <input type="number" name="pendapatan_lain" min="0" step="0.01"
                                value="{{ old('pendapatan_lain', $validated['pendapatan_lain'] ?? '') }}"
                                class="input-base w-full">
                        </div>
                        <div>
                            <label class="block text-small font-medium text-text mb-1.5">{{ __('portal_household.hadkifayah.fields.location') }}</label>
                            <select name="lokasi" class="input-base w-full">
                                <option value="bandaraya" @selected(old('lokasi', $validated['lokasi'] ?? 'bandar') === 'bandaraya')>{{ __('hadkifayah.locations.bandaraya') }}</option>
                                <option value="bandar" @selected(old('lokasi', $validated['lokasi'] ?? 'bandar') === 'bandar')>{{ __('hadkifayah.locations.bandar') }}</option>
                                <option value="luar_bandar" @selected(old('lokasi', $validated['lokasi'] ?? 'bandar') === 'luar_bandar')>{{ __('hadkifayah.locations.luar_bandar') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-small font-medium text-text mb-1.5">{{ __('portal_household.hadkifayah.fields.house_status') }}</label>
                            <select name="status_rumah" class="input-base w-full">
                                <option value="percuma" @selected(old('status_rumah', $validated['status_rumah'] ?? 'percuma') === 'percuma')>{{ __('hadkifayah.house_statuses.percuma') }}</option>
                                <option value="berbayar" @selected(old('status_rumah', $validated['status_rumah'] ?? 'percuma') === 'berbayar')>{{ __('hadkifayah.house_statuses.berbayar') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-small font-medium text-text mb-1.5">{{ __('portal_household.hadkifayah.fields.medical_cost') }}</label>
                            <input type="number" name="kos_sebut_harga_perubatan" min="0" step="0.01"
                                value="{{ old('kos_sebut_harga_perubatan', $validated['kos_sebut_harga_perubatan'] ?? '') }}"
                                class="input-base w-full @error('kos_sebut_harga_perubatan') input-error @enderror">
                            @error('kos_sebut_harga_perubatan') <p class="text-small text-danger mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <p class="text-small text-secondary mt-5 mb-3">{{ __('portal_household.hadkifayah.fields.dependants') }}</p>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5">
                        @php
                        $tanggunganFields = [
                            'n_isteri_suami' => __('portal_household.hadkifayah.fields.n_isteri_suami'),
                            'n_ibu_bapa' => __('portal_household.hadkifayah.fields.n_ibu_bapa'),
                            'n_dewasa_tidak_bekerja' => __('portal_household.hadkifayah.fields.n_dewasa_tidak_bekerja'),
                            'n_dewasa_bekerja_tanggung' => __('portal_household.hadkifayah.fields.n_dewasa_bekerja_tanggung'),
                            'n_ipt' => __('portal_household.hadkifayah.fields.n_ipt'),
                            'n_remaja' => __('portal_household.hadkifayah.fields.n_remaja'),
                            'n_kanak_rendah' => __('portal_household.hadkifayah.fields.n_kanak_rendah'),
                            'n_kanak_tidak_bersekolah' => __('portal_household.hadkifayah.fields.n_kanak_tidak_bersekolah'),
                            'n_kanak_bawah_5' => __('portal_household.hadkifayah.fields.n_kanak_bawah_5'),
                        ];
                        @endphp
                        @foreach($tanggunganFields as $field => $label)
                        <div>
                            <label class="block text-caption text-secondary mb-1">{{ $label }}</label>
                            <input type="number" name="{{ $field }}" min="0" max="10"
                                value="{{ old($field, $validated[$field] ?? 0) }}"
                                class="input-base w-full text-center">
                        </div>
                        @endforeach
                    </div>



                    <div class="mt-5 flex items-center gap-3">
                        <button type="submit" class="btn btn-primary btn-md">
                            <i class="fa-solid fa-calculator text-[13px]"></i>
                            <span>{{ __('portal_household.hadkifayah.calculate') }}</span>
                        </button>
                        <a href="{{ route('user.hadkifayah') }}" class="btn btn-ghost btn-md">{{ __('portal_household.hadkifayah.reset') }}</a>
                    </div>
                </form>
            </x-app-card>
        </div>

        <div class="min-w-0 lg:sticky lg:top-24 lg:self-start">
            @if(isset($result))
            <x-app-card class="p-5">
                <h3 class="text-h3 text-text mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-chart-simple text-tertiary text-[14px]"></i>
                    {{ __('portal_household.hadkifayah.result.title') }}
                </h3>
                <div class="space-y-4">
                    @if(!$result['rates_configured'])
                        <div class="p-3 rounded-[8px] bg-warning-soft border border-warning/20 text-small text-text">
                            <i class="fa-solid fa-triangle-exclamation text-warning mr-1.5"></i>
                            {{ __('portal_household.hadkifayah.fields.rates_missing') }}
                        </div>
                    @endif
                    <div class="text-center py-3 rounded-xl {{ $result['status'] === 'Layak' ? 'bg-success-soft' : ($result['status'] === 'Tidak Layak' ? 'bg-danger-soft' : 'bg-warning-soft') }}">
                        <p class="text-caption {{ $result['status'] === 'Layak' ? 'text-success' : ($result['status'] === 'Tidak Layak' ? 'text-danger' : 'text-warning') }} mb-1">{{ __('portal_household.hadkifayah.result.status_label') }}</p>
                        <p class="text-title font-bold {{ $result['status'] === 'Layak' ? 'text-success' : ($result['status'] === 'Tidak Layak' ? 'text-danger' : 'text-warning') }}">{{ match($result['status']) { 'Layak' => __('common.status.layak'), 'Tidak Layak' => __('common.status.tidak_layak'), default => __('common.status.dalam_semakan') } }}</p>
                        @if($result['confidence'])
                        <p class="text-caption text-secondary mt-1">{{ __('portal_household.hadkifayah.result.confidence', ['value' => $result['confidence']]) }}</p>
                        @endif
                    </div>

                    <div class="space-y-2">
                        <div class="flex justify-between">
                            <span class="text-small text-secondary">{{ __('portal_household.hadkifayah.result.income_total') }}</span>
                            <span class="text-body text-text font-semibold">RM {{ number_format($result['pendapatan_total'], 2) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-small text-secondary">{{ __('portal_household.hadkifayah.result.had_kifayah') }}</span>
                            <span class="text-body text-text font-semibold">RM {{ number_format($result['had_kifayah_total'], 2) }}</span>
                        </div>
                        <div class="pt-2 border-t border-divider flex justify-between">
                            <span class="text-body text-text font-semibold">{{ __('portal_household.hadkifayah.result.balance') }}</span>
                            <span class="text-body font-bold {{ $result['baki'] >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ $result['baki'] >= 0 ? '+' : '' }}RM {{ number_format($result['baki'], 2) }}
                            </span>
                        </div>
                        <p class="text-[10px] leading-relaxed text-tertiary">{{ __('portal_household.hadkifayah.result.balance_note') }}</p>

                        @if(($result['asnaf_category'] ?? 'dalam_semakan') !== 'dalam_semakan')
                            <div class="pt-2 border-t border-divider flex items-center justify-between gap-3">
                                <span class="text-small text-secondary">{{ __('portal_household.hadkifayah.result.classification') }}</span>
                                <span class="badge {{ match($result['asnaf_category']) { 'fakir' => 'badge-danger', 'miskin' => 'badge-warning', default => 'badge-muted' } }}">
                                    {{ __('portal_household.hadkifayah.asnaf.'.$result['asnaf_category']) }}
                                </span>
                            </div>
                        @endif

                        @if(($result['income_ratio'] ?? null) !== null)
                            <div class="flex justify-between">
                                <span class="text-small text-secondary">{{ __('portal_household.hadkifayah.result.income_ratio') }}</span>
                                <span class="text-small font-semibold text-text">{{ __('portal_household.hadkifayah.result.ratio_value', ['value' => $result['income_ratio']]) }}</span>
                            </div>
                        @endif

                        @if(($result['kos_perubatan'] ?? 0) > 0)
                            <div class="pt-2 border-t border-divider space-y-2">
                                <div class="flex justify-between">
                                    <span class="text-small text-secondary">{{ __('portal_household.hadkifayah.result.medical_cost') }}</span>
                                    <span class="text-body text-text font-semibold">RM {{ number_format($result['kos_perubatan'], 2) }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-small text-secondary">{{ __('portal_household.hadkifayah.result.medical_value') }}</span>
                                    <span class="text-body text-text font-semibold">{{ $result['jumlah_nilai_perubatan'] !== null ? 'RM '.number_format($result['jumlah_nilai_perubatan'], 2) : '—' }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-body text-text font-semibold">{{ __('portal_household.hadkifayah.result.medical_aid') }}</span>
                                    <span class="text-body font-bold text-danger">RM {{ number_format($result['bantuan_perubatan'], 2) }}</span>
                                </div>
                            </div>
                        @endif
                    </div>

                    @if(!empty($result['reasoning']))
                    <div class="pt-3 border-t border-divider">
                        <p class="text-small font-medium text-text mb-2">{{ __('portal_household.hadkifayah.result.reasoning') }}</p>
                        <ul class="space-y-1">
                            @foreach($result['reasoning'] as $reason)
                            <li class="text-small text-secondary flex items-start gap-2">
                                <i class="fa-solid fa-circle text-[4px] text-tertiary mt-[7px] shrink-0"></i>
                                <span>{{ $reason }}</span>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                    @endif
                </div>
            </x-app-card>
            @else
            <x-app-card class="p-5">
                <div class="py-8 text-center">
                    <div class="w-14 h-14 rounded-full bg-muted flex items-center justify-center mx-auto mb-3">
                        <i class="fa-solid fa-calculator text-[22px] opacity-25"></i>
                    </div>
                    <p class="text-body text-secondary">{{ __('portal_household.hadkifayah.result.empty_hint') }} <strong>{{ __('portal_household.hadkifayah.calculate') }}</strong>.</p>
                </div>
            </x-app-card>
            @endif
        </div>
    </div>

    <x-hadkifayah-explainer />
</div>
@endsection
