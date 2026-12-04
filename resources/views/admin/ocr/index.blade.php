@extends('layouts.app')
@section('title', __('admin.ocr.title'))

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
    $statCards = [
        ['label' => __('admin.ocr.stats.total'), 'value' => $totals['all'], 'icon' => 'fa-folder-open', 'tone' => 'primary'],
        ['label' => __('admin.ocr.stats.pending'), 'value' => $totals['pending'], 'icon' => 'fa-clock', 'tone' => 'warning'],
        ['label' => __('admin.ocr.stats.completed'), 'value' => $totals['completed'], 'icon' => 'fa-circle-check', 'tone' => 'success'],
        ['label' => __('admin.ocr.stats.failed'), 'value' => $totals['failed'], 'icon' => 'fa-circle-xmark', 'tone' => 'danger'],
    ];
    $toneClasses = [
        'primary' => ['bg' => 'bg-primary-soft', 'text' => 'text-primary'],
        'warning' => ['bg' => 'bg-warning-soft', 'text' => 'text-warning'],
        'success' => ['bg' => 'bg-success-soft', 'text' => 'text-success'],
        'danger' => ['bg' => 'bg-danger-soft', 'text' => 'text-danger'],
    ];
    $maxSize = number_format(((int) config('ocr.max_upload_kb', 10240)) / 1024, 0);
@endphp

<x-page-header
    :title="__('admin.ocr.heading')"
    :subtitle="__('admin.ocr.subtitle')"
    :eyebrow="__('admin.ocr.eyebrow')"
    icon="file-scan"
>
    <x-slot:actions>
        <x-app-button variant="outline" size="sm" icon="fa-chart-column" :href="route('admin.ocr.analytics')">{{ __('admin.ocr.analytics.link') }}</x-app-button>
        <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-pill text-[12px] font-semibold {{ $enabled ? 'bg-success-soft text-success' : 'bg-warning-soft text-warning' }}">
            <i class="fa-solid {{ $enabled ? 'fa-circle-check' : 'fa-circle-xmark' }}"></i>
            {{ $enabled ? __('admin.ocr.upload.service_active') : __('admin.ocr.upload.service_inactive') }}
        </span>
    </x-slot:actions>
</x-page-header>

<div class="mb-5 flex flex-wrap items-center gap-2">
    <span class="inline-flex items-center gap-2 px-3 py-2 rounded-pill text-[11px] font-semibold {{ $status['service_healthy'] ? 'bg-success-soft text-success' : 'bg-danger-soft text-danger' }}">
        <i class="fa-solid {{ $status['service_healthy'] ? 'fa-circle-check' : 'fa-circle-xmark' }}"></i>
        {{ $status['service_healthy'] ? __('admin.ocr.status.service_online') : __('admin.ocr.status.service_offline') }}
        @if($status['engine']) &middot; {{ strtoupper($status['engine']) }} @endif
    </span>
    <span class="inline-flex items-center gap-2 px-3 py-2 rounded-pill text-[11px] font-semibold {{ $status['pending_jobs'] > 0 ? 'bg-warning-soft text-warning' : 'bg-muted text-tertiary' }}">
        <i class="fa-solid fa-list-check"></i>
        {{ $status['pending_jobs'] }} {{ __('admin.ocr.status.jobs_waiting') }}
    </span>
    @if($status['stalled'])
        <span class="inline-flex items-center gap-2 px-3 py-2 rounded-pill text-[11px] font-semibold bg-warning-soft text-warning">
            <i class="fa-solid fa-triangle-exclamation"></i>
            {{ __('admin.ocr.status.queue_warning') }}
        </span>
    @endif
</div>

<div class="grid grid-cols-2 sm:grid-cols-4 gap-3 md:gap-4 mb-6 stagger">
    @foreach($statCards as $card)
        @php $tone = $toneClasses[$card['tone']] ?? $toneClasses['primary']; @endphp
        <div class="surface p-4 flex items-center gap-3">
            <div class="w-10 h-10 rounded-[8px] {{ $tone['bg'] }} {{ $tone['text'] }} flex items-center justify-center shrink-0">
                <i class="fa-solid {{ $card['icon'] }} text-[14px]"></i>
            </div>
            <div class="min-w-0">
                <p class="text-eyebrow text-tertiary">{{ $card['label'] }}</p>
                <p class="text-metric-sm {{ $tone['text'] }} mt-0.5 tabular-nums">{{ number_format($card['value']) }}</p>
            </div>
        </div>
    @endforeach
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

