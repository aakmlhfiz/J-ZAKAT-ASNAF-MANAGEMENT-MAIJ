@extends('layouts.app', [
    'title' => ($mode ?? null) === 'edit' ? __('asnaf.edit_title') : __('asnaf.title'),
    'subtitle' => ($mode ?? null) === 'edit' ? __('asnaf.edit_subtitle') : __('asnaf.subtitle'),
])

@section('content')
    <form
        method="POST"
        action="{{ ($mode ?? null) === 'edit' ? route('profilasnaf.update', $profil->ic) : route('profil-asnaf.store') }}"
        x-data="{
            pendapatan: {{ (float) (old('pendapatan', $profil->pendapatan ?? 0)) }},
            pendapatan_pasangan: {{ (float) (old('pendapatan_pasangan', $profil->pendapatan_pasangan ?? 0)) }},
            pendapatan_lain: {{ (float) (old('pendapatan_lain', $profil->pendapatan_lain ?? 0)) }},
            bilangan: {{ (int) (old('bilangan_tanggungan', $profil->bilangan_tanggungan ?? 0)) }},
            lokasi: @js(old('lokasi', $profil->lokasi ?? 'bandar')),
            status_rumah: @js(old('status_rumah', $profil->status_rumah ?? 'percuma')),
            n_isteri_suami: {{ (int) (old('n_isteri_suami', $profil->n_isteri_suami ?? 0)) }},
            n_ibu_bapa: {{ (int) (old('n_ibu_bapa', $profil->n_ibu_bapa ?? 0)) }},
            n_dewasa_tidak_bekerja: {{ (int) (old('n_dewasa_tidak_bekerja', $profil->n_dewasa_tidak_bekerja ?? 0)) }},
            n_dewasa_bekerja_tanggung: {{ (int) (old('n_dewasa_bekerja_tanggung', $profil->n_dewasa_bekerja_tanggung ?? 0)) }},
            n_ipt: {{ (int) (old('n_ipt', $profil->n_ipt ?? 0)) }},
            n_remaja: {{ (int) (old('n_remaja', $profil->n_remaja ?? 0)) }},
            n_kanak_rendah: {{ (int) (old('n_kanak_rendah', $profil->n_kanak_rendah ?? 0)) }},
            n_kanak_tidak_bersekolah: {{ (int) (old('n_kanak_tidak_bersekolah', $profil->n_kanak_tidak_bersekolah ?? 0)) }},
            n_kanak_bawah_5: {{ (int) (old('n_kanak_bawah_5', $profil->n_kanak_bawah_5 ?? 0)) }},
            result: null,
            loading: false,
            debounceTimer: null,

            init() {
                [
                    'pendapatan', 'pendapatan_pasangan', 'pendapatan_lain', 'bilangan',
                    'lokasi', 'status_rumah', 'n_isteri_suami', 'n_ibu_bapa',
                    'n_dewasa_tidak_bekerja', 'n_dewasa_bekerja_tanggung', 'n_ipt',
                    'n_remaja', 'n_kanak_rendah', 'n_kanak_tidak_bersekolah', 'n_kanak_bawah_5'
                ].forEach((field) => this.$watch(field, () => this.schedulePreview()));

                if (this.hasInput) this.schedulePreview();
            },

            get hasInput() {
                return [
                    this.pendapatan, this.pendapatan_pasangan, this.pendapatan_lain,
                    this.bilangan, this.n_isteri_suami, this.n_ibu_bapa,
                    this.n_dewasa_tidak_bekerja, this.n_dewasa_bekerja_tanggung,
                    this.n_ipt, this.n_remaja, this.n_kanak_rendah,
                    this.n_kanak_tidak_bersekolah, this.n_kanak_bawah_5
                ].some((value) => Number(value || 0) > 0);
            },

            schedulePreview() {
                clearTimeout(this.debounceTimer);
                this.debounceTimer = setTimeout(() => this.runPreview(), 250);
            },

            async runPreview() {
                if (!this.hasInput) {
                    this.result = null;
                    return;
                }

                this.loading = true;
                try {
                    const csrf = document.querySelector('meta[name=csrf-token]')?.getAttribute('content');
                    const response = await fetch('{{ route('profilasnaf.preview') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf || '',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({
                            pendapatan: this.pendapatan,
                            pendapatan_pasangan: this.pendapatan_pasangan,
                            pendapatan_lain: this.pendapatan_lain,
                            lokasi: this.lokasi,
                            status_rumah: this.status_rumah,
                            n_isteri_suami: this.n_isteri_suami,
                            n_ibu_bapa: this.n_ibu_bapa,
                            n_dewasa_tidak_bekerja: this.n_dewasa_tidak_bekerja,
                            n_dewasa_bekerja_tanggung: this.n_dewasa_bekerja_tanggung,
                            n_ipt: this.n_ipt,
                            n_remaja: this.n_remaja,
                            n_kanak_rendah: this.n_kanak_rendah,
                            n_kanak_tidak_bersekolah: this.n_kanak_tidak_bersekolah,
                            n_kanak_bawah_5: this.n_kanak_bawah_5,
                        }),
                    });

                    if (response.ok) {
                        this.result = await response.json();
                    }
                } catch (error) {
                    console.error('Had Kifayah preview failed', error);
                } finally {
                    this.loading = false;
                }
            },

            get statusVariant() {
                if (!this.result) return 'primary';
                if (!this.result.rates_configured) return 'warning';
                return this.result.status === 'Layak' ? 'success' : 'danger';
            },

            get statusLabel() {
                if (!this.result) return '—';
                if (!this.result.rates_configured) return @js(__('common.status.dalam_semakan'));
                return this.result.status === 'Layak' ? @js(__('common.status.layak')) : @js(__('common.status.tidak_layak'));
            },

            get statusMessage() {
                if (!this.result) return @js(__('asnaf.form.enter_finance_prompt'));
                return this.result.recommendation;
            }
        }"
        x-init="init()"
        class="grid grid-cols-1 lg:grid-cols-3 gap-6"
    >
        @csrf
        @if(($mode ?? null) === 'edit') @method('PUT') @endif

        <div class="lg:col-span-2 space-y-6">
            <x-form-section title="{{ __('asnaf.form.personal_title') }}" description="{{ __('asnaf.form.personal_description') }}" icon="fa-user">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-app-input label="{{ __('asnaf.form.name') }}" name="nama" required placeholder="{{ __('asnaf.form.name_placeholder') }}" :value="old('nama', $profil->nama ?? '')" icon="fa-user" />
                    <x-app-input label="{{ __('asnaf.form.ic') }}" name="ic" required placeholder="{{ __('asnaf.form.ic_placeholder') }}" :value="old('ic', $profil->ic ?? '')" :disabled="($mode ?? null) === 'edit'" icon="fa-id-card" />
                    <x-app-input label="{{ __('asnaf.form.phone') }}" name="telefon" type="tel" icon="fa-phone" placeholder="0123456789" :value="old('telefon', $profil->telefon ?? '')" />
                    <x-app-select label="{{ __('asnaf.form.relationship') }}" name="hubungan" placeholder="{{ __('asnaf.form.relationship_placeholder') }}">
                        @php $selectedHubungan = old('hubungan', $profil->hubungan ?? ''); @endphp
                        <option value="Ketua Keluarga" @selected($selectedHubungan === 'Ketua Keluarga')>{{ __('asnaf.form.relationship_head') }}</option>
                        <option value="Isteri" @selected($selectedHubungan === 'Isteri')>{{ __('asnaf.form.relationship_spouse') }}</option>
                        <option value="Anak" @selected($selectedHubungan === 'Anak')>{{ __('asnaf.form.relationship_child') }}</option>
                        <option value="Lain-lain" @selected($selectedHubungan === 'Lain-lain')>{{ __('asnaf.form.relationship_other') }}</option>
                    </x-app-select>
                </div>
            </x-form-section>

            <x-form-section title="{{ __('asnaf.form.household_title') }}" description="{{ __('asnaf.form.household_description') }}" icon="fa-people-roof">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-app-input label="{{ __('asnaf.form.head_ic') }}" name="ic_ketua_rumah" placeholder="{{ __('asnaf.form.head_ic_placeholder') }}" :value="old('ic_ketua_rumah', $profil->ic_ketua_rumah ?? '')" icon="fa-id-card" />
                    <x-app-select label="{{ __('asnaf.form.location') }}" name="lokasi" x-model="lokasi">
                        <option value="bandaraya" @selected(old('lokasi', $profil->lokasi ?? 'bandar') === 'bandaraya')>{{ __('hadkifayah.locations.bandaraya') }}</option>
                        <option value="bandar" @selected(old('lokasi', $profil->lokasi ?? 'bandar') === 'bandar')>{{ __('hadkifayah.locations.bandar') }}</option>
                        <option value="luar_bandar" @selected(old('lokasi', $profil->lokasi ?? 'bandar') === 'luar_bandar')>{{ __('hadkifayah.locations.luar_bandar') }}</option>
                    </x-app-select>
                    <x-app-select label="{{ __('asnaf.form.house_status') }}" name="status_rumah" x-model="status_rumah">
                        <option value="percuma" @selected(old('status_rumah', $profil->status_rumah ?? 'percuma') === 'percuma')>{{ __('hadkifayah.house_statuses.percuma') }}</option>
                        <option value="berbayar" @selected(old('status_rumah', $profil->status_rumah ?? 'percuma') === 'berbayar')>{{ __('hadkifayah.house_statuses.berbayar') }}</option>
                    </x-app-select>
                </div>
                <x-app-textarea label="{{ __('asnaf.form.address') }}" name="alamat" :rows="3" placeholder="{{ __('asnaf.form.address_placeholder') }}" :value="old('alamat', $profil->alamat ?? '')" icon="fa-location-dot" />
            </x-form-section>

            <x-form-section title="{{ __('asnaf.form.finance_title') }}" description="{{ __('asnaf.form.finance_description') }}" icon="fa-wallet" accent="primary">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-app-input label="{{ __('asnaf.form.income') }}" name="pendapatan" type="number" step="0.01" placeholder="0.00" x-model.number="pendapatan" :value="old('pendapatan', $profil->pendapatan ?? '')" icon="fa-money-bill" />
                    <x-app-input label="{{ __('asnaf.form.spouse_income') }}" name="pendapatan_pasangan" type="number" step="0.01" placeholder="0.00" x-model.number="pendapatan_pasangan" :value="old('pendapatan_pasangan', $profil->pendapatan_pasangan ?? 0)" icon="fa-money-bill" />
                    <x-app-input label="{{ __('asnaf.form.other_income') }}" name="pendapatan_lain" type="number" step="0.01" placeholder="0.00" x-model.number="pendapatan_lain" :value="old('pendapatan_lain', $profil->pendapatan_lain ?? 0)" icon="fa-money-bill" />
                    <x-app-input label="{{ __('asnaf.form.dependents') }}" name="bilangan_tanggungan" type="number" placeholder="0" x-model.number="bilangan" :value="old('bilangan_tanggungan', $profil->bilangan_tanggungan ?? 0)" icon="fa-people-group" />
                </div>
                <div class="soft-panel p-4 flex items-center gap-3 mt-2">
                    <i class="fa-solid fa-circle-info text-primary text-[14px]"></i>
                    <p class="text-small text-text flex-1">{{ __('asnaf.form.kifayah_note') }}</p>
                </div>
            </x-form-section>

            <x-form-section title="{{ __('asnaf.form.household_kifayah_title') }}" description="{{ __('asnaf.form.household_kifayah_description') }}" icon="fa-people-group" accent="success">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <p class="col-span-full text-eyebrow text-tertiary mt-1 mb-1">{{ __('asnaf.form.adult_category') }}</p>
                    <x-app-input label="{{ __('asnaf.form.spouse') }}" name="n_isteri_suami" type="number" min="0" max="20" step="1" placeholder="0" x-model.number="n_isteri_suami" :value="old('n_isteri_suami', $profil->n_isteri_suami ?? 0)" />
                    <x-app-input label="{{ __('asnaf.form.parents') }}" name="n_ibu_bapa" type="number" min="0" max="20" step="1" placeholder="0" x-model.number="n_ibu_bapa" :value="old('n_ibu_bapa', $profil->n_ibu_bapa ?? 0)" />
                    <x-app-input label="{{ __('asnaf.form.adult_unemployed') }}" name="n_dewasa_tidak_bekerja" type="number" min="0" max="20" step="1" placeholder="0" x-model.number="n_dewasa_tidak_bekerja" :value="old('n_dewasa_tidak_bekerja', $profil->n_dewasa_tidak_bekerja ?? 0)" />
                    <x-app-input label="{{ __('asnaf.form.adult_working_dependent') }}" name="n_dewasa_bekerja_tanggung" type="number" min="0" max="20" step="1" placeholder="0" x-model.number="n_dewasa_bekerja_tanggung" :value="old('n_dewasa_bekerja_tanggung', $profil->n_dewasa_bekerja_tanggung ?? 0)" />
                    <p class="col-span-full text-eyebrow text-tertiary mt-3 mb-1">{{ __('asnaf.form.education_category') }}</p>
                    <x-app-input label="{{ __('asnaf.form.adult_tertiary') }}" name="n_ipt" type="number" min="0" max="20" step="1" placeholder="0" x-model.number="n_ipt" :value="old('n_ipt', $profil->n_ipt ?? 0)" />
                    <x-app-input label="{{ __('asnaf.form.teen_secondary') }}" name="n_remaja" type="number" min="0" max="20" step="1" placeholder="0" x-model.number="n_remaja" :value="old('n_remaja', $profil->n_remaja ?? 0)" />
                    <x-app-input label="{{ __('asnaf.form.child_primary') }}" name="n_kanak_rendah" type="number" min="0" max="20" step="1" placeholder="0" x-model.number="n_kanak_rendah" :value="old('n_kanak_rendah', $profil->n_kanak_rendah ?? 0)" />
                    <x-app-input label="{{ __('asnaf.form.child_not_school') }}" name="n_kanak_tidak_bersekolah" type="number" min="0" max="20" step="1" placeholder="0" x-model.number="n_kanak_tidak_bersekolah" :value="old('n_kanak_tidak_bersekolah', $profil->n_kanak_tidak_bersekolah ?? 0)" />
                    <x-app-input label="{{ __('asnaf.form.child_under_5') }}" name="n_kanak_bawah_5" type="number" min="0" max="20" step="1" placeholder="0" x-model.number="n_kanak_bawah_5" :value="old('n_kanak_bawah_5', $profil->n_kanak_bawah_5 ?? 0)" />
                </div>
            </x-form-section>

            <div class="flex items-center gap-3 sticky bottom-0 -mx-6 md:-mx-10 -mb-6 md:-mb-8 px-6 md:px-10 py-4 bg-bg border-t border-divider">
                <x-app-button type="submit" variant="primary" size="lg" icon="fa-check">{{ ($mode ?? null) === 'edit' ? __('asnaf.form.update') : __('asnaf.form.save') }}</x-app-button>
                <x-app-button variant="ghost" size="lg" href="{{ ($mode ?? null) === 'edit' ? route('viewprofile', $profil->ic) : route('viewprofile.index') }}">{{ __('asnaf.form.cancel') }}</x-app-button>
            </div>
        </div>

        <div class="space-y-6 lg:sticky lg:top-6 lg:self-start">
            <x-result-card label="{{ __('asnaf.form.preliminary') }}" subtext="{{ __('asnaf.form.preliminary_subtext') }}" icon="fa-calculator" status="primary" accent="primary">
                <div x-show="!result && !loading" x-cloak class="text-small text-secondary">
                    {{ __('asnaf.form.enter_finance_prompt') }}
                </div>
                <div x-show="loading" x-cloak class="text-small text-secondary flex items-center gap-2">
                    <i class="fa-solid fa-spinner fa-spin text-[12px]"></i>
                    {{ __('hadkifayah.assessment.calculating') }}
                </div>
                <div x-show="result && !result.rates_configured" x-cloak class="mb-3 p-3 rounded-[8px] bg-warning-soft border border-warning/20 text-small text-text">
                    <i class="fa-solid fa-triangle-exclamation text-warning mr-1.5"></i>
                    {{ __('asnaf.form.rates_not_configured') }}
                </div>
                <div x-show="result" x-cloak class="space-y-2 text-small">
                    <template x-for="row in result.breakdown" :key="row.key">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-secondary" x-text="row.label"></span>
                            <span class="font-medium text-text tabular-nums" x-text="'RM ' + Number(row.subtotal).toFixed(2)"></span>
                        </div>
                    </template>
                    <div class="pt-3 border-t border-divider flex items-center justify-between">
                        <span class="text-text font-semibold">{{ __('asnaf.form.total') }}</span>
                        <span class="text-metric-sm text-text tabular-nums" x-text="'RM ' + Number(result.had_kifayah_total).toFixed(2)"></span>
                    </div>
                </div>
            </x-result-card>

            <x-result-card label="{{ __('asnaf.form.eligibility') }}" subtext="{{ __('asnaf.form.eligibility_subtext') }}" icon="fa-shield-halved" x-bind:status="statusVariant" accent="success">
                <p class="text-body text-text" x-text="statusMessage"></p>
                <div class="mt-3 flex items-center gap-2" x-show="result" x-cloak>
                    <x-status-badge x-bind:status="statusVariant"><span x-text="statusLabel"></span></x-status-badge>
                </div>
            </x-result-card>
        </div>
    </form>
@endsection
