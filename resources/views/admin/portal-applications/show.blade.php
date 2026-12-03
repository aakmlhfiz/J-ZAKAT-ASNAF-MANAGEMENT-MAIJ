@extends('layouts.app', [
    'title' => __('admin.portal_applications.show.title'),
    'subtitle' => $application->application_no,
])

@section('content')
@php
    $statusMeta = [
        'draft' => ['label' => __('applications.status.draft'), 'tone' => 'warning'],
        'submitted' => ['label' => __('applications.status.submitted'), 'tone' => 'primary'],
        'under_review' => ['label' => __('applications.status.under_review'), 'tone' => 'info'],
        'approved' => ['label' => __('applications.status.approved'), 'tone' => 'success'],
        'rejected' => ['label' => __('applications.status.rejected'), 'tone' => 'danger'],
        'incomplete' => ['label' => __('applications.status.incomplete'), 'tone' => 'warning'],
    ];
    $meta = $statusMeta[$application->status] ?? ['label' => ucfirst($application->status), 'tone' => 'secondary'];
    $canReview = in_array($application->status, ['submitted', 'under_review'], true);
    $maijFields = [
        'n_isteri_suami' => __('admin.portal_applications.fields.n_isteri_suami'),
        'n_ibu_bapa' => __('admin.portal_applications.fields.n_ibu_bapa'),
        'n_dewasa_tidak_bekerja' => __('admin.portal_applications.fields.n_dewasa_tidak_bekerja'),
        'n_dewasa_bekerja_tanggung' => __('admin.portal_applications.fields.n_dewasa_bekerja_tanggung'),
        'n_ipt' => __('admin.portal_applications.fields.n_ipt'),
        'n_remaja' => __('admin.portal_applications.fields.n_remaja'),
        'n_kanak_rendah' => __('admin.portal_applications.fields.n_kanak_rendah'),
        'n_kanak_tadika' => __('admin.portal_applications.fields.n_kanak_tadika'),
        'n_kanak_tidak_bersekolah' => __('admin.portal_applications.fields.n_kanak_tidak_bersekolah'),
        'n_kanak_bawah_5' => __('admin.portal_applications.fields.n_kanak_bawah_5'),
    ];
@endphp

<div class="mb-6 flex items-start justify-between gap-4 flex-wrap">
    <div class="flex items-start gap-3">
        <a href="{{ route('admin.portal-applications.index') }}" class="w-9 h-9 rounded-lg hover:bg-muted flex items-center justify-center text-tertiary hover:text-text transition-colors" aria-label="{{ __('admin.portal_applications.actions.back') }}">
            <i class="fa-solid fa-arrow-left text-[14px]"></i>
        </a>
        <div>
            <h1 class="text-title text-text">{{ $application->application_no }}</h1>
            <p class="text-body text-secondary mt-1">
                {{ $application->full_name }} · {{ $application->ic_no }}
                @if($application->submitted_at)
                    · {{ __('admin.portal_applications.show.submitted_at') }} {{ $application->submitted_at->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }}
                @endif
            </p>
        </div>
    </div>
    <div class="flex items-center gap-2">
        <x-status-badge :status="$meta['tone']">{{ $meta['label'] }}</x-status-badge>
        @if($profil)
            <x-app-button variant="outline" size="sm" icon="fa-id-card" :href="route('viewprofile', $profil->ic)">{{ __('admin.portal_applications.actions.open_profile') }}</x-app-button>
        @endif
    </div>
</div>

@if(session('success'))
    <div class="mb-5 p-4 surface flex items-center gap-3" style="background-color: var(--color-success-soft);">
        <i class="fa-solid fa-circle-check text-success"></i>
        <p class="text-body text-text font-medium">{{ session('success') }}</p>
    </div>
