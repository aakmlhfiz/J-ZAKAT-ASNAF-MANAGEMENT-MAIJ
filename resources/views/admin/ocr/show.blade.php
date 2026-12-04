@extends('layouts.app', [
    'title' => __('admin.ocr.show.title'),
])
@section('title', __('admin.ocr.show.title'))

@section('content')
@php
    $statusTone = [
        'pending' => 'warning',
        'processing' => 'primary',
        'completed' => 'success',
        'failed' => 'danger',
    ][$document->status] ?? 'secondary';
    $sections = $schema['sections'] ?? [];
    $sectionLabels = __('admin.ocr.show.sections');
    $icField = $document->fields->firstWhere('field_key', 'ic');
    $defaultIc = old('profil_ic', $icField?->effectiveValue());
    $fileSize = $document->file_size >= 1048576
        ? number_format($document->file_size / 1048576, 1).' MB'
        : number_format($document->file_size / 1024, 0).' KB';
    $sourceMeta = [
        'ocr' => ['label' => __('admin.ocr.show.source_ocr'), 'class' => 'bg-primary-soft text-primary'],
        'manual' => ['label' => __('admin.ocr.show.source_manual'), 'class' => 'bg-success-soft text-success'],
        'empty' => ['label' => __('admin.ocr.show.source_empty'), 'class' => 'bg-muted text-tertiary'],
    ];
@endphp

<style>
    .ocr-mask-sensitive [data-ocr-sensitive] input,
    .ocr-mask-sensitive [data-ocr-sensitive] textarea,
    .ocr-mask-sensitive [data-ocr-sensitive] select {
        color: transparent;
        text-shadow: 0 0 7px rgba(17, 24, 39, 0.55);
    }

    .ocr-mask-sensitive [data-ocr-sensitive] input:focus,
    .ocr-mask-sensitive [data-ocr-sensitive] textarea:focus,
    .ocr-mask-sensitive [data-ocr-sensitive] select:focus {
        color: inherit;
        text-shadow: none;
    }
</style>

<div class="mb-6 flex items-start justify-between gap-4 flex-wrap">
    <div class="flex items-start gap-3">
        <a href="{{ route('admin.ocr.index') }}" class="w-9 h-9 rounded-lg hover:bg-muted flex items-center justify-center text-tertiary hover:text-text transition-colors" aria-label="{{ __('admin.ocr.actions.back') }}">
            <i class="fa-solid fa-arrow-left text-[14px]"></i>
        </a>
        <div>
            <h1 class="text-title text-text">{{ $document->original_filename }}</h1>
            <p class="text-body text-secondary mt-1">
                {{ __('admin.ocr.show.status') }}: {{ __('admin.ocr.status.'.$document->status) }}
                @if($document->page_count) &middot; {{ $document->page_count }} {{ __('admin.ocr.show.pages') }} @endif
                @if($document->confidence !== null) &middot; {{ __('admin.ocr.show.confidence') }}: {{ number_format((float) $document->confidence * 100, 0) }}% @endif
                @if($document->engine) &middot; {{ strtoupper($document->engine) }} @endif
            </p>
            <p class="text-[11px] text-tertiary mt-1">
                {{ $document->mime_type }} &middot; {{ $fileSize }}
                @if($document->admin) &middot; {{ __('admin.ocr.show.uploaded_by') }} {{ $document->admin->name }} @endif
            </p>
        </div>
    </div>
    <div class="flex items-center gap-2 flex-wrap">
        <x-status-badge :status="$statusTone">{{ __('admin.ocr.status.'.$document->status) }}</x-status-badge>
        <x-app-button variant="outline" size="sm" icon="fa-up-right-from-square" :href="route('admin.ocr.file', $document)" target="_blank">{{ __('admin.ocr.show.open_file') }}</x-app-button>
        <x-app-button variant="ghost" size="sm" icon="fa-download" :href="route('admin.ocr.file', $document)">{{ __('admin.ocr.actions.download') }}</x-app-button>
        @if($document->status === 'failed' || $document->status === 'completed')
            <form method="POST" action="{{ route('admin.ocr.retry', $document) }}">
                @csrf
                <x-app-button type="submit" variant="secondary" size="sm" icon="fa-rotate">{{ __('admin.ocr.actions.retry') }}</x-app-button>
            </form>
        @endif
        <form method="POST" action="{{ route('admin.ocr.destroy', $document) }}" onsubmit="return confirm(@js(__('admin.ocr.actions.delete').'?'))">
            @csrf
            @method('DELETE')
            <x-app-button type="submit" variant="destructive" size="sm" icon="fa-trash">{{ __('admin.ocr.actions.delete') }}</x-app-button>
        </form>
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

@if($document->error_message)
    <div class="mb-5 p-4 rounded-[8px] bg-danger-soft border border-danger/20 text-small text-danger">
        <i class="fa-solid fa-triangle-exclamation mr-1.5"></i>
        {{ $document->error_message }}
    </div>
