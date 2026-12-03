@extends('layouts.app', [
    'title' => __('admin.portal_applications.title'),
    'subtitle' => __('admin.portal_applications.subtitle'),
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
    $filters = [
        '' => ['label' => __('admin.portal_applications.filter_all'), 'count' => $totals['all']],
        'draft' => ['label' => __('admin.portal_applications.stats.draft'), 'count' => $totals['draft']],
        'submitted' => ['label' => __('admin.portal_applications.stats.submitted'), 'count' => $totals['submitted']],
        'approved' => ['label' => __('admin.portal_applications.stats.approved'), 'count' => $totals['approved']],
        'rejected' => ['label' => __('admin.portal_applications.stats.rejected'), 'count' => $totals['rejected']],
    ];
@endphp

<x-page-header
    :title="__('admin.portal_applications.heading')"
    :subtitle="__('admin.portal_applications.subtitle')"
    :eyebrow="__('admin.portal_applications.eyebrow')"
    icon="file-lines"
/>

<div class="grid grid-cols-2 sm:grid-cols-5 gap-3 md:gap-4 mb-6 stagger">
    <div class="surface p-4">
        <p class="text-eyebrow text-tertiary">{{ __('admin.portal_applications.stats.total') }}</p>
        <p class="text-metric-sm text-text mt-1.5 tabular-nums">{{ number_format($totals['all']) }}</p>
    </div>
    <div class="surface p-4">
        <p class="text-eyebrow text-warning">{{ __('admin.portal_applications.stats.draft') }}</p>
        <p class="text-metric-sm text-warning mt-1.5 tabular-nums">{{ number_format($totals['draft']) }}</p>
    </div>
    <div class="surface p-4">
        <p class="text-eyebrow text-primary">{{ __('admin.portal_applications.stats.submitted') }}</p>
        <p class="text-metric-sm text-primary mt-1.5 tabular-nums">{{ number_format($totals['submitted']) }}</p>
    </div>
    <div class="surface p-4">
        <p class="text-eyebrow text-success">{{ __('admin.portal_applications.stats.approved') }}</p>
        <p class="text-metric-sm text-success mt-1.5 tabular-nums">{{ number_format($totals['approved']) }}</p>
    </div>
    <div class="surface p-4">
        <p class="text-eyebrow text-danger">{{ __('admin.portal_applications.stats.rejected') }}</p>
        <p class="text-metric-sm text-danger mt-1.5 tabular-nums">{{ number_format($totals['rejected']) }}</p>
    </div>
</div>

<x-app-card class="p-5 mb-5" :hover="false">
    <form method="GET" class="flex flex-col lg:flex-row gap-3 items-stretch lg:items-center">
        <div class="relative flex-1 max-w-md">
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-tertiary text-[13px] pointer-events-none"></i>
            <input type="search" name="search" value="{{ $search }}" placeholder="{{ __('admin.portal_applications.search_placeholder') }}" class="input-base pl-10 py-2.5 text-[13px]">
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            @foreach($filters as $value => $filter)
                @php
                    $isActive = ($status ?? '') === $value;
                    $href = $value === ''
                        ? route('admin.portal-applications.index', ['search' => $search])
                        : route('admin.portal-applications.index', ['status' => $value, 'search' => $search]);
                @endphp
                <a href="{{ $href }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-pill text-[13px] font-semibold transition-apple {{ $isActive ? 'bg-primary text-white shadow-sm' : 'bg-muted text-text hover:bg-divider' }}">
                    <span>{{ $filter['label'] }}</span>
                    <span class="opacity-70 tabular-nums">{{ $filter['count'] }}</span>
                </a>
            @endforeach
        </div>
        <x-app-button type="submit" variant="secondary" size="md" icon="fa-magnifying-glass">{{ __('common.actions.search') }}</x-app-button>
    </form>
</x-app-card>

<x-app-card padding="p-0" :hover="false">
    <div class="overflow-x-auto">
        <table class="app-table">
            <thead>
                <tr>
                    <th>{{ __('admin.portal_applications.columns.application_no') }}</th>
                    <th>{{ __('admin.portal_applications.columns.applicant') }}</th>
                    <th>{{ __('admin.portal_applications.columns.ic') }}</th>
                    <th class="text-right">{{ __('admin.portal_applications.columns.income') }}</th>
                    <th>{{ __('admin.portal_applications.columns.status') }}</th>
                    <th>{{ __('admin.portal_applications.columns.submitted_at') }}</th>
                    <th class="text-right">{{ __('admin.portal_applications.columns.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $application)
                    @php $meta = $statusMeta[$application->status] ?? ['label' => ucfirst($application->status), 'tone' => 'secondary']; @endphp
                    <tr>
                        <td>
                            <a href="{{ route('admin.portal-applications.show', $application->id) }}" class="font-medium text-primary hover:underline">
                                {{ $application->application_no }}
                            </a>
                        </td>
                        <td>
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full bg-primary-soft text-primary flex items-center justify-center text-[12px] font-semibold shrink-0">
                                    {{ strtoupper(mb_substr($application->full_name, 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <p class="font-medium text-text truncate">{{ $application->full_name }}</p>
                                    <p class="text-[11px] text-secondary truncate">{{ $application->email }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="text-secondary tabular-nums">{{ $application->ic_no }}</td>
                        <td class="text-right tabular-nums">RM {{ number_format((float) $application->total_household_income, 2) }}</td>
                        <td><x-status-badge :status="$meta['tone']">{{ $meta['label'] }}</x-status-badge></td>
                        <td class="text-secondary">
                            {{ $application->submitted_at?->locale(app()->getLocale())->translatedFormat('d M Y') ?? '—' }}
                        </td>
                        <td class="text-right">
                            <a href="{{ route('admin.portal-applications.show', $application->id) }}" class="btn btn-ghost btn-icon btn-sm" title="{{ __('admin.portal_applications.actions.view') }}">
                                <i class="fa-solid fa-eye text-[12px]"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <x-empty-state icon="fa-folder-open" :title="__('applications.history.empty_title')" :description="__('applications.history.empty_default')" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-pagination :paginator="$items" />
</x-app-card>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        window.realtimeReloadOn?.(['application']);
    });
</script>
@endpush