@endif
@if(session('error'))
    <div class="mb-5 p-4 surface flex items-center gap-3" style="background-color: var(--color-danger-soft);">
        <i class="fa-solid fa-circle-exclamation text-danger"></i>
        <p class="text-body text-text font-medium">{{ session('error') }}</p>
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-5">
        <x-app-card class="p-5" :hover="false">
            <h3 class="text-h3 text-text mb-4 flex items-center gap-2">
                <i class="fa-solid fa-user text-tertiary text-[14px]"></i>
                {{ __('admin.portal_applications.show.applicant_info') }}
            </h3>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3">
                <div class="flex justify-between gap-2 sm:block">
                    <dt class="text-small text-secondary">{{ __('admin.portal_applications.fields.name') }}</dt>
                    <dd class="text-body text-text font-medium">{{ $application->full_name }}</dd>
                </div>
                <div class="flex justify-between gap-2 sm:block">
                    <dt class="text-small text-secondary">{{ __('admin.portal_applications.fields.ic') }}</dt>
                    <dd class="text-body text-text font-medium">{{ $application->ic_no }}</dd>
                </div>
                <div class="flex justify-between gap-2 sm:block">
                    <dt class="text-small text-secondary">{{ __('admin.portal_applications.fields.phone') }}</dt>
                    <dd class="text-body text-text font-medium">{{ $application->phone }}</dd>
                </div>
                <div class="flex justify-between gap-2 sm:block">
                    <dt class="text-small text-secondary">{{ __('admin.portal_applications.fields.email') }}</dt>
                    <dd class="text-body text-text font-medium break-all">{{ $application->email }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-small text-secondary">{{ __('admin.portal_applications.fields.address') }}</dt>
                    <dd class="text-body text-text font-medium">{{ $application->address ?: '—' }}</dd>
                </div>
                <div class="flex justify-between gap-2 sm:block">
                    <dt class="text-small text-secondary">{{ __('admin.portal_applications.fields.district_state') }}</dt>
                    <dd class="text-body text-text font-medium">{{ trim(($application->district ?? '').', '.($application->state ?? ''), ', ') ?: '—' }}</dd>
                </div>
                <div class="flex justify-between gap-2 sm:block">
                    <dt class="text-small text-secondary">{{ __('admin.portal_applications.fields.postcode') }}</dt>
                    <dd class="text-body text-text font-medium">{{ $application->postcode ?: '—' }}</dd>
                </div>
            </dl>
        </x-app-card>

        <x-app-card class="p-5" :hover="false">
            <h3 class="text-h3 text-text mb-4 flex items-center gap-2">
                <i class="fa-solid fa-people-roof text-tertiary text-[14px]"></i>
                {{ __('admin.portal_applications.show.household_info') }}
            </h3>
            <dl class="space-y-3">
                <div class="flex justify-between gap-2">
                    <dt class="text-small text-secondary">{{ __('admin.portal_applications.fields.households') }}</dt>
                    <dd class="text-body text-text font-medium">{{ $application->household_count }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-small text-secondary">{{ __('admin.portal_applications.fields.occupation') }}</dt>
                    <dd class="text-body text-text font-medium">{{ $application->occupation ?: '—' }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-small text-secondary">{{ __('admin.portal_applications.fields.income_source') }}</dt>
                    <dd class="text-body text-text font-medium">{{ $application->income_source ? __('applications.income_source.'.$application->income_source) : '—' }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-small text-secondary">{{ __('admin.portal_applications.fields.monthly_income') }}</dt>
                    <dd class="text-body text-text font-medium">RM {{ number_format((float) $application->monthly_income, 2) }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-small text-secondary">{{ __('admin.portal_applications.fields.spouse_income') }}</dt>
                    <dd class="text-body text-text font-medium">RM {{ number_format((float) $application->spouse_income, 2) }}</dd>
                </div>
                <div class="flex justify-between gap-2 pt-3 border-t border-divider">
                    <dt class="text-body text-text font-semibold">{{ __('admin.portal_applications.fields.total_income') }}</dt>
                    <dd class="text-body text-text font-bold">RM {{ number_format((float) $application->total_household_income, 2) }}</dd>
                </div>
            </dl>
        </x-app-card>

        <x-app-card class="p-5" :hover="false">
            <h3 class="text-h3 text-text mb-4 flex items-center gap-2">
                <i class="fa-solid fa-people-group text-tertiary text-[14px]"></i>
                {{ __('admin.portal_applications.show.maij_composition') }}
            </h3>
            <dl class="space-y-3">
                <div class="flex justify-between gap-2">
                    <dt class="text-small text-secondary">{{ __('admin.portal_applications.fields.lokasi') }}</dt>
                    <dd class="text-body text-text font-medium">{{ __('hadkifayah.locations.'.($application->lokasi ?: 'bandar')) }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-small text-secondary">{{ __('admin.portal_applications.fields.status_rumah') }}</dt>
                    <dd class="text-body text-text font-medium">{{ __('hadkifayah.house_statuses.'.($application->status_rumah ?: 'percuma')) }}</dd>
                </div>
                @foreach($maijFields as $key => $label)
                    @php($value = data_get($application, $key))
                    @if((int) $value > 0)
                        <div class="flex justify-between gap-2">
                            <dt class="text-small text-secondary">{{ $label }}</dt>
                            <dd class="text-body text-text font-medium">{{ (int) $value }}</dd>
                        </div>
                    @endif
                @endforeach
            </dl>
        </x-app-card>
    </div>

    <div class="space-y-5">
        <x-app-card class="p-5" :hover="false">
            <h3 class="text-h3 text-text mb-4 flex items-center gap-2">
                <i class="fa-solid fa-calculator text-tertiary text-[14px]"></i>
                {{ __('admin.portal_applications.show.kifayah') }}
            </h3>
            <p class="text-metric text-text tabular-nums">RM {{ number_format((float) ($application->had_kifayah_result ?? 0), 2) }}</p>
            @if($application->ai_score)
                <p class="text-small text-secondary mt-1">{{ __('admin.portal_applications.fields.ai_score') }}: {{ $application->ai_score }}%</p>
            @endif
            @if((float) $application->kos_sebut_harga_perubatan > 0)
                <div class="mt-4 pt-4 border-t border-divider">
                    <p class="text-eyebrow text-tertiary mb-2">{{ __('admin.portal_applications.show.medical') }}</p>
                    <dl class="space-y-2">
                        <div class="flex justify-between gap-2">
                            <dt class="text-small text-secondary">{{ __('admin.portal_applications.fields.medical_cost') }}</dt>
                            <dd class="text-body text-text font-medium">RM {{ number_format((float) $application->kos_sebut_harga_perubatan, 2) }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-small text-secondary">{{ __('admin.portal_applications.fields.medical_value') }}</dt>
                            <dd class="text-body text-text font-medium">{{ $application->jumlah_nilai_perubatan !== null ? 'RM '.number_format((float) $application->jumlah_nilai_perubatan, 2) : '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-body text-text font-semibold">{{ __('admin.portal_applications.fields.medical_aid') }}</dt>
                            <dd class="text-body text-danger font-bold">RM {{ number_format((float) $application->bantuan_perubatan, 2) }}</dd>
                        </div>
                    </dl>
                </div>
            @endif
        </x-app-card>

        <x-app-card class="p-5" :hover="false">
            <h3 class="text-h3 text-text mb-4 flex items-center gap-2">
                <i class="fa-solid fa-paperclip text-tertiary text-[14px]"></i>
                {{ __('admin.portal_applications.show.documents') }}
            </h3>
            <div class="space-y-2">
                @if($application->ic_document)
                    <a href="{{ route('admin.portal-applications.document', [$application->id, 'ic']) }}" class="flex items-center justify-between gap-3 p-3 rounded-[8px] bg-muted hover:bg-divider transition-fast">
                        <span class="text-small text-text font-medium"><i class="fa-solid fa-id-card mr-2 text-primary"></i>IC</span>
                        <i class="fa-solid fa-download text-tertiary text-[12px]"></i>
                    </a>
                @endif
                @if($application->salary_document)
                    <a href="{{ route('admin.portal-applications.document', [$application->id, 'salary']) }}" class="flex items-center justify-between gap-3 p-3 rounded-[8px] bg-muted hover:bg-divider transition-fast">
                        <span class="text-small text-text font-medium"><i class="fa-solid fa-file-invoice-dollar mr-2 text-primary"></i>{{ __('admin.portal_applications.fields.income_source') }}</span>
                        <i class="fa-solid fa-download text-tertiary text-[12px]"></i>
                    </a>
                @endif
                @if(! $application->ic_document && ! $application->salary_document)
                    <p class="text-small text-secondary">{{ __('admin.portal_applications.show.no_documents') }}</p>
                @endif
            </div>
        </x-app-card>

        @if($canReview)
            <x-app-card class="p-5" :hover="false" accent="primary">
                <h3 class="text-h3 text-text mb-4">{{ __('admin.portal_applications.show.remarks') }}</h3>
                <form method="POST" action="{{ route('admin.portal-applications.approve', $application->id) }}" class="mb-4" onsubmit="return confirm(@js(__('admin.portal_applications.show.confirm_approve')))">
                    @csrf
                    <x-app-button type="submit" variant="primary" size="md" icon="fa-check" class="w-full">{{ __('admin.portal_applications.actions.approve') }}</x-app-button>
                </form>
                <form method="POST" action="{{ route('admin.portal-applications.reject', $application->id) }}" onsubmit="return confirm(@js(__('admin.portal_applications.show.confirm_reject')))">
                    @csrf
                    <textarea name="approval_remarks" rows="2" class="input-base w-full mb-3" placeholder="{{ __('admin.portal_applications.show.reject_remarks') }}"></textarea>
                    <x-app-button type="submit" variant="destructive" size="md" icon="fa-xmark" class="w-full">{{ __('admin.portal_applications.actions.reject') }}</x-app-button>
                </form>
            </x-app-card>
        @endif

        <x-app-card class="p-5" :hover="false">
            <h3 class="text-h3 text-text mb-4">{{ __('admin.portal_applications.show.timeline') }}</h3>
            <x-application-timeline :application="$application" />
        </x-app-card>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        window.realtimeReloadOn?.(['application']);
    });
</script>
@endpush