<x-app-card id="upload" class="p-5 mb-5" :hover="false">
    <div class="flex items-start gap-3 mb-4">
        <div class="w-11 h-11 rounded-[8px] bg-primary-soft text-primary flex items-center justify-center shrink-0">
            <i class="fa-solid fa-cloud-arrow-up text-[16px]"></i>
        </div>
        <div class="min-w-0">
            <h2 class="text-h3 text-text">{{ __('admin.ocr.upload.title') }}</h2>
            <p class="text-small text-secondary mt-0.5">{{ __('admin.ocr.upload.description') }}</p>
        </div>
    </div>

    @if($enabled)
        <form method="POST" action="{{ route('admin.ocr.store') }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <div class="grid grid-cols-1 lg:grid-cols-[1fr_220px] gap-3">
                <div class="rounded-[10px] border border-dashed border-divider bg-muted/40 p-4">
                    <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" required
                        class="block w-full text-small text-text file:mr-3 file:rounded-[8px] file:border-0 file:bg-primary file:px-3 file:py-2 file:text-[12px] file:font-semibold file:text-white hover:file:bg-primary/90 @error('file') input-error @enderror">
                    <p class="text-[11px] text-tertiary mt-2">{{ __('admin.ocr.upload.accepted', ['size' => $maxSize]) }}</p>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-text mb-1.5">{{ __('admin.ocr.upload.engine') }}</label>
                    <select name="engine" class="input-base w-full text-[13px]">
                        <option value="paddle" @selected(old('engine', config('ocr.engine', 'paddle')) === 'paddle')>PaddleOCR</option>
                        <option value="tesseract" @selected(old('engine', config('ocr.engine', 'paddle')) === 'tesseract')>Tesseract</option>
                    </select>
                    <p class="text-[10px] text-tertiary mt-1.5">{{ __('admin.ocr.upload.engine_help') }}</p>
                </div>
            </div>
            @error('file') <p class="text-small text-danger">{{ $message }}</p> @enderror
            @error('engine') <p class="text-small text-danger">{{ $message }}</p> @enderror
            <div class="flex justify-end">
                <x-app-button type="submit" variant="primary" size="md" icon="fa-scan">{{ __('admin.ocr.upload.button') }}</x-app-button>
            </div>
        </form>
    @else
        <div class="p-3 rounded-[8px] bg-warning-soft border border-warning/20 text-small text-text flex items-start gap-2">
            <i class="fa-solid fa-triangle-exclamation text-warning mt-0.5"></i>
            <span>{{ __('admin.ocr.upload.disabled') }}</span>
        </div>
    @endif
</x-app-card>

<x-app-card class="p-5 mb-5" :hover="false">
    <form method="GET" class="flex flex-col lg:flex-row gap-3 items-stretch lg:items-center">
        <div class="relative flex-1 max-w-md">
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-tertiary text-[13px] pointer-events-none"></i>
            <input type="search" name="search" value="{{ $search }}" placeholder="{{ __('admin.ocr.search_placeholder') }}" class="input-base pl-10 py-2.5 text-[13px]">
        </div>
        <div class="flex items-center gap-2 flex-wrap overflow-x-auto pb-1 lg:pb-0">
            @foreach($filters as $value => $filter)
                @php
                    $isActive = ($status ?? '') === $value;
                    $href = $value === ''
                        ? route('admin.ocr.index', ['search' => $search])
                        : route('admin.ocr.index', ['status' => $value, 'search' => $search]);
                @endphp
                <a href="{{ $href }}" class="shrink-0 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-pill text-[13px] font-semibold transition-apple {{ $isActive ? 'bg-primary text-white shadow-sm' : 'bg-muted text-text hover:bg-divider' }}">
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
                    @php
                        $tone = $statusTone[$document->status] ?? 'secondary';
                        $size = $document->file_size >= 1048576
                            ? number_format($document->file_size / 1048576, 1).' MB'
                            : number_format($document->file_size / 1024, 0).' KB';
                    @endphp
                    <tr>
                        <td>
                            <div class="flex items-center gap-3 min-w-[220px]">
                                <div class="w-9 h-9 rounded-[8px] bg-muted text-secondary flex items-center justify-center shrink-0">
                                    <i class="fa-solid {{ str_contains($document->mime_type, 'pdf') ? 'fa-file-pdf' : 'fa-file-image' }} text-[13px]"></i>
                                </div>
                                <div class="min-w-0">
                                    <a href="{{ route('admin.ocr.show', $document) }}" class="font-medium text-text hover:text-primary truncate block max-w-[260px]">
                                        {{ $document->original_filename }}
                                    </a>
                                    <p class="text-[11px] text-secondary">{{ $size }}</p>
                                </div>
                            </div>
                        </td>
                        <td>
                            <x-status-badge :status="$tone">{{ __('admin.ocr.status.'.$document->status) }}</x-status-badge>
                            @if($document->engine)
                                <p class="text-[10px] text-tertiary mt-1">{{ strtoupper($document->engine) }}</p>
                            @endif
                        </td>
                        <td class="text-right tabular-nums">
                            {{ $document->confidence !== null ? number_format((float) $document->confidence * 100, 0).'%' : '—' }}
                        </td>
                        <td class="text-right tabular-nums">{{ $document->page_count ?? '—' }}</td>
                        <td class="text-secondary whitespace-nowrap">{{ $document->created_at->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }}</td>
                        <td class="text-right">
                            <a href="{{ route('admin.ocr.show', $document) }}" class="btn btn-ghost btn-icon btn-sm" title="{{ __('admin.ocr.actions.view') }}">
                                <i class="fa-solid fa-eye text-[12px]"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <x-empty-state icon="fa-file-circle-question" :title="__('admin.ocr.empty.title')" :description="__('admin.ocr.empty.description')">
                                <x-slot:action>
                                    <x-app-button variant="primary" size="md" icon="fa-cloud-arrow-up" href="#upload">{{ __('admin.ocr.upload.button') }}</x-app-button>
                                </x-slot:action>
                            </x-empty-state>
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

    @if($items->getCollection()->whereIn('status', ['pending', 'processing'])->isNotEmpty())
    setTimeout(() => window.location.reload(), 5000);
    @endif
</script>
@endpush
