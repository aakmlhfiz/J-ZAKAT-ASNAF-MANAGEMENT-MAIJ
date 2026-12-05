@extends('portal.layouts.app')
@section('title', isset($application) ? __('applications.create.edit_title') : __('applications.create.title'))
@section('page-title', isset($application) ? __('applications.create.edit_page_title') : __('applications.create.page_title'))

@section('content')
@php
    $user = auth('portal')->user();
    $isEdit = isset($application);
    $app = $application ?? null;
    $old = fn (string $key, $default = null) => old($key, $app ? ($app->{$key} ?? $default) : $default);
@endphp

<div class="w-full" x-data="applicationForm()">
    {{-- Header --}}
    <div class="mb-5 overflow-hidden rounded-[14px] border border-[#D5E3F1] bg-gradient-to-br from-[#F8FBFE] via-white to-[#F1F7FB] p-6 md:p-7">
        <div class="flex flex-col gap-5 md:flex-row md:items-start md:justify-between">
            <div class="flex min-w-0 items-start gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-[11px] bg-[#15345B] text-white shadow-[0_12px_24px_-16px_rgba(21,52,91,0.7)]">
                    <x-icon name="file-text" :size="22" />
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[10px] font-semibold uppercase tracking-[0.12em] text-[#245B91]">{{ __('applications.create.page_title') }}</span>
                        <span class="badge badge-warning">{{ __('applications.create.summary_draft') }}</span>
                    </div>
                    <h1 class="mt-2 text-[24px] font-semibold leading-tight tracking-[-0.025em] text-text sm:text-[28px]">
                        {{ $isEdit ? __('applications.create.edit_heading') : __('applications.create.heading') }}
                    </h1>
                    <p class="mt-1.5 max-w-2xl text-small leading-relaxed text-secondary">
                        {{ $isEdit ? __('applications.create.edit_subtitle') : __('applications.create.subtitle') }}
                    </p>
                </div>
            </div>

            <div class="rounded-[10px] border border-[#D5E3F1] bg-white/75 px-4 py-3 text-[11px] text-secondary backdrop-blur md:min-w-[175px]">
                <p class="flex items-center gap-2 font-medium text-text">
                    <x-icon name="circle-check" :size="14" class="text-[#15803D]" />
                    {{ __('applications.create.required_hint') }}
                </p>
            </div>
        </div>

        <div class="mt-6">
            <div class="flex items-center justify-between text-[11px] font-medium text-secondary">
                <span>
                    {{ __('applications.create.step_label') }}
                    <span class="font-semibold text-text" x-text="step + 1"></span>
                    /
                    <span x-text="steps.length"></span>
                </span>
                <span class="font-semibold text-[#245B91]" x-text="stepPercent + '%'"></span>
            </div>
            <div class="mt-2 h-1.5 overflow-hidden rounded-pill bg-[#DFEAF5]">
                <div class="h-full rounded-pill bg-gradient-to-r from-[#15345B] to-[#3D7DB5] transition-all duration-500" :style="'width: ' + stepPercent + '%'"></div>
            </div>

            <div class="mt-4 grid max-w-4xl grid-cols-3 gap-2">
                <template x-for="(label, i) in steps" :key="i">
                    <div class="flex min-w-0 items-center gap-2">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border text-[12px] font-semibold transition-all duration-300"
                            :class="i < step ? 'border-[#15803D] bg-[#15803D] text-white' : (i === step ? 'border-[#15345B] bg-[#15345B] text-white shadow-[0_8px_18px_-12px_rgba(21,52,91,0.9)]' : 'border-[#D5E3F1] bg-white text-[#5B6B7F]')"
                            x-text="i + 1"></span>
                        <span class="hidden truncate text-[11px] font-medium sm:block" :class="i <= step ? 'text-[#15345B]' : 'text-[#5B6B7F]'" x-text="label"></span>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_320px] lg:items-start xl:grid-cols-[minmax(0,1fr)_340px]">
        <div class="min-w-0">
            <x-app-card padding="p-0" class="overflow-hidden" :hover="false">
                <form method="POST" action="{{ $isEdit ? route('user.applications.update', $application->id) : route('user.applications.store') }}" enctype="multipart/form-data">
                    @csrf
                    @if($isEdit)
                        @method('PUT')
                    @endif

                    {{-- Step 1: Maklumat Peribadi & Alamat --}}
                    <div x-show="step === 0" class="p-6 md:p-7">
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[9px] bg-[#EAF1F8] text-[#245B91]">
                                <x-icon name="user" :size="17" />
                            </span>
                            <div>
                                <h2 class="text-[15px] font-semibold text-text">{{ __('applications.create.section_personal') }}</h2>
                                <p class="mt-1 text-[11.5px] leading-relaxed text-secondary">{{ __('applications.create.section_personal_desc') }}</p>
                            </div>
                        </div>

                        <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                            <div>
                                <label class="block text-small font-medium text-text mb-1.5">{{ __('applications.create.full_name') }} <span class="text-danger">*</span></label>
                                <input type="text" name="full_name" x-model="form.full_name" required
                                    class="input-base w-full @error('full_name') input-error @enderror">
                                @error('full_name') <p class="text-small text-danger mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-small font-medium text-text mb-1.5">{{ __('applications.create.ic_no') }} <span class="text-danger">*</span></label>
                                <input type="text" name="ic_no" x-model="form.ic_no" required maxlength="12"
                                    class="input-base w-full @error('ic_no') input-error @enderror">
                                @error('ic_no') <p class="text-small text-danger mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-small font-medium text-text mb-1.5">{{ __('applications.create.date_of_birth') }}</label>
                                <input type="date" name="date_of_birth" x-model="form.date_of_birth"
                                    class="input-base w-full @error('date_of_birth') input-error @enderror">
                                @error('date_of_birth') <p class="text-small text-danger mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-small font-medium text-text mb-1.5">{{ __('applications.create.gender') }}</label>
                                <select name="gender" x-model="form.gender" class="input-base w-full @error('gender') input-error @enderror">
                                    <option value="">{{ __('applications.create.gender_placeholder') }}</option>
                                    <option value="male">{{ __('applications.gender.male') }}</option>
                                    <option value="female">{{ __('applications.gender.female') }}</option>
                                </select>
                                @error('gender') <p class="text-small text-danger mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-small font-medium text-text mb-1.5">{{ __('applications.create.phone') }} <span class="text-danger">*</span></label>
                                <input type="text" name="phone" x-model="form.phone" required
                                    class="input-base w-full @error('phone') input-error @enderror">
                                @error('phone') <p class="text-small text-danger mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-small font-medium text-text mb-1.5">{{ __('applications.create.email') }} <span class="text-danger">*</span></label>
                                <input type="email" name="email" x-model="form.email" required
                                    class="input-base w-full @error('email') input-error @enderror">
                                @error('email') <p class="text-small text-danger mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="my-7 h-px bg-divider"></div>

                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[9px] bg-[#EAF1F8] text-[#245B91]">
                                <x-icon name="map-pin" :size="17" />
                            </span>
                            <div>
                                <h2 class="text-[15px] font-semibold text-text">{{ __('applications.create.section_address') }}</h2>
                                <p class="mt-1 text-[11.5px] leading-relaxed text-secondary">{{ __('applications.create.section_address_desc') }}</p>
                            </div>
                        </div>

                        <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                            <div class="sm:col-span-2 xl:col-span-3">
                                <label class="block text-small font-medium text-text mb-1.5">{{ __('applications.create.address') }}</label>
                                <textarea name="address" x-model="form.address" rows="3" class="input-base w-full @error('address') input-error @enderror"></textarea>
                                @error('address') <p class="text-small text-danger mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-small font-medium text-text mb-1.5">{{ __('applications.create.district') }}</label>
                                <input type="text" name="district" x-model="form.district"
                                    class="input-base w-full @error('district') input-error @enderror">
                                @error('district') <p class="text-small text-danger mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-small font-medium text-text mb-1.5">{{ __('applications.create.state') }}</label>
                                <select name="state" x-model="form.state" class="input-base w-full @error('state') input-error @enderror">
                                    <option value="">{{ __('applications.create.state_placeholder') }}</option>
                                    @foreach($states as $st)
                                        <option value="{{ $st }}">{{ $st }}</option>
                                    @endforeach
                                </select>
                                @error('state') <p class="text-small text-danger mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-small font-medium text-text mb-1.5">{{ __('applications.create.postcode') }}</label>
                                <input type="text" name="postcode" x-model="form.postcode" maxlength="5"
                                    class="input-base w-full @error('postcode') input-error @enderror">
                                @error('postcode') <p class="text-small text-danger mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Step 2: Isi Rumah & Pendapatan --}}
                    <div x-show="step === 1" x-cloak class="p-6 md:p-7">
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[9px] bg-[#EAF1F8] text-[#245B91]">
                                <x-icon name="users" :size="17" />
                            </span>
                            <div>
                                <h2 class="text-[15px] font-semibold text-text">{{ __('applications.create.section_household') }}</h2>
                                <p class="mt-1 text-[11.5px] leading-relaxed text-secondary">{{ __('applications.create.section_household_desc') }}</p>
                            </div>
                        </div>

                        <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                            <div>
                                <label class="block text-small font-medium text-text mb-1.5">{{ __('applications.create.marital_status') }}</label>
                                <select name="marital_status" x-model="form.marital_status" class="input-base w-full @error('marital_status') input-error @enderror">
                                    <option value="">{{ __('common.actions.select') }}</option>
                                    <option value="single">{{ __('applications.marital.single') }}</option>
                                    <option value="married">{{ __('applications.marital.married') }}</option>
                                    <option value="divorced">{{ __('applications.marital.divorced') }}</option>
                                    <option value="widowed">{{ __('applications.marital.widowed') }}</option>
                                </select>
                                @error('marital_status') <p class="text-small text-danger mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-small font-medium text-text mb-1.5">{{ __('applications.create.lokasi') }} <span class="text-danger">*</span></label>
                                <select name="lokasi" x-model="form.lokasi" required class="input-base w-full @error('lokasi') input-error @enderror">
                                    @foreach(__('hadkifayah.locations') as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('lokasi') <p class="text-small text-danger mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-small font-medium text-text mb-1.5">{{ __('applications.create.status_rumah') }} <span class="text-danger">*</span></label>
                                <select name="status_rumah" x-model="form.status_rumah" required class="input-base w-full @error('status_rumah') input-error @enderror">
                                    @foreach(__('hadkifayah.house_statuses') as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('status_rumah') <p class="text-small text-danger mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-small font-medium text-text mb-1.5">{{ __('applications.create.occupation') }}</label>
                                <input type="text" name="occupation" x-model="form.occupation"
                                    class="input-base w-full @error('occupation') input-error @enderror">
                                @error('occupation') <p class="text-small text-danger mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-small font-medium text-text mb-1.5">{{ __('applications.create.income_source') }}</label>
                                <select name="income_source" x-model="form.income_source" class="input-base w-full @error('income_source') input-error @enderror">
                                    <option value="">{{ __('common.actions.select') }}</option>
                                    <option value="employment">{{ __('applications.income_source.employment') }}</option>
                                    <option value="business">{{ __('applications.income_source.business') }}</option>
                                    <option value="pension">{{ __('applications.income_source.pension') }}</option>
                                    <option value="none">{{ __('applications.income_source.none') }}</option>
                                    <option value="other">{{ __('applications.income_source.other') }}</option>
                                </select>
                                @error('income_source') <p class="text-small text-danger mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-small font-medium text-text mb-1.5">{{ __('applications.create.monthly_income') }} <span class="text-danger">*</span></label>
                                <input type="number" name="monthly_income" x-model="form.monthly_income" required min="0" step="0.01"
                                    class="input-base w-full @error('monthly_income') input-error @enderror">
                                @error('monthly_income') <p class="text-small text-danger mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-small font-medium text-text mb-1.5">{{ __('applications.create.spouse_income') }}</label>
                                <input type="number" name="spouse_income" x-model="form.spouse_income" min="0" step="0.01"
                                    class="input-base w-full @error('spouse_income') input-error @enderror">
                                @error('spouse_income') <p class="text-small text-danger mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div class="sm:col-span-2 xl:col-span-3">
                                <label class="block text-small font-medium text-text mb-1.5">{{ __('applications.create.medical_cost') }}</label>
                                <input type="number" name="kos_sebut_harga_perubatan" x-model.number="form.kos_sebut_harga_perubatan" min="0" step="0.01"
                                    class="input-base w-full @error('kos_sebut_harga_perubatan') input-error @enderror">
                                <p class="text-small text-secondary mt-1">{{ __('applications.create.medical_hint') }}</p>
                                @error('kos_sebut_harga_perubatan') <p class="text-small text-danger mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="my-7 h-px bg-divider"></div>

                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[9px] bg-[#EAF1F8] text-[#245B91]">
                                <x-icon name="users" :size="17" />
                            </span>
                            <div>
                                <h2 class="text-[15px] font-semibold text-text">{{ __('applications.create.section_composition') }}</h2>
                                <p class="mt-1 text-[11.5px] leading-relaxed text-secondary">{{ __('applications.create.section_composition_desc') }}</p>
                            </div>
                        </div>

                        @php
                            $maijFields = [
                                'n_isteri_suami' => __('applications.create.n_isteri_suami'),
                                'n_ibu_bapa' => __('applications.create.n_ibu_bapa'),
                                'n_dewasa_tidak_bekerja' => __('applications.create.n_dewasa_tidak_bekerja'),
                                'n_dewasa_bekerja_tanggung' => __('applications.create.n_dewasa_bekerja_tanggung'),
                                'n_ipt' => __('applications.create.n_ipt'),
                                'n_remaja' => __('applications.create.n_remaja'),
                                'n_kanak_rendah' => __('applications.create.n_kanak_rendah'),
                                'n_kanak_tadika' => __('applications.create.n_kanak_tadika'),
                                'n_kanak_tidak_bersekolah' => __('applications.create.n_kanak_tidak_bersekolah'),
                                'n_kanak_bawah_5' => __('applications.create.n_kanak_bawah_5'),
                            ];
                        @endphp

                        <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5">
                            @foreach($maijFields as $key => $label)
                                <div>
                                    <label class="block text-caption font-medium text-text mb-1.5">{{ $label }}</label>
                                    <input type="number" name="{{ $key }}" x-model.number="form.{{ $key }}" required min="0" max="20"
                                        class="input-base w-full text-center @error($key) input-error @enderror">
                                    @error($key) <p class="text-small text-danger mt-1">{{ $message }}</p> @enderror
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-4 flex items-center justify-between gap-3 rounded-[10px] border border-[#D5E3F1] bg-[#F8FAFC] px-4 py-3">
                            <span class="text-small text-secondary">{{ __('applications.create.household_total') }}</span>
                            <span class="text-body font-semibold text-text"><span x-text="householdTotal"></span> {{ __('applications.create.people') }}</span>
                        </div>

                        <div class="my-7 h-px bg-divider"></div>

                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[9px] bg-[#EAF1F8] text-[#245B91]">
                                <x-icon name="hand-heart" :size="17" />
                            </span>
                            <div>
                                <h2 class="text-[15px] font-semibold text-text">{{ __('applications.create.section_assistance') }}</h2>
                                <p class="mt-1 text-[11.5px] leading-relaxed text-secondary">{{ __('applications.create.section_assistance_desc') }}</p>
                            </div>
                        </div>

                        <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="block text-small font-medium text-text mb-1.5">{{ __('applications.create.assistance_type') }}</label>
                                <select name="assistance_type" x-model="form.assistance_type" class="input-base w-full @error('assistance_type') input-error @enderror">
                                    <option value="">{{ __('applications.create.assistance_type_placeholder') }}</option>
                                    @foreach($assistanceGroups as $group => $types)
                                        <optgroup label="{{ $group }}">
                                            @foreach($types as $type)
                                                <option value="{{ $type }}">{{ $type }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                                @error('assistance_type') <p class="text-small text-danger mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-small font-medium text-text mb-1.5">{{ __('applications.create.assistance_frequency') }}</label>
                                <select name="assistance_frequency" x-model="form.assistance_frequency" class="input-base w-full @error('assistance_frequency') input-error @enderror">
                                    <option value="">{{ __('common.actions.select') }}</option>
                                    <option value="monthly">{{ __('applications.frequency.monthly') }}</option>
                                    <option value="one_off">{{ __('applications.frequency.one_off') }}</option>
                                </select>
                                @error('assistance_frequency') <p class="text-small text-danger mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-small font-medium text-text mb-1.5">{{ __('applications.create.ic_document') }}</label>
                                <input type="file" name="ic_document" accept=".pdf,.jpg,.jpeg,.png"
                                    class="input-base w-full @error('ic_document') input-error @enderror">
                                @error('ic_document') <p class="text-small text-danger mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-small font-medium text-text mb-1.5">{{ __('applications.create.salary_document') }}</label>
                                <input type="file" name="salary_document" accept=".pdf,.jpg,.jpeg,.png"
                                    class="input-base w-full @error('salary_document') input-error @enderror">
                                @error('salary_document') <p class="text-small text-danger mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Step 3: Semakan --}}
                    <div x-show="step === 2" x-cloak class="p-6 md:p-7">
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[9px] bg-[#EAF1F8] text-[#245B91]">
                                <x-icon name="clipboard-check" :size="17" />
                            </span>
                            <div>
                                <h2 class="text-[15px] font-semibold text-text">{{ __('applications.create.review_title') }}</h2>
                                <p class="mt-1 text-[11.5px] leading-relaxed text-secondary">{{ __('applications.create.review_desc') }}</p>
                            </div>
                        </div>

                        <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                            <div class="rounded-[10px] border border-divider bg-[#FBFDFF] p-4">
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="text-[11px] font-semibold uppercase tracking-[0.08em] text-[#245B91]">{{ __('applications.create.review_personal') }}</h3>
                                    <button type="button" @click="goToStep(0)" class="text-[11px] font-semibold text-primary hover:underline">{{ __('common.actions.edit') }}</button>
                                </div>
                                <dl class="mt-3 space-y-2 text-[12px]">
                                    <div class="flex justify-between gap-3"><dt class="text-secondary">{{ __('applications.create.review.name') }}</dt><dd class="font-medium text-right text-text" x-text="form.full_name || '—'"></dd></div>
                                    <div class="flex justify-between gap-3"><dt class="text-secondary">{{ __('applications.create.review.ic') }}</dt><dd class="font-medium text-right text-text" x-text="form.ic_no || '—'"></dd></div>
                                    <div class="flex justify-between gap-3"><dt class="text-secondary">{{ __('applications.create.review.phone') }}</dt><dd class="font-medium text-right text-text" x-text="form.phone || '—'"></dd></div>
                                    <div class="flex justify-between gap-3"><dt class="text-secondary">{{ __('applications.create.review.email') }}</dt><dd class="font-medium text-right text-text truncate max-w-[170px]" x-text="form.email || '—'"></dd></div>
                                </dl>
                            </div>

                            <div class="rounded-[10px] border border-divider bg-[#FBFDFF] p-4">
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="text-[11px] font-semibold uppercase tracking-[0.08em] text-[#245B91]">{{ __('applications.create.review_address') }}</h3>
                                    <button type="button" @click="goToStep(0)" class="text-[11px] font-semibold text-primary hover:underline">{{ __('common.actions.edit') }}</button>
                                </div>
                                <dl class="mt-3 space-y-2 text-[12px]">
                                    <div><dt class="text-secondary">{{ __('applications.create.address') }}</dt><dd class="mt-1 font-medium leading-relaxed text-text" x-text="form.address || '—'"></dd></div>
                                    <div class="flex justify-between gap-3"><dt class="text-secondary">{{ __('applications.create.district') }}</dt><dd class="font-medium text-right text-text" x-text="form.district || '—'"></dd></div>
                                    <div class="flex justify-between gap-3"><dt class="text-secondary">{{ __('applications.create.state') }}</dt><dd class="font-medium text-right text-text" x-text="form.state || '—'"></dd></div>
                                </dl>
                            </div>

                            <div class="rounded-[10px] border border-divider bg-[#FBFDFF] p-4">
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="text-[11px] font-semibold uppercase tracking-[0.08em] text-[#245B91]">{{ __('applications.create.review_household') }}</h3>
                                    <button type="button" @click="goToStep(1)" class="text-[11px] font-semibold text-primary hover:underline">{{ __('common.actions.edit') }}</button>
                                </div>
                                <dl class="mt-3 space-y-2 text-[12px]">
                                    <div class="flex justify-between gap-3"><dt class="text-secondary">{{ __('applications.create.review.households') }}</dt><dd class="font-medium text-right text-text" x-text="householdTotal"></dd></div>
                                    <div class="flex justify-between gap-3"><dt class="text-secondary">{{ __('applications.create.review.income') }}</dt><dd class="font-medium text-right text-text" x-text="incomeLabel"></dd></div>
                                    <div class="flex justify-between gap-3"><dt class="text-secondary">{{ __('applications.create.review.spouse_income') }}</dt><dd class="font-medium text-right text-text" x-text="'RM ' + Number(form.spouse_income || 0).toFixed(2)"></dd></div>
                                    <div class="flex justify-between gap-3"><dt class="text-secondary">{{ __('applications.create.review.lokasi') }}</dt><dd class="font-medium text-right text-text" x-text="form.lokasi || '—'"></dd></div>
                                </dl>
                            </div>

                            <div class="rounded-[10px] border border-divider bg-[#FBFDFF] p-4">
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="text-[11px] font-semibold uppercase tracking-[0.08em] text-[#245B91]">{{ __('applications.create.review_assistance') }}</h3>
                                    <button type="button" @click="goToStep(1)" class="text-[11px] font-semibold text-primary hover:underline">{{ __('common.actions.edit') }}</button>
                                </div>
                                <dl class="mt-3 space-y-2 text-[12px]">
                                    <div class="flex justify-between gap-3"><dt class="text-secondary">{{ __('applications.create.review.assistance_type') }}</dt><dd class="font-medium text-right text-text" x-text="form.assistance_type || '—'"></dd></div>
                                    <div class="flex justify-between gap-3"><dt class="text-secondary">{{ __('applications.create.review.frequency') }}</dt><dd class="font-medium text-right text-text" x-text="frequencyLabel"></dd></div>
                                    <div class="flex justify-between gap-3"><dt class="text-secondary">{{ __('applications.create.review.medical_cost') }}</dt><dd class="font-medium text-right text-text" x-text="'RM ' + Number(form.kos_sebut_harga_perubatan || 0).toFixed(2)"></dd></div>
                                </dl>
                            </div>
                        </div>

                        <div class="mt-4">
                            <x-hadkifayah-explainer :open="false" />
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div class="border-t border-divider bg-[#FBFDFF] px-5 py-4 md:px-7">
                        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex items-center gap-2">
                                <button type="button" class="btn btn-ghost btn-md" x-show="step > 0" @click="step--">
                                    <i class="fa-solid fa-arrow-left text-[13px]"></i>
                                    <span>{{ __('applications.create.before') }}</span>
                                </button>
                                <a href="{{ route('user.applications.index') }}" class="btn btn-ghost btn-md">{{ __('common.actions.cancel') }}</a>
                            </div>
                            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center">
                                <span class="hidden max-w-[220px] text-[10px] leading-tight text-tertiary sm:block" x-show="step === 2">{{ __('applications.create.draft_hint') }}</span>
                                <button type="button" class="btn btn-primary btn-md w-full sm:w-auto" x-show="step < 2" @click="nextStep()">
                                    <span>{{ __('applications.create.next') }}</span>
                                    <i class="fa-solid fa-arrow-right text-[13px]"></i>
                                </button>
                                <button type="submit" class="btn btn-primary btn-md w-full sm:w-auto" x-show="step === 2">
                                    <i class="fa-solid {{ $isEdit ? 'fa-floppy-disk' : 'fa-file-pen' }} text-[13px]"></i>
                                    <span>{{ $isEdit ? __('applications.create.save_changes') : __('applications.create.save_draft') }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </x-app-card>
        </div>

        {{-- Summary sidebar --}}
        <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
            <x-app-card class="p-5" :hover="false">
                <div class="flex items-center gap-2">
                    <span class="flex h-8 w-8 items-center justify-center rounded-[8px] bg-[#EAF1F8] text-[#245B91]">
                        <x-icon name="calculator" :size="15" />
                    </span>
                    <h2 class="text-[13px] font-semibold text-text">{{ __('applications.create.summary_title') }}</h2>
                </div>
                <dl class="mt-4 space-y-3 text-[12px]">
                    <div class="flex justify-between gap-3">
                        <dt class="text-secondary">{{ __('applications.create.review.name') }}</dt>
                        <dd class="max-w-[165px] truncate text-right font-medium text-text" x-text="form.full_name || '—'"></dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-secondary">{{ __('applications.create.summary_income') }}</dt>
                        <dd class="font-semibold text-text" x-text="incomeLabel"></dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-secondary">{{ __('applications.create.summary_household') }}</dt>
                        <dd class="font-medium text-text"><span x-text="householdTotal"></span> {{ __('applications.create.people') }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-secondary">{{ __('applications.create.summary_assistance') }}</dt>
                        <dd class="max-w-[165px] text-right font-medium text-text" x-text="form.assistance_type || '—'"></dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 border-t border-divider pt-3">
                        <dt class="text-secondary">{{ __('applications.create.summary_status') }}</dt>
                        <dd><span class="badge badge-warning">{{ __('applications.create.summary_draft') }}</span></dd>
                    </div>
                </dl>
            </x-app-card>

            <x-app-card class="p-5" :hover="false">
                <div class="flex h-9 w-9 items-center justify-center rounded-[9px] bg-[#EAF1F8] text-[#245B91]">
                    <x-icon name="phone" :size="16" />
                </div>
                <h2 class="mt-3 text-[13px] font-semibold text-text">{{ __('applications.create.help_title') }}</h2>
                <p class="mt-1.5 text-[11.5px] leading-relaxed text-secondary">{{ __('applications.create.help_desc') }}</p>
                <a href="tel:072282928" class="mt-3 inline-flex items-center gap-1.5 text-[12px] font-semibold text-primary hover:underline">
                    <x-icon name="phone" :size="13" />
                    {{ __('applications.create.help_call') }} {{ __('landing.footer.phone') }}
                </a>
            </x-app-card>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function applicationForm() {
        return {
            step: 0,
            steps: [
                @json(__('applications.create.steps.personal')),
                @json(__('applications.create.steps.household')),
                @json(__('applications.create.steps.review')),
            ],
            form: {
                full_name: @json($old('full_name', $user->name)),
                ic_no: @json($old('ic_no', $user->ic_no)),
                date_of_birth: @json(old('date_of_birth', $app?->date_of_birth?->format('Y-m-d') ?? $user->date_of_birth?->format('Y-m-d'))),
                gender: @json($old('gender', $user->gender)),
                phone: @json($old('phone', $user->phone)),
                email: @json($old('email', $user->email)),
                address: @json($old('address', $user->address)),
                district: @json($old('district', $user->district)),
                state: @json($old('state', $user->state)),
                postcode: @json($old('postcode', $user->postcode)),
                marital_status: @json($old('marital_status')),
                lokasi: @json($old('lokasi', 'bandar')),
                status_rumah: @json($old('status_rumah', 'percuma')),
                n_isteri_suami: @json($old('n_isteri_suami', 0)),
                n_ibu_bapa: @json($old('n_ibu_bapa', 0)),
                n_dewasa_tidak_bekerja: @json($old('n_dewasa_tidak_bekerja', 0)),
                n_dewasa_bekerja_tanggung: @json($old('n_dewasa_bekerja_tanggung', 0)),
                n_ipt: @json($old('n_ipt', 0)),
                n_remaja: @json($old('n_remaja', 0)),
                n_kanak_rendah: @json($old('n_kanak_rendah', 0)),
                n_kanak_tadika: @json($old('n_kanak_tadika', 0)),
                n_kanak_tidak_bersekolah: @json($old('n_kanak_tidak_bersekolah', 0)),
                n_kanak_bawah_5: @json($old('n_kanak_bawah_5', 0)),
                occupation: @json($old('occupation')),
                income_source: @json($old('income_source')),
                monthly_income: @json($old('monthly_income', 0)),
                spouse_income: @json($old('spouse_income', 0)),
                kos_sebut_harga_perubatan: @json($old('kos_sebut_harga_perubatan', 0)),
                assistance_type: @json($old('assistance_type')),
                assistance_frequency: @json($old('assistance_frequency')),
            },
            get householdTotal() {
                const keys = [
                    'n_isteri_suami',
                    'n_ibu_bapa',
                    'n_dewasa_tidak_bekerja',
                    'n_dewasa_bekerja_tanggung',
                    'n_ipt',
                    'n_remaja',
                    'n_kanak_rendah',
                    'n_kanak_tadika',
                    'n_kanak_tidak_bersekolah',
                    'n_kanak_bawah_5',
                ];

                return 1 + keys.reduce((total, key) => total + (parseInt(this.form[key], 10) || 0), 0);
            },
            get householdIncome() {
                return Number(this.form.monthly_income || 0) + Number(this.form.spouse_income || 0);
            },
            get incomeLabel() {
                return 'RM ' + this.householdIncome.toFixed(2);
            },
            get frequencyLabel() {
                return {
                    monthly: @json(__('applications.frequency.monthly')),
                    one_off: @json(__('applications.frequency.one_off')),
                }[this.form.assistance_frequency] || '—';
            },
            get stepPercent() {
                return Math.round(((this.step + 1) / this.steps.length) * 100);
            },
            goToStep(index) {
                if (index < this.step) {
                    this.step = index;
                }
            },
            nextStep() {
                if (this.step === 0) {
                    if (!this.form.full_name || !this.form.ic_no || !this.form.phone || !this.form.email) {
                        alert(@json(__('applications.create.required_fields')));
                        return;
                    }
                }
                if (this.step === 1) {
                    if (!this.form.lokasi || !this.form.status_rumah || this.form.monthly_income === '') {
                        alert(@json(__('applications.create.required_fields')));
                        return;
                    }
                }
                this.step++;
            },
        };
    }
</script>
@endpush
