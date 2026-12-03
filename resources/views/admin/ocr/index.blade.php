@extends('layouts.app', [
    'title' => __('admin.ocr.title'),
    'subtitle' => __('admin.ocr.subtitle'),
])

@section('content')
@php
    $filters = [
        '' => ['label' => __('admin.ocr.filter_all'), 'count' => $totals['all']],
        'pending' => ['label' => __('admin.ocr.stats.pending'), 'count' => $totals['pending']],
        'completed' => ['label' => __('admin.ocr.stats.completed'), 'count' => $totals['completed']],
        'failed' => ['label' => __('admin.ocr.stats.failed'), 'count' => $totals['failed']],
    ];
    $statusTone = [
        'pending' => 'warning',
        'processing' => 'primary',
        'completed' => 'success',
        'failed' => 'danger',
    ];
@endphp

<x-page-header
    :title="__('admin.ocr.heading')"
    :subtitle="__('admin.ocr.subtitle')"
    :eyebrow="__('admin.ocr.eyebrow')"
    icon="file-scan"
/>

<div class="grid grid-cols-2 sm:grid-cols-4 gap-3 md:gap-4 mb-6 stagger">
    <div class="surface p-4">
        <p class="text-eyebrow text-tertiary">{{ __('admin.ocr.stats.total') }}</p>
        <p class="text-metric-sm text-text mt-1.5 tabular-nums">{{ number_format($totals['all']) }}</p>
    </div>
    <div class="surface p-4">
        <p class="text-eyebrow text-warning">{{ __('admin.ocr.stats.pending') }}</p>
        <p class="text-metric-sm text-warning mt-1.5 tabular-nums">{{ number_format($totals['pending']) }}</p>
    </div>
    <div class="surface p-4">
        <p class="text-eyebrow text-success">{{ __('admin.ocr.stats.completed') }}</p>
        <p class="text-metric-sm text-success mt-1.5 tabular-nums">{{ number_format($totals['completed']) }}</p>
    </div>
    <div class="surface p-4">
        <p class="text-eyebrow text-danger">{{ __('admin.ocr.stats.failed') }}</p>
        <p class="text-metric-sm text-danger mt-1.5 tabular-nums">{{ number_format($totals['failed']) }}</p>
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

<x-app-card class="p-5 mb-5" :hover="false">
    <div class="flex items-start gap-3 mb-4">
        <div class="w-11 h-11 rounded-[8px] bg-primary-soft text-primary flex items-center justify-center shrink-0">
            <i class="fa-solid fa-cloud-arrow-up text-[16px]"></i>
        </div>
        <div>
            <h2 class="text-h3 text-text">{{ __('admin.ocr.upload.title') }}</h2>
            <p class="text-small text-secondary mt-0.5">{{ __('admin.ocr.upload.description') }}</p>
        </div>
    </div>

    @if($enabled)
        <form method="POST" action="{{ route('admin.ocr.store') }}" enctype="multipart/form-data" class="flex flex-col sm:flex-row gap-3 sm:items-center">
            @csrf
            <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" required
                class="input-base flex-1 @error('file') input-error @enderror">
            <x-app-button type="submit" variant="primary" size="md" icon="fa-scan">{{ __('admin.ocr.upload.button') }}</x-app-button>
        </form>
        @error('file') <p class="text-small text-danger mt-2">{{ $message }}</p> @enderror
    @else
        <div class="p-3 rounded-[8px] bg-warning-soft border border-warning/20 text-small text-text">
            <i class="fa-solid fa-triangle-exclamation text-warning mr-1.5"></i>
            {{ __('admin.ocr.upload.disabled') }}
        </div>
    @endif
</x-app-card>

<x-app-card class="p-5 mb-5" :hover="false">
    <form method="GET" class="flex flex-col lg:flex-row gap-3 items-stretch lg:items-center">
        <div class="relative flex-1 max-w-md">
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-tertiary text-[13px] pointer-events-none"></i>
            <input type="search" name="search" value="{{ $search }}" placeholder="{{ __('admin.ocr.search_placeholder') }}" class="input-base pl-10 py-2.5 text-[13px]">
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            @foreach($filters as $value => $filter)
                @php
                    $isActive = ($status ?? '') === $value;
                    $href = $value === ''
                        ? route('admin.ocr.index', ['search' => $search])
                        : route('admin.ocr.index', ['status' => $value, 'search' => $search]);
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
                    <th>{{ __('admin.ocr.columns.file') }}</th>
                    <th>{{ __('admin.ocr.columns.status') }}</th>
                    <th class="text-right">{{ __('admin.ocr.columns.confidence') }}</th>
                    <th class="text-right">{{ __('admin.ocr.columns.pages') }}</th>
                    <th>{{ __('admin.ocr.columns.uploaded') }}</th>
                    <th class="text-right">{{ __('admin.ocr.columns.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $document)
                    @php $tone = $statusTone[$document->status] ?? 'secondary'; @endphp
                    <tr>
                        <td>
                            <a href="{{ route('admin.ocr.show', $document) }}" class="font-medium text-text hover:text-primary">
                                {{ $document->original_filename }}
                            </a>
                            <p class="text-[11px] text-secondary">{{ $document->mime_type }}</p>
                        </td>
                        <td>
                            <x-status-badge :status="$tone">
                                {{ __('admin.ocr.status.'.$document->status) }}
                            </x-status-badge>
                        </td>
                        <td class="text-right tabular-nums">
                            {{ $document->confidence !== null ? number_format((float) $document->confidence, 2) : '—' }}
                        </td>
                        <td class="text-right tabular-nums">{{ $document->page_count ?? '—' }}</td>
                        <td class="text-secondary">{{ $document->created_at->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }}</td>
                        <td class="text-right">
                            <a href="{{ route('admin.ocr.show', $document) }}" class="btn btn-ghost btn-icon btn-sm" title="{{ __('admin.ocr.actions.view') }}">
                                <i class="fa-solid fa-eye text-[12px]"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <x-empty-state icon="fa-file-circle-question" :title="__('admin.ocr.title')" :description="__('admin.ocr.upload.description')" />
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
        window.realtimeReloadOn?.(['ocr']);
    });
</script>
@endpush