@endif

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
    <button type="button" id="ocr-toggle-sensitive" class="inline-flex items-center gap-2 px-3 py-2 rounded-pill text-[11px] font-semibold bg-muted text-tertiary hover:text-primary transition-colors">
        <i class="fa-solid fa-eye-slash"></i>
        <span>{{ __('admin.ocr.show.mask_sensitive') }}</span>
    </button>
</div>

<div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
    <div class="xl:col-span-5 xl:sticky xl:top-6">
        <x-app-card class="p-5" :hover="false">
            <div class="flex items-center justify-between gap-3 mb-4">
                <h3 class="text-h3 text-text flex items-center gap-2">
                    <i class="fa-solid fa-file-pdf text-tertiary text-[14px]"></i>
                    {{ __('admin.ocr.show.preview') }}
                </h3>
                <span class="text-[11px] text-tertiary">{{ strtoupper(pathinfo($document->original_filename, PATHINFO_EXTENSION)) }}</span>
            </div>
            @if(str_starts_with($document->mime_type, 'image/'))
                <img src="{{ route('admin.ocr.file', $document) }}" alt="{{ $document->original_filename }}" class="w-full rounded-[8px] border border-divider">
            @else
                <iframe id="ocr-preview-frame" src="{{ route('admin.ocr.file', $document) }}" data-base="{{ route('admin.ocr.file', $document) }}" class="w-full h-[70vh] rounded-[8px] border border-divider" title="{{ $document->original_filename }}"></iframe>
            @endif
            <p class="text-[11px] text-tertiary mt-3 leading-relaxed">
                {{ __('admin.ocr.show.preview_help') }}
            </p>
        </x-app-card>
    </div>

    <div class="xl:col-span-7 space-y-5">
        <x-app-card class="p-0 overflow-hidden" :hover="false">
            <div class="p-5 border-b border-divider">
                <div class="flex items-start justify-between gap-4 flex-wrap">
                    <div>
                        <h3 class="text-h3 text-text flex items-center gap-2">
                            <i class="fa-solid fa-list-check text-tertiary text-[14px]"></i>
                            {{ __('admin.ocr.show.all_fields') }}
                        </h3>
                        <p class="text-small text-secondary mt-1">{{ __('admin.ocr.show.all_fields_help') }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-[13px] font-semibold text-text">{{ $schema['filled'] }} / {{ $schema['total'] }}</p>
                        <p class="text-[11px] text-tertiary">{{ __('admin.ocr.show.fields_completed') }}</p>
                    </div>
                </div>

                <div class="mt-4">
                    <div class="h-2 rounded-pill bg-muted overflow-hidden">
                        <div class="h-full rounded-pill bg-primary transition-all" style="width: {{ $schema['percent'] }}%"></div>
                    </div>
                    <div class="flex items-center justify-between gap-3 mt-2">
                        <div class="flex items-center gap-3 flex-wrap text-[10px] text-tertiary">
                            <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-primary"></span>{{ $schema['filled'] }} {{ __('admin.ocr.show.completed') }}</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-warning"></span>{{ $schema['total'] - $schema['filled'] }} {{ __('admin.ocr.show.missing_fields') }}</span>
                        </div>
                        <span class="text-[11px] font-medium text-text">{{ $schema['percent'] }}%</span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 mt-4" data-ocr-filters>
                    <button type="button" data-ocr-filter="all" class="ocr-filter-btn px-3 py-1.5 rounded-pill border border-primary bg-primary text-white text-[11px] font-semibold transition-colors">{{ __('admin.ocr.show.filter_all') }}</button>
                    <button type="button" data-ocr-filter="empty" class="ocr-filter-btn px-3 py-1.5 rounded-pill border border-divider bg-surface text-secondary text-[11px] font-semibold hover:border-primary/40 transition-colors">{{ __('admin.ocr.show.filter_empty') }}</button>
                    <button type="button" data-ocr-filter="ocr" class="ocr-filter-btn px-3 py-1.5 rounded-pill border border-divider bg-surface text-secondary text-[11px] font-semibold hover:border-primary/40 transition-colors">{{ __('admin.ocr.show.filter_ocr') }}</button>
                    <button type="button" data-ocr-filter="manual" class="ocr-filter-btn px-3 py-1.5 rounded-pill border border-divider bg-surface text-secondary text-[11px] font-semibold hover:border-primary/40 transition-colors">{{ __('admin.ocr.show.filter_manual') }}</button>
                    <button type="button" data-ocr-filter="low" class="ocr-filter-btn px-3 py-1.5 rounded-pill border border-divider bg-surface text-secondary text-[11px] font-semibold hover:border-primary/40 transition-colors">{{ __('admin.ocr.show.filter_low') }}</button>
                </div>
            </div>

            @if($sections === [])
                <div class="p-5">
                    <p class="text-small text-secondary">{{ __('admin.ocr.show.no_fields') }}</p>
                </div>
            @else
                <form method="POST" action="{{ route('admin.ocr.fields.update', $document) }}" data-ocr-review-form>
                    @csrf
                    @method('PUT')
                    <div class="divide-y divide-divider">
                        @foreach($sections as $sectionKey => $section)
                            @continue(($section['fields'] ?? []) === [])
                            <details class="group" data-ocr-section @if($loop->first) open @endif>
                                <summary class="cursor-pointer list-none select-none px-5 py-4 hover:bg-muted/40 transition-colors">
                                    <div class="flex items-center justify-between gap-3">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <span class="w-8 h-8 rounded-lg bg-muted flex items-center justify-center text-tertiary shrink-0">
                                                <i class="fa-solid {{ $section['icon'] ?? 'fa-layer-group' }} text-[12px]"></i>
                                            </span>
                                            <div class="min-w-0">
                                                <p class="text-small font-semibold text-text truncate">{{ $sectionLabels[$sectionKey] ?? ucfirst(str_replace('_', ' ', $sectionKey)) }}</p>
                                                <p class="text-[10px] text-tertiary">
                                                    {{ $section['filled'] }} / {{ $section['total'] }} {{ __('admin.ocr.show.filled_label') }}
                                                </p>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0">
                                            @if(!empty($section['page']) && str_starts_with($document->mime_type, 'application/pdf'))
                                                <button type="button" data-ocr-preview-page="{{ $section['page'] }}" class="inline-flex items-center gap-1 px-2 py-1 rounded-pill border border-divider text-[9px] font-semibold text-tertiary hover:text-primary hover:border-primary/40 transition-colors" title="{{ __('admin.ocr.show.preview_page', ['page' => $section['page']]) }}">
                                                    <i class="fa-solid fa-file-pdf text-[9px]"></i>
                                                    {{ __('admin.ocr.show.page_short') }} {{ $section['page'] }}
                                                </button>
                                            @endif
                                            @if($section['missing'] === 0)
                                                <span class="text-[10px] font-semibold text-success">{{ __('admin.ocr.show.complete') }}</span>
                                            @else
                                                <span class="text-[10px] text-tertiary">{{ $section['missing'] }} {{ __('admin.ocr.show.missing_fields') }}</span>
                                            @endif
                                            <i class="fa-solid fa-chevron-down text-tertiary text-[10px] group-open:rotate-180 transition-transform"></i>
                                        </div>
                                    </div>
                                </summary>

                                <div class="px-5 pb-5 pt-1">
                                    @if(($section['layout'] ?? null) === 'table')
                                        <div class="flex items-center justify-between gap-3 mb-3 flex-wrap">
                                            <p class="text-[11px] text-tertiary">{{ __('admin.ocr.show.table_help') }}</p>
                                            <button type="button" data-ocr-add-row class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-divider bg-surface text-[11px] font-semibold text-secondary hover:border-primary/40 transition-colors disabled:opacity-40 disabled:cursor-not-allowed">
                                                <i class="fa-solid fa-plus text-[10px]"></i>
                                                {{ __('admin.ocr.show.add_row') }}
                                            </button>
                                        </div>
                                        <div class="overflow-x-auto rounded-lg border border-divider">
                                            <table class="app-table is-compact min-w-[1180px]">
                                                <thead>
                                                    <tr>
                                                        <th class="w-10">#</th>
                                                        @foreach($section['table_columns'] ?? [] as $column)
                                                            <th>{{ $column['label'] }}</th>
                                                        @endforeach
                                                        <th class="w-12 text-right"></th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach(range(1, (int) ($section['rows'] ?? 1)) as $row)
                                                        @php
                                                            $rowFields = collect($section['fields'])->filter(fn (array $field): bool => (int) ($field['row'] ?? 0) === (int) $row);
                                                            $rowFilled = $rowFields->filter(fn (array $field): bool => trim((string) $field['value']) !== '')->count();
                                                            $rowSources = $rowFields->pluck('source')->filter(fn (string $source): bool => $source !== 'empty');
                                                            $rowSource = $rowSources->contains('manual') ? 'manual' : ($rowSources->contains('ocr') ? 'ocr' : 'empty');
                                                            $rowConfidence = $rowFields->whereNotNull('confidence')->min('confidence');
                                                            $rowConfidence = $rowConfidence !== null ? (float) $rowConfidence * 100 : '';
                                                        @endphp
                                                        @php $extraHidden = $row > 5 && $rowFilled === 0; @endphp
                                                        <tr data-ocr-row data-ocr-row-index="{{ $row }}" data-extra-hidden="{{ $extraHidden ? '1' : '0' }}" data-source="{{ $rowSource }}" data-filled="{{ $rowFilled > 0 ? '1' : '0' }}" data-confidence="{{ $rowConfidence }}" class="{{ $extraHidden ? 'hidden' : '' }}">
                                                            <td class="text-[11px] text-tertiary">{{ $row }}</td>
                                                            @foreach($section['table_columns'] ?? [] as $column)
                                                                @php
                                                                    $field = $rowFields->firstWhere('key', 'tanggungan_'.$row.'_'.$column['key']);
                                                                    if (! $field) { continue; }
                                                                    $name = "fields[$sectionKey][{$field['key']}]";
                                                                    $value = old("fields.$sectionKey.{$field['key']}", $field['value']);
                                                                    $meta = $sourceMeta[$field['source']] ?? $sourceMeta['empty'];
                                                                    $validate = $column['key'] === 'ic' ? 'ic' : ($field['type'] === 'number' ? 'number' : null);
                                                                @endphp
                                                                <td class="align-top" data-ocr-cell data-source="{{ $field['source'] }}" data-filled="{{ trim((string) $field['value']) !== '' ? '1' : '0' }}" data-confidence="{{ $field['confidence'] !== null ? (float) $field['confidence'] * 100 : '' }}" @if($column['key'] === 'ic') data-ocr-sensitive @endif>
                                                                    @if($field['type'] === 'select')
                                                                        <select name="{{ $name }}" data-ocr-input class="input-base w-full text-[12px]">
                                                                            <option value="">{{ __('admin.ocr.show.not_specified') }}</option>
                                                                            @foreach($field['options'] ?? [] as $option)
                                                                                <option value="{{ $option }}" @selected((string) $value === (string) $option)>{{ $option }}</option>
                                                                            @endforeach
                                                                        </select>
                                                                    @else
                                                                        <input type="{{ $field['type'] === 'number' ? 'number' : 'text' }}" step="any" name="{{ $name }}" value="{{ $value }}" @if($validate) data-validate="{{ $validate }}" @endif @if($validate === 'ic') inputmode="numeric" @endif data-ocr-input class="input-base w-full text-[12px]">
                                                                    @endif
                                                                    <p class="text-[9px] text-danger mt-1 hidden" data-ocr-error></p>
                                                                    <div class="mt-1 flex items-center gap-1.5">
                                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-pill text-[9px] font-semibold {{ $meta['class'] }}">{{ $meta['label'] }}</span>
                                                                        @if($field['confidence'] !== null)
                                                                            <span class="text-[9px] text-tertiary">{{ number_format((float) $field['confidence'] * 100, 0) }}%</span>
                                                                        @endif
                                                                    </div>
                                                                </td>
                                                            @endforeach
                                                            <td class="text-right">
                                                                @if($row > 5)
                                                                    <button type="button" data-ocr-remove-row class="w-8 h-8 rounded-lg hover:bg-danger-soft text-tertiary hover:text-danger flex items-center justify-center transition-colors" aria-label="{{ __('admin.ocr.show.remove_row') }}" title="{{ __('admin.ocr.show.remove_row') }}">
                                                                        <i class="fa-solid fa-trash text-[11px]"></i>
                                                                    </button>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @else
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-4">
                                            @foreach($section['fields'] as $field)
                                                @php
                                                    $name = "fields[$sectionKey][{$field['key']}]";
                                                    $value = old("fields.$sectionKey.{$field['key']}", $field['value']);
                                                    $meta = $sourceMeta[$field['source']] ?? $sourceMeta['empty'];
                                                    $fullWidth = (bool) ($field['full'] ?? false) || $field['type'] === 'textarea';
                                                    $key = (string) $field['key'];
                                                    $validate = match (true) {
                                                        $key === 'ic' || str_ends_with($key, '_ic') || str_contains($key, 'no_kp') => 'ic',
                                                        in_array($key, ['telefon_bimbit', 'telefon_rumah'], true) => 'phone',
                                                        $key === 'poskod' => 'postcode',
                                                        $field['type'] === 'number' => 'number',
                                                        $field['type'] === 'date' => 'date',
                                                        default => null,
                                                    };
                                                    $filled = trim((string) $field['value']) !== '';
                                                    $confidence = $field['confidence'] !== null ? (float) $field['confidence'] * 100 : '';
                                                    $sensitive = in_array($key, ['ic', 'telefon_bimbit', 'telefon_rumah', 'no_akaun_bimb', 'no_kp_tanggungan', 'no_kp_pemberi_hutang', 'pemohon_no_kp', 'pasangan_no_kp'], true)
                                                        || str_ends_with($key, '_ic')
                                                        || str_contains($key, 'no_kp');
                                                    $selectedValues = [];
                                                    if ($field['type'] === 'checkboxes') {
                                                        if (is_array($value)) {
                                                            $selectedValues = array_filter($value);
                                                        } elseif (is_string($value) && $value !== '') {
                                                            $decoded = json_decode($value, true);
                                                            $selectedValues = is_array($decoded) ? $decoded : array_filter(array_map('trim', explode(',', $value)));
                                                        }
                                                    }
                                                @endphp
                                                <div class="{{ $fullWidth ? 'sm:col-span-2' : '' }}" data-ocr-field data-source="{{ $field['source'] }}" data-filled="{{ $filled ? '1' : '0' }}" data-confidence="{{ $confidence }}" @if($sensitive) data-ocr-sensitive @endif>
                                                    <div class="flex items-center justify-between gap-2 mb-1.5">
                                                        <label class="text-[11px] font-semibold text-text">{{ $field['label'] }}</label>
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-pill text-[9px] font-semibold {{ $meta['class'] }}">{{ $meta['label'] }}</span>
                                                    </div>

                                                    @if($field['type'] === 'textarea')
                                                        <textarea name="{{ $name }}" rows="2" data-ocr-input class="input-base w-full text-[13px]">{{ $value }}</textarea>
                                                    @elseif($field['type'] === 'number')
                                                        <input type="number" step="any" name="{{ $name }}" value="{{ $value }}" data-ocr-input data-validate="number" class="input-base w-full text-[13px]">
                                                    @elseif($field['type'] === 'date')
                                                        <input type="date" name="{{ $name }}" value="{{ $value }}" data-ocr-input data-validate="date" class="input-base w-full text-[13px]">
                                                    @elseif($field['type'] === 'select')
                                                        <select name="{{ $name }}" data-ocr-input class="input-base w-full text-[13px]">
                                                            <option value="">{{ __('admin.ocr.show.not_specified') }}</option>
                                                            @foreach($field['options'] ?? [] as $option)
                                                                <option value="{{ $option }}" @selected((string) $value === (string) $option)>{{ $option }}</option>
                                                            @endforeach
                                                        </select>
                                                    @elseif($field['type'] === 'radio')
                                                        <div class="flex flex-wrap gap-2">
                                                            <label class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-divider bg-surface text-[12px] cursor-pointer hover:border-primary/40">
                                                                <input type="radio" name="{{ $name }}" value="" @checked((string) $value === '') class="accent-primary">
                                                                <span>{{ __('admin.ocr.show.not_specified') }}</span>
                                                            </label>
                                                            @foreach($field['options'] ?? [] as $option)
                                                                <label class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-divider bg-surface text-[12px] cursor-pointer hover:border-primary/40">
                                                                    <input type="radio" name="{{ $name }}" value="{{ $option }}" @checked((string) $value === (string) $option) class="accent-primary">
                                                                    <span>{{ $option }}</span>
                                                                </label>
                                                            @endforeach
                                                        </div>
                                                    @elseif($field['type'] === 'checkboxes')
                                                        <input type="hidden" name="{{ $name }}[]" value="">
                                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                            @foreach($field['options'] ?? [] as $option)
                                                                <label class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-divider bg-surface text-[12px] cursor-pointer hover:border-primary/40">
                                                                    <input type="checkbox" name="{{ $name }}[]" value="{{ $option }}" @checked(in_array($option, $selectedValues, true)) class="accent-primary">
                                                                    <span>{{ $option }}</span>
                                                                </label>
                                                            @endforeach
                                                        </div>
                                                    @else
                                                        <input type="text" name="{{ $name }}" value="{{ $value }}" @if($validate) data-validate="{{ $validate }}" @endif @if(in_array($validate, ['ic', 'phone', 'postcode'], true)) inputmode="numeric" @endif data-ocr-input class="input-base w-full text-[13px]">
                                                    @endif

                                                    <p class="text-[10px] text-danger mt-1 hidden" data-ocr-error></p>

                                                    @if($field['confidence'] !== null && $field['source'] === 'ocr')
                                                        <p class="text-[10px] text-tertiary mt-1">{{ __('admin.ocr.show.confidence_short') }}: {{ number_format((float) $field['confidence'] * 100, 0) }}%</p>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </details>
                        @endforeach
                    </div>

                    <div class="sticky bottom-0 z-10 px-5 py-4 border-t border-divider bg-surface/95 backdrop-blur">
                        <div class="flex items-center justify-between gap-3 flex-wrap">
                            <div class="max-w-md">
                                <p class="text-[11px] text-tertiary">{{ __('admin.ocr.show.save_help') }}</p>
                                <p id="ocr-save-status" class="text-[10px] text-tertiary mt-0.5">{{ __('admin.ocr.show.autosave_active') }}</p>
                            </div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <button type="button" id="ocr-next-empty" class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-divider bg-surface text-[11px] font-semibold text-secondary hover:border-primary/40 transition-colors">
                                    <i class="fa-solid fa-arrow-down text-[10px]"></i>
                                    {{ __('admin.ocr.show.next_empty') }}
                                </button>
                                <x-app-button type="reset" variant="ghost" size="sm" icon="fa-arrow-rotate-left">{{ __('admin.ocr.show.reset') }}</x-app-button>
                                <x-app-button type="submit" variant="primary" size="md" icon="fa-floppy-disk">{{ __('admin.ocr.actions.save_fields') }}</x-app-button>
                            </div>
                        </div>
                    </div>
                </form>
            @endif
        </x-app-card>

        <x-app-card class="p-5" :hover="false">
            <h3 class="text-h3 text-text mb-4 flex items-center gap-2">
                <i class="fa-solid fa-user-check text-tertiary text-[14px]"></i>
                {{ __('admin.ocr.show.apply') }}
            </h3>
            <p class="text-small text-secondary mb-3">{{ __('admin.ocr.show.apply_help') }}</p>
            <form method="POST" action="{{ route('admin.ocr.apply', $document) }}" class="flex flex-col sm:flex-row gap-3 sm:items-end">
                @csrf
                <div class="flex-1">
                    <label class="block text-small font-medium text-text mb-1.5">{{ __('admin.ocr.show.profil_ic') }}</label>
                    <input type="text" name="profil_ic" value="{{ $defaultIc }}" maxlength="20" required class="input-base w-full">
                </div>
                <x-app-button type="submit" variant="primary" size="md" icon="fa-file-import">{{ __('admin.ocr.actions.apply') }}</x-app-button>
            </form>
            @if($document->applied_to_type)
                <p class="text-small text-success mt-3">
                    <i class="fa-solid fa-circle-check mr-1"></i>
                    {{ __('admin.ocr.show.applied_to') }} #{{ $document->applied_to_id }}
                    @if($document->applied_at)
                        &middot; {{ $document->applied_at->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }}
                    @endif
                </p>
            @endif
        </x-app-card>
    </div>
</div>

<x-app-card class="p-5 mt-5" :hover="false">
    <details>
        <summary class="cursor-pointer text-h3 text-text">{{ __('admin.ocr.show.raw_text') }}</summary>
        <pre class="mt-4 text-[12px] leading-relaxed whitespace-pre-wrap break-words text-secondary">{{ data_get($document->raw_result, 'text', '-') }}</pre>
    </details>
</x-app-card>

@if(!empty(data_get($document->raw_result, 'tables', [])))
    <x-app-card class="p-5 mt-5" :hover="false">
        <details open>
            <summary class="cursor-pointer text-h3 text-text">{{ __('admin.ocr.show.tables') }}</summary>
            <div class="mt-4 space-y-5">
                @foreach(data_get($document->raw_result, 'tables', []) as $table)
                    <div class="overflow-x-auto">
                        <p class="text-small text-secondary mb-2">
                            {{ __('admin.ocr.show.page') }} {{ $table['page'] ?? '-' }}
                        </p>
                        <table class="app-table is-compact">
                            <tbody>
                                @foreach(($table['rows'] ?? []) as $row)
                                    <tr>
                                        @foreach($row as $cell)
                                            <td class="text-[12px]">{{ $cell }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endforeach
            </div>
        </details>
    </x-app-card>
@endif

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-ocr-review-form]');

    if (!form) {
        return;
    }

    const statusEl = document.getElementById('ocr-save-status');
    const filterButtons = [...document.querySelectorAll('[data-ocr-filter]')];
    const nextButton = document.getElementById('ocr-next-empty');
    const saveUrl = form.action;
    const csrf = form.querySelector('input[name="_token"]')?.value || '';
    const messages = {
        active: @js(__('admin.ocr.show.autosave_active')),
        saving: @js(__('admin.ocr.show.saving')),
        saved: @js(__('admin.ocr.show.saved')),
        saveFailed: @js(__('admin.ocr.show.save_failed')),
        unsaved: @js(__('admin.ocr.show.unsaved')),
        invalid: @js(__('admin.ocr.show.invalid_fields')),
        allComplete: @js(__('admin.ocr.show.all_complete')),
        removeRowConfirm: @js(__('admin.ocr.show.remove_row_confirm')),
        maskSensitive: @js(__('admin.ocr.show.mask_sensitive')),
        showSensitive: @js(__('admin.ocr.show.show_sensitive')),
        ic: @js(__('admin.ocr.show.validation_ic')),
        phone: @js(__('admin.ocr.show.validation_phone')),
        postcode: @js(__('admin.ocr.show.validation_postcode')),
        number: @js(__('admin.ocr.show.validation_number')),
        date: @js(__('admin.ocr.show.validation_date')),
    };
    const tones = {
        tertiary: 'text-tertiary',
        primary: 'text-primary',
        success: 'text-success',
        warning: 'text-warning',
        danger: 'text-danger',
    };
    const emptyLike = (value) => ['', '-', 'tiada', 'tidak ada', 'none'].includes(value.trim().toLowerCase());
    const validators = {
        ic: (value) => emptyLike(value) || value.replace(/\D/g, '').length === 12,
        phone: (value) => emptyLike(value) || /^(?:\+?6?0)\d{8,10}$/.test(value.replace(/[\s-]/g, '')),
        postcode: (value) => emptyLike(value) || /^\d{5}$/.test(value.trim()),
        number: (value) => emptyLike(value) || (! Number.isNaN(Number(value)) && Number(value) >= 0),
        date: (value) => emptyLike(value) || ! Number.isNaN(Date.parse(value)),
    };
    let dirty = false;
    let saving = false;
    let autosaveTimer = null;
    let activeFilter = 'all';

    const setStatus = (text, tone = 'tertiary') => {
        if (!statusEl) {
            return;
        }

        statusEl.textContent = text;
        statusEl.className = 'text-[10px] mt-0.5 ' + (tones[tone] || tones.tertiary);
    };

    const validateInput = (input) => {
        const rule = input.dataset.validate;

        if (!rule || !validators[rule]) {
            return true;
        }

        const holder = input.closest('[data-ocr-field], [data-ocr-cell]');
        const error = holder?.querySelector('[data-ocr-error]');
        const valid = validators[rule](input.value);

        input.classList.toggle('border-danger', !valid);

        if (error) {
            error.textContent = valid ? '' : (messages[rule] || '');
            error.classList.toggle('hidden', valid);
        }

        return valid;
    };

    const validateForm = (scrollToError = false) => {
        let valid = true;
        let firstInvalid = null;

        form.querySelectorAll('[data-validate]').forEach((input) => {
            if (!validateInput(input)) {
                valid = false;
                firstInvalid = firstInvalid || input;
            }
        });

        if (!valid && firstInvalid && scrollToError) {
            const section = firstInvalid.closest('details');

            if (section) {
                section.open = true;
            }

            firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
            firstInvalid.focus({ preventScroll: true });
        }

        return valid;
    };

    const markDirty = () => {
        dirty = true;
        setStatus(messages.unsaved, 'warning');
        clearTimeout(autosaveTimer);
        autosaveTimer = setTimeout(save, 2500);
    };

    const save = async () => {
        if (!dirty || saving) {
            return;
        }

        if (!validateForm(false)) {
            setStatus(messages.invalid, 'warning');
            return;
        }

        saving = true;
        setStatus(messages.saving, 'primary');

        try {
            const response = await fetch(saveUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: new FormData(form),
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error('save failed');
            }

            const data = await response.json();
            dirty = false;

            const savedAt = data.saved_at ? new Date(data.saved_at) : new Date();
            const time = savedAt.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            setStatus(`${messages.saved} ${time}`, 'success');
        } catch (error) {
            setStatus(messages.saveFailed, 'danger');
        } finally {
            saving = false;
        }
    };

    const applyFilter = (filter) => {
        activeFilter = filter;

        filterButtons.forEach((button) => {
            const active = button.dataset.ocrFilter === filter;
            button.classList.toggle('bg-primary', active);
            button.classList.toggle('text-white', active);
            button.classList.toggle('border-primary', active);
            button.classList.toggle('bg-surface', !active);
            button.classList.toggle('text-secondary', !active);
            button.classList.toggle('border-divider', !active);
        });

        document.querySelectorAll('[data-ocr-field]').forEach((field) => {
            const confidence = parseFloat(field.dataset.confidence || '100');
            const show = filter === 'all'
                || (filter === 'empty' && field.dataset.filled === '0')
                || (filter === 'ocr' && field.dataset.source === 'ocr')
                || (filter === 'manual' && field.dataset.source === 'manual')
                || (filter === 'low' && field.dataset.source === 'ocr' && confidence < 80);
            field.classList.toggle('hidden', !show);
        });

        document.querySelectorAll('[data-ocr-row]').forEach((row) => {
            const confidence = parseFloat(row.dataset.confidence || '100');
            const show = row.dataset.extraHidden !== '1' && (
                filter === 'all'
                || (filter === 'empty' && row.dataset.filled === '0')
                || (filter === 'ocr' && row.dataset.source === 'ocr')
                || (filter === 'manual' && row.dataset.source === 'manual')
                || (filter === 'low' && row.dataset.source === 'ocr' && confidence < 80)
            );
            row.classList.toggle('hidden', !show);
        });

        document.querySelectorAll('[data-ocr-section]').forEach((section) => {
            const visible = section.querySelectorAll('[data-ocr-field]:not(.hidden), [data-ocr-row]:not(.hidden)').length;
            section.classList.toggle('hidden', visible === 0 && filter !== 'all');
        });
    };

    form.addEventListener('input', (event) => {
        const target = event.target;

        if (!(target instanceof HTMLElement)) {
            return;
        }

        if (target.matches('[data-validate]')) {
            validateInput(target);
        }

        const holder = target.closest('[data-ocr-field], [data-ocr-cell]');

        if (holder) {
            const value = target.type === 'checkbox' || target.type === 'radio'
                ? (target.checked ? target.value : '')
                : target.value;
            holder.dataset.filled = value.trim() !== '' ? '1' : '0';
        }

        const row = target.closest('[data-ocr-row]');

        if (row) {
            row.dataset.filled = '1';
        }

        markDirty();
    });

    form.addEventListener('change', markDirty);
    form.addEventListener('focusout', (event) => {
        if (event.target.matches?.('[data-validate]')) {
            validateInput(event.target);
        }
    });
    form.addEventListener('reset', () => {
        dirty = false;
        setStatus(messages.active, 'tertiary');
    });
    form.addEventListener('submit', (event) => {
        if (!validateForm(true)) {
            event.preventDefault();
            setStatus(messages.invalid, 'warning');
            return;
        }

        dirty = false;
    });

    filterButtons.forEach((button) => {
        button.addEventListener('click', () => applyFilter(button.dataset.ocrFilter || 'all'));
    });

    nextButton?.addEventListener('click', () => {
        applyFilter('all');

        const candidate = [...form.querySelectorAll('[data-ocr-field][data-filled="0"], [data-ocr-cell][data-filled="0"]')]
            .find((element) => !element.classList.contains('hidden'));

        if (!candidate) {
            setStatus(messages.allComplete, 'success');
            return;
        }

        const section = candidate.closest('details');

        if (section) {
            section.open = true;
        }

        candidate.scrollIntoView({ behavior: 'smooth', block: 'center' });
        candidate.querySelector('input, select, textarea')?.focus({ preventScroll: true });
    });

    const addRowButton = document.querySelector('[data-ocr-add-row]');
    const updateAddRowButton = () => {
        if (!addRowButton) {
            return;
        }

        addRowButton.disabled = !document.querySelector('[data-ocr-row][data-extra-hidden="1"]');
    };

    addRowButton?.addEventListener('click', () => {
        const row = document.querySelector('[data-ocr-row][data-extra-hidden="1"]');

        if (!row) {
            return;
        }

        row.dataset.extraHidden = '0';
        row.classList.remove('hidden');
        applyFilter(activeFilter);
        updateAddRowButton();
        row.scrollIntoView({ behavior: 'smooth', block: 'center' });
        row.querySelector('input, select, textarea')?.focus({ preventScroll: true });
    });

    document.querySelectorAll('[data-ocr-remove-row]').forEach((button) => {
        button.addEventListener('click', () => {
            const row = button.closest('[data-ocr-row]');

            if (!row) {
                return;
            }

            const hasValue = [...row.querySelectorAll('input, select, textarea')].some((input) => {
                if (input.type === 'checkbox' || input.type === 'radio') {
                    return input.checked;
                }

                return input.value.trim() !== '';
            });

            if (hasValue && !window.confirm(messages.removeRowConfirm)) {
                return;
            }

            row.querySelectorAll('input, select, textarea').forEach((input) => {
                if (input.type === 'checkbox' || input.type === 'radio') {
                    input.checked = false;
                } else {
                    input.value = '';
                }
            });
            row.dataset.extraHidden = '1';
            row.dataset.filled = '0';
            row.classList.add('hidden');
            updateAddRowButton();
            markDirty();
        });
    });

    updateAddRowButton();

    const sensitiveButton = document.getElementById('ocr-toggle-sensitive');
    let sensitiveMasked = false;

    sensitiveButton?.addEventListener('click', () => {
        sensitiveMasked = ! sensitiveMasked;
        form.classList.toggle('ocr-mask-sensitive', sensitiveMasked);

        const icon = sensitiveButton.querySelector('i');
        const label = sensitiveButton.querySelector('span');

        if (icon) {
            icon.classList.toggle('fa-eye-slash', ! sensitiveMasked);
            icon.classList.toggle('fa-eye', sensitiveMasked);
        }

        if (label) {
            label.textContent = sensitiveMasked ? messages.showSensitive : messages.maskSensitive;
        }
    });

    document.querySelectorAll('[data-ocr-preview-page]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();

            const frame = document.getElementById('ocr-preview-frame');
            const page = button.dataset.ocrPreviewPage;

            if (!frame || !page) {
                return;
            }

            frame.src = `${frame.dataset.base}#page=${page}&zoom=page-width`;
            frame.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });

    window.addEventListener('beforeunload', (event) => {
        if (!dirty) {
            return;
        }

        event.preventDefault();
        event.returnValue = '';
    });

    setInterval(() => {
        if (dirty) {
            save();
        }
    }, 20000);

    setStatus(messages.active, 'tertiary');
});
</script>
@endpush
@endsection

@if(in_array($document->status, ['pending', 'processing'], true))
    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            window.realtimeReloadOn?.(['ocr']);
        });
        setTimeout(() => window.location.reload(), 5000);
    </script>
    @endpush
@endif
