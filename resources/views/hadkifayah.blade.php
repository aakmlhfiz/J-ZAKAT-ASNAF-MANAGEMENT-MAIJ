@extends('layouts.app', [
    'title' => __('hadkifayah.title'),
    'subtitle' => __('hadkifayah.subtitle'),
])

@section('content')
    <x-page-header :title="__('hadkifayah.title')" :subtitle="__('hadkifayah.subtitle')" :eyebrow="__('hadkifayah.eyebrow')" icon="fa-calculator">
        <x-slot:actions>
            <x-app-button variant="outline" size="md" icon="fa-sliders" href="{{ route('hadkifayah.settings') }}">{{ __('hadkifayah.settings_button') }}</x-app-button>
        </x-slot:actions>
    </x-page-header>

    <div
        x-data="{
            pendapatan_pemohon: 0,
            pendapatan_pasangan: 0,
            pendapatan_anak: 0,
            pendapatan_lain: 0,
            n_isteri_suami: 0,
            n_ibu_bapa: 0,
            n_dewasa_tidak_bekerja: 0,
            n_dewasa_bekerja_tanggung: 0,
            n_ipt: 0,
            n_remaja: 0,
            n_kanak_rendah: 0,
            n_kanak_tadika: 0,
            n_kanak_tidak_bersekolah: 0,
            n_kanak_bawah_5: 0,
            lokasi: 'bandar',
            status_rumah: 'percuma',
            perumahan: 'sendiri',
            utiliti_input: 0,
            pengangkutan_input: 0,
            perubatan_input: 0,
            kos_sebut_harga_perubatan: 0,
            result: null,
            loading: false,
            debounceTimer: null,

            get pendapatanTotal() {
                return Number(this.pendapatan_pemohon || 0)
                     + Number(this.pendapatan_pasangan || 0)
                     + Number(this.pendapatan_anak || 0)
                     + Number(this.pendapatan_lain || 0);
            },

            get totalTanggungan() {
                return Number(this.n_isteri_suami || 0)
                     + Number(this.n_ibu_bapa || 0)
                     + Number(this.n_dewasa_tidak_bekerja || 0)
                     + Number(this.n_dewasa_bekerja_tanggung || 0)
                     + Number(this.n_ipt || 0)
                     + Number(this.n_remaja || 0)
                     + Number(this.n_kanak_rendah || 0)
                     + Number(this.n_kanak_tadika || 0)
                     + Number(this.n_kanak_tidak_bersekolah || 0)
                     + Number(this.n_kanak_bawah_5 || 0);
            },

            get totalPerbelanjaan() {
                return Number(this.utiliti_input || 0)
                     + Number(this.pengangkutan_input || 0)
                     + Number(this.perubatan_input || 0);
            },

            init() {
                this.$watch('pendapatan_pemohon', () => this.schedulePreview());
                this.$watch('pendapatan_pasangan', () => this.schedulePreview());
                this.$watch('pendapatan_anak', () => this.schedulePreview());
                this.$watch('pendapatan_lain', () => this.schedulePreview());
                this.$watch('n_isteri_suami', () => this.schedulePreview());
                this.$watch('n_ibu_bapa', () => this.schedulePreview());
                this.$watch('n_dewasa_tidak_bekerja', () => this.schedulePreview());
                this.$watch('n_dewasa_bekerja_tanggung', () => this.schedulePreview());
                this.$watch('n_ipt', () => this.schedulePreview());
                this.$watch('n_remaja', () => this.schedulePreview());
                this.$watch('n_kanak_rendah', () => this.schedulePreview());
                this.$watch('n_kanak_tadika', () => this.schedulePreview());
                this.$watch('n_kanak_tidak_bersekolah', () => this.schedulePreview());
                this.$watch('n_kanak_bawah_5', () => this.schedulePreview());
                this.$watch('lokasi', () => this.schedulePreview());
                this.$watch('status_rumah', () => this.schedulePreview());
                this.$watch('perumahan', () => this.schedulePreview());
                this.$watch('utiliti_input', () => this.schedulePreview());
                this.$watch('pengangkutan_input', () => this.schedulePreview());
                this.$watch('perubatan_input', () => this.schedulePreview());
                this.$watch('kos_sebut_harga_perubatan', () => this.schedulePreview());
            },

            schedulePreview() {
                clearTimeout(this.debounceTimer);
                this.debounceTimer = setTimeout(() => this.runPreview(), 250);
            },

            async runPreview() {
                this.loading = true;
                try {
                    const payload = {
                        pendapatan_pemohon: this.pendapatan_pemohon,
                        pendapatan_pasangan: this.pendapatan_pasangan,
                        pendapatan_anak: this.pendapatan_anak,
                        pendapatan_lain: this.pendapatan_lain,
                        n_isteri_suami: this.n_isteri_suami,
                        n_ibu_bapa: this.n_ibu_bapa,
                        n_dewasa_tidak_bekerja: this.n_dewasa_tidak_bekerja,
                        n_dewasa_bekerja_tanggung: this.n_dewasa_bekerja_tanggung,
                        n_ipt: this.n_ipt,
                        n_remaja: this.n_remaja,
                        n_kanak_rendah: this.n_kanak_rendah,
                        n_kanak_tadika: this.n_kanak_tadika,
                        n_kanak_tidak_bersekolah: this.n_kanak_tidak_bersekolah,
                        n_kanak_bawah_5: this.n_kanak_bawah_5,
                        lokasi: this.lokasi,
                        status_rumah: this.status_rumah,
                        perumahan: this.perumahan,
                        utiliti_input: this.utiliti_input,
                        pengangkutan_input: this.pengangkutan_input,
                        perubatan_input: this.perubatan_input,
                        kos_sebut_harga_perubatan: this.kos_sebut_harga_perubatan,
                    };
                    const csrf = document.querySelector('meta[name=csrf-token]')?.getAttribute('content');
                    const res = await fetch('{{ route('hadkifayah.preview') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf || '',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify(payload),
                    });
                    if (res.ok) {
                        this.result = await res.json();
                    }
                } catch (e) {
                    console.error('Preview failed', e);
                } finally {
                    this.loading = false;
                }
            },

            get statusVariant() {
                if (!this.result) return 'primary';
                if (!this.result.rates_configured) return 'warning';
                return this.result.status === 'Layak' ? 'success' : 'danger';
            },

            get statusIcon() {
                if (!this.result) return 'fa-shield-halved';
                if (!this.result.rates_configured) return 'fa-triangle-exclamation';
                return this.result.status === 'Layak' ? 'fa-circle-check' : 'fa-circle-xmark';
            },

            get statusLabel() {
                if (!this.result) return '—';
                if (!this.result.rates_configured) return @js(__('common.status.dalam_semakan'));
                return this.result.status === 'Layak'
                    ? @js(__('common.status.layak'))
                    : @js(__('common.status.tidak_layak'));
            },

            get asnafCategory() {
                return this.result?.asnaf_category || 'dalam_semakan';
            },

            get asnafLabel() {
                const labels = {
                    fakir: @js(__('hadkifayah.asnaf.fakir')),
                    miskin: @js(__('hadkifayah.asnaf.miskin')),
                    tidak_layak: @js(__('hadkifayah.asnaf.tidak_layak')),
                    dalam_semakan: @js(__('hadkifayah.asnaf.dalam_semakan')),
                };

                return labels[this.asnafCategory] || labels.dalam_semakan;
            },

            get asnafBadgeClass() {
                return {
                    fakir: 'badge-danger',
                    miskin: 'badge-warning',
                    tidak_layak: 'badge-muted',
                    dalam_semakan: 'badge-warning',
                }[this.asnafCategory] || 'badge-muted';
            },

            get incomeRatioLabel() {
                return this.result && this.result.income_ratio !== null
                    ? Number(this.result.income_ratio).toFixed(1) + '%'
                    : '—';
            },

            get dependantUnit() {
                return this.totalTanggungan === 1
                    ? @js(__('hadkifayah.needs.person_one'))
                    : @js(__('hadkifayah.needs.person_many'));
            },

            reset() {
                this.pendapatan_pemohon = 0;
                this.pendapatan_pasangan = 0;
                this.pendapatan_anak = 0;
                this.pendapatan_lain = 0;
                this.n_isteri_suami = 0;
                this.n_ibu_bapa = 0;
                this.n_dewasa_tidak_bekerja = 0;
                this.n_dewasa_bekerja_tanggung = 0;
                this.n_ipt = 0;
                this.n_remaja = 0;
                this.n_kanak_rendah = 0;
                this.n_kanak_tadika = 0;
                this.n_kanak_tidak_bersekolah = 0;
                this.n_kanak_bawah_5 = 0;
                this.lokasi = 'bandar';
                this.status_rumah = 'percuma';
                this.perumahan = 'sendiri';
                this.utiliti_input = 0;
                this.pengangkutan_input = 0;
                this.perubatan_input = 0;
                this.kos_sebut_harga_perubatan = 0;
                this.result = null;
            },

            printResult() {
                this.schedulePreview();
                setTimeout(() => {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = '{{ route('hadkifayah.print') }}';
                    form.target = '_blank';
                    const fields = {
                        pendapatan_pemohon: this.pendapatan_pemohon,
                        pendapatan_pasangan: this.pendapatan_pasangan,
                        pendapatan_anak: this.pendapatan_anak,
                        pendapatan_lain: this.pendapatan_lain,
                        n_isteri_suami: this.n_isteri_suami,
                        n_ibu_bapa: this.n_ibu_bapa,
                        n_dewasa_tidak_bekerja: this.n_dewasa_tidak_bekerja,
                        n_dewasa_bekerja_tanggung: this.n_dewasa_bekerja_tanggung,
                        n_ipt: this.n_ipt,
                        n_remaja: this.n_remaja,
                        n_kanak_rendah: this.n_kanak_rendah,
                        n_kanak_tadika: this.n_kanak_tadika,
                        n_kanak_tidak_bersekolah: this.n_kanak_tidak_bersekolah,
                        n_kanak_bawah_5: this.n_kanak_bawah_5,
                        lokasi: this.lokasi,
                        status_rumah: this.status_rumah,
                        perumahan: this.perumahan,
                        utiliti_input: this.utiliti_input,
                        pengangkutan_input: this.pengangkutan_input,
                        perubatan_input: this.perubatan_input,
                        kos_sebut_harga_perubatan: this.kos_sebut_harga_perubatan,
                    };
                    const csrf = document.createElement('input');
                    csrf.type = 'hidden';
                    csrf.name = '_token';
                    csrf.value = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                    form.appendChild(csrf);
                    for (const [k, v] of Object.entries(fields)) {
                        const i = document.createElement('input');
                        i.type = 'hidden';
                        i.name = k;
                        i.value = v;
                        form.appendChild(i);
                    }
                    document.body.appendChild(form);
                    form.submit();
                    document.body.removeChild(form);
                }, 400);
            },
        }"
        class="grid grid-cols-1 lg:grid-cols-3 gap-6"
    >
        <div class="lg:col-span-2 space-y-6">
            <x-form-section :title="__('hadkifayah.income.title')" :description="__('hadkifayah.income.description')" icon="fa-wallet" accent="primary">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-app-input :label="__('hadkifayah.income.applicant')" name="pendapatan_pemohon" type="number" step="0.01" min="0" x-model.number="pendapatan_pemohon" placeholder="0.00" icon="fa-user" />
                    <x-app-input :label="__('hadkifayah.income.spouse')" name="pendapatan_pasangan" type="number" step="0.01" min="0" x-model.number="pendapatan_pasangan" placeholder="0.00" icon="fa-user" />
                    <x-app-input :label="__('hadkifayah.income.child')" name="pendapatan_anak" type="number" step="0.01" min="0" x-model.number="pendapatan_anak" placeholder="0.00" icon="fa-children" />
                    <x-app-input :label="__('hadkifayah.income.other')" name="pendapatan_lain" type="number" step="0.01" min="0" x-model.number="pendapatan_lain" placeholder="0.00" icon="fa-coins" />
                </div>
                <div class="soft-panel p-4 flex items-center justify-between">
                    <span class="text-small text-secondary font-medium">{{ __('hadkifayah.income.total') }}</span>
                    <span class="text-metric text-primary tabular-nums" x-text="'RM ' + pendapatanTotal.toFixed(2)"></span>
                </div>
            </x-form-section>

            <x-form-section :title="__('hadkifayah.needs.title')" :description="__('hadkifayah.needs.description')" icon="fa-people-group" accent="success">
                <div class="space-y-5">
                    <div>
                        <p class="text-eyebrow text-tertiary mb-3">{{ __('hadkifayah.needs.head_category') }}</p>
                        <div class="flex items-center justify-between soft-panel p-3">
                            <span class="text-body text-text">{{ __('hadkifayah.needs.head') }}</span>
                            <span class="text-body text-text font-semibold">{{ __('hadkifayah.needs.head_count') }} <span class="text-secondary font-normal">(RM {{ number_format($rates['Ketua Keluarga'] ?? 0, 2) }})</span></span>
                        </div>
                    </div>

                    <div>
                        <p class="text-eyebrow text-tertiary mb-3">{{ __('hadkifayah.needs.adult_category') }}</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <x-app-input :label="__('hadkifayah.needs.spouse')" name="n_isteri_suami" type="number" min="0" max="20" step="1" x-model.number="n_isteri_suami" placeholder="0" :hint="__('hadkifayah.needs.rate_per_person', ['rate' => number_format($rates['Dewasa']['Isteri / Suami'] ?? 0, 2)])" />
                            <x-app-input :label="__('hadkifayah.needs.parents')" name="n_ibu_bapa" type="number" min="0" max="20" step="1" x-model.number="n_ibu_bapa" placeholder="0" :hint="__('hadkifayah.needs.rate_per_person', ['rate' => number_format($rates['Dewasa']['Ibu Bapa Tanggungan'] ?? 0, 2)])" />
                            <x-app-input :label="__('hadkifayah.needs.adult_unemployed')" name="n_dewasa_tidak_bekerja" type="number" min="0" max="20" step="1" x-model.number="n_dewasa_tidak_bekerja" placeholder="0" :hint="__('hadkifayah.needs.rate_per_person', ['rate' => number_format($rates['Dewasa']['Dewasa Tidak Bekerja'] ?? 0, 2)])" />
                            <x-app-input :label="__('hadkifayah.needs.adult_working_dependant')" name="n_dewasa_bekerja_tanggung" type="number" min="0" max="20" step="1" x-model.number="n_dewasa_bekerja_tanggung" placeholder="0" :hint="__('hadkifayah.needs.rate_per_person', ['rate' => number_format($rates['Dewasa']['Dewasa Bekerja Tetapi Masih Ditanggung'] ?? 0, 2)])" />
                        </div>
                    </div>

                    <div>
                        <p class="text-eyebrow text-tertiary mb-3">{{ __('hadkifayah.needs.education_category') }}</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <x-app-input :label="__('hadkifayah.needs.higher_education')" name="n_ipt" type="number" min="0" max="20" step="1" x-model.number="n_ipt" placeholder="0" :hint="__('hadkifayah.needs.rate_per_person', ['rate' => number_format($rates['IPT'] ?? 0, 2)])" />
                            <x-app-input :label="__('hadkifayah.needs.teenager')" name="n_remaja" type="number" min="0" max="20" step="1" x-model.number="n_remaja" placeholder="0" :hint="__('hadkifayah.needs.rate_per_person', ['rate' => number_format($rates['Remaja'] ?? 0, 2)])" />
                            <x-app-input :label="__('hadkifayah.needs.primary_school')" name="n_kanak_rendah" type="number" min="0" max="20" step="1" x-model.number="n_kanak_rendah" placeholder="0" :hint="__('hadkifayah.needs.rate_per_person', ['rate' => number_format($rates['Kanak-Kanak']['Sekolah Rendah'] ?? 0, 2)])" />
                            <x-app-input :label="__('hadkifayah.needs.child_not_school')" name="n_kanak_tidak_bersekolah" type="number" min="0" max="20" step="1" x-model.number="n_kanak_tidak_bersekolah" placeholder="0" />
                            <x-app-input :label="__('hadkifayah.needs.child_under_5')" name="n_kanak_bawah_5" type="number" min="0" max="20" step="1" x-model.number="n_kanak_bawah_5" placeholder="0" />
                        </div>
                    </div>

                    <div class="soft-panel p-3 flex items-center gap-2 text-small">
                        <i class="fa-solid fa-circle-info text-primary text-[13px]"></i>
                        <span class="text-secondary">{{ __('hadkifayah.needs.total_dependants') }}</span>
                        <span class="text-text font-semibold" x-text="totalTanggungan + ' ' + dependantUnit"></span>
                    </div>
                </div>
            </x-form-section>

            <x-form-section :title="__('hadkifayah.housing.title')" :description="__('hadkifayah.housing.description')" icon="fa-house" accent="warning">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-app-select :label="__('hadkifayah.needs.location')" name="lokasi" x-model="lokasi">
                        <option value="bandaraya">{{ __('hadkifayah.locations.bandaraya') }}</option>
                        <option value="bandar">{{ __('hadkifayah.locations.bandar') }}</option>
                        <option value="luar_bandar">{{ __('hadkifayah.locations.luar_bandar') }}</option>
                    </x-app-select>
                    <x-app-select :label="__('hadkifayah.needs.house_status')" name="status_rumah" x-model="status_rumah">
                        <option value="percuma">{{ __('hadkifayah.house_statuses.percuma') }}</option>
                        <option value="berbayar">{{ __('hadkifayah.house_statuses.berbayar') }}</option>
                    </x-app-select>
                </div>
            </x-form-section>

            <x-form-section :title="__('hadkifayah.medical.title')" :description="__('hadkifayah.medical.description')" icon="fa-stethoscope" accent="danger">
                <x-app-input :label="__('hadkifayah.medical.cost')" name="kos_sebut_harga_perubatan" type="number" step="0.01" min="0" x-model.number="kos_sebut_harga_perubatan" placeholder="0.00" icon="fa-file-medical" :hint="__('hadkifayah.medical.hint')" />
                <div class="soft-panel p-3 text-small text-secondary">
                    <i class="fa-solid fa-circle-info text-primary text-[13px] mr-1.5"></i>
                    {{ __('hadkifayah.medical.formula') }}
                </div>
            </x-form-section>

            <div class="flex items-center gap-3 flex-wrap">
                <x-app-button variant="primary" size="lg" icon="fa-calculator" @click="runPreview()">{{ __('hadkifayah.buttons.recalculate') }}</x-app-button>
                <x-app-button variant="secondary" size="lg" icon="fa-rotate-left" @click="reset()">{{ __('hadkifayah.buttons.reset') }}</x-app-button>
                <x-app-button variant="outline" size="lg" icon="fa-print" @click="printResult()">{{ __('hadkifayah.buttons.print') }}</x-app-button>
            </div>
        </div>

        <div class="space-y-6 lg:sticky lg:top-6 lg:self-start">
            <x-result-card :label="__('hadkifayah.result.income_total')" :subtext="__('hadkifayah.result.income_subtext')" icon="fa-wallet" status="primary" accent="primary">
                <p class="text-metric text-text mt-1 tabular-nums" x-text="'RM ' + pendapatanTotal.toFixed(2)"></p>
                <p class="text-small text-secondary mt-2">{{ __('hadkifayah.income.auto_hint') }}</p>
            </x-result-card>

            <x-result-card :label="__('hadkifayah.result.threshold_total')" :subtext="__('hadkifayah.result.threshold_subtext')" icon="fa-calculator" status="primary" accent="success">
                <p class="text-metric text-text mt-1 tabular-nums" x-text="result ? 'RM ' + Number(result.had_kifayah_total).toFixed(2) : 'RM 0.00'"></p>
                <div x-show="result && !result.rates_configured" x-cloak class="mt-3 p-3 rounded-[8px] bg-warning-soft border border-warning/20 text-small text-text">
                    <i class="fa-solid fa-triangle-exclamation text-warning mr-1.5"></i>
                    {{ __('hadkifayah.result.rates_missing') }}
                </div>
                <div class="mt-3 pt-3 border-t border-divider space-y-1.5 text-small" x-show="result">
                    <template x-for="row in (result ? result.breakdown : [])" :key="row.label">
                        <div class="flex justify-between gap-2">
                            <span class="text-secondary truncate" x-text="row.label"></span>
                            <span class="text-text font-medium tabular-nums" x-text="'RM ' + Number(row.subtotal).toFixed(2)"></span>
                        </div>
                    </template>
                </div>
            </x-result-card>

            <x-result-card :label="__('hadkifayah.result.difference')" :subtext="__('hadkifayah.result.difference_subtext')" icon="fa-scale-balanced" x-bind:status="result && result.baki < 0 ? 'success' : 'danger'" x-bind:accent="result && result.baki < 0 ? 'success' : 'danger'">
                <p class="text-metric text-text mt-1 tabular-nums" x-text="result ? 'RM ' + Number(result.baki).toFixed(2) : 'RM 0.00'"></p>
            </x-result-card>

            <x-result-card :label="__('hadkifayah.result.medical_aid')" :subtext="__('hadkifayah.result.medical_subtext')" icon="fa-stethoscope" status="danger" accent="danger">
                <p class="text-metric text-text mt-1 tabular-nums" x-text="result && result.kos_perubatan > 0 && result.jumlah_nilai_perubatan !== null ? 'RM ' + Number(result.bantuan_perubatan).toFixed(2) : '—'"></p>
                <div x-show="result && result.kos_perubatan > 0" x-cloak class="mt-3 pt-3 border-t border-divider space-y-1.5 text-small">
                    <div class="flex justify-between gap-2">
                        <span class="text-secondary">{{ __('hadkifayah.result.medical_cost') }}</span>
                        <span class="text-text font-medium tabular-nums" x-text="'RM ' + Number(result ? result.kos_perubatan : 0).toFixed(2)"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-secondary">{{ __('hadkifayah.result.medical_value') }}</span>
                        <span class="text-text font-medium tabular-nums" x-text="result && result.jumlah_nilai_perubatan !== null ? 'RM ' + Number(result.jumlah_nilai_perubatan).toFixed(2) : '—'"></span>
                    </div>
                </div>
                <div x-show="result && result.kos_perubatan > 0 && !result.rates_configured" x-cloak class="mt-3 p-3 rounded-[8px] bg-warning-soft border border-warning/20 text-small text-text">
                    <i class="fa-solid fa-triangle-exclamation text-warning mr-1.5"></i>
                    {{ __('hadkifayah.result.medical_missing') }}
                </div>
            </x-result-card>

            <x-app-card class="p-6" :hover="false" elevated>
                <div class="flex items-center justify-between mb-5">
                    <div>
                        <p class="text-eyebrow text-primary">{{ __('hadkifayah.assessment.eyebrow') }}</p>
                        <h2 class="text-h3 text-text mt-1">{{ __('hadkifayah.assessment.title') }}</h2>
                    </div>
                    <div class="w-11 h-11 rounded-[8px] bg-primary-soft text-primary flex items-center justify-center">
                        <i class="fa-solid fa-brain text-[16px]"></i>
                    </div>
                </div>

                <div x-show="loading" class="text-center py-4 text-small text-secondary flex items-center justify-center gap-2">
                    <span class="inline-flex items-center gap-1 align-middle">
                        <span class="ai-typing-dot"></span>
                        <span class="ai-typing-dot"></span>
                        <span class="ai-typing-dot"></span>
                    </span>
                    <span>{{ __('hadkifayah.assessment.calculating') }}</span>
                </div>

                <div x-show="!loading && !result" class="text-center py-4 text-small text-secondary">
                    {{ __('hadkifayah.assessment.empty') }}
                </div>

                <div x-show="!loading && result" class="space-y-4">
                    <div>
                        <p class="text-eyebrow text-tertiary mb-1.5">{{ __('hadkifayah.assessment.status') }}</p>
                        <x-status-badge status="primary" x-bind:status="statusVariant">
                            <span x-text="statusLabel"></span>
                        </x-status-badge>
                    </div>

                    <div x-show="!loading && result && result.rates_configured" x-cloak class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-eyebrow text-tertiary mb-1.5">{{ __('hadkifayah.assessment.asnaf_category') }}</p>
                            <span class="badge" :class="asnafBadgeClass">
                                <span x-text="asnafLabel"></span>
                            </span>
                        </div>
                        <div class="text-right">
                            <p class="text-eyebrow text-tertiary mb-1.5">{{ __('hadkifayah.assessment.income_ratio') }}</p>
                            <p class="text-body text-text font-semibold tabular-nums" x-text="incomeRatioLabel"></p>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <p class="text-eyebrow text-tertiary">{{ __('hadkifayah.assessment.confidence') }}</p>
                            <p class="text-body text-text font-semibold tabular-nums" x-text="result ? result.confidence + '%' : '—'"></p>
                        </div>
                        <div class="h-2 bg-muted rounded-pill overflow-hidden">
                            <div class="h-full rounded-pill transition-all duration-700" :class="statusVariant === 'success' ? 'bg-success' : (statusVariant === 'danger' ? 'bg-danger' : 'bg-primary')" :style="'width: ' + (result ? result.confidence : 0) + '%'"></div>
                        </div>
                    </div>

                    <div>
                        <p class="text-eyebrow text-tertiary mb-1.5">{{ __('hadkifayah.assessment.recommendation') }}</p>
                        <p class="text-small text-text leading-relaxed" x-text="result ? result.recommendation : '—'"></p>
                    </div>

                    <div>
                        <p class="text-eyebrow text-tertiary mb-2">{{ __('hadkifayah.assessment.reasoning') }}</p>
                        <ul class="space-y-1.5 text-small">
                            <template x-for="(line, idx) in (result ? result.reasoning : [])" :key="idx">
                                <li class="text-text leading-relaxed" x-text="line"></li>
                            </template>
                        </ul>
                    </div>
                </div>
            </x-app-card>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        window.realtimeReloadOn?.(['hadkifayah']);
    });
</script>
@endpush
