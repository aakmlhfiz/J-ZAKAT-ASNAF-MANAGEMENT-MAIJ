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
                <iframe src="{{ route('admin.ocr.file', $document) }}" class="w-full h-[70vh] rounded-[8px] border border-divider" title="{{ $document->original_filename }}"></iframe>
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
            </div>

            @if($sections === [])
                <div class="p-5">
                    <p class="text-small text-secondary">{{ __('admin.ocr.show.no_fields') }}</p>
                </div>
            @else
                <form method="POST" action="{{ route('admin.ocr.fields.update', $document) }}">
                    @csrf
                    @method('PUT')
                    <div class="divide-y divide-divider">
                        @foreach($sections as $sectionKey => $section)
                            @continue(($section['fields'] ?? []) === [])
                            <details class="group" @if($loop->first) open @endif>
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
                                        <div class="flex items-center justify-between gap-3 mb-3">
                                            <p class="text-[11px] text-tertiary">{{ __('admin.ocr.show.table_help') }}</p>
                                        </div>
                                        <div class="overflow-x-auto rounded-lg border border-divider">
                                            <table class="app-table is-compact min-w-[1120px]">
                                                <thead>
                                                    <tr>
                                                        <th class="w-10">#</th>
                                                        @foreach($section['table_columns'] ?? [] as $column)
                                                            <th>{{ $column['label'] }}</th>
                                                        @endforeach
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach(range(1, (int) ($section['rows'] ?? 1)) as $row)
                                                        <tr>
                                                            <td class="text-[11px] text-tertiary">{{ $row }}</td>
                                                            @foreach($section['table_columns'] ?? [] as $column)
                                                                @php
                                                                    $field = collect($section['fields'])->firstWhere('key', 'tanggungan_'.$row.'_'.$column['key']);
                                                                    if (! $field) { continue; }
                                                                    $name = "fields[$sectionKey][{$field['key']}]";
                                                                    $value = old("fields.$sectionKey.{$field['key']}", $field['value']);
                                                                    $meta = $sourceMeta[$field['source']] ?? $sourceMeta['empty'];
                                                                @endphp
                                                                <td class="align-top">
                                                                    @if($field['type'] === 'select')
                                                                        <select name="{{ $name }}" class="input-base w-full text-[12px]">
                                                                            <option value="">{{ __('admin.ocr.show.not_specified') }}</option>
                                                                            @foreach($field['options'] ?? [] as $option)
                                                                                <option value="{{ $option }}" @selected((string) $value === (string) $option)>{{ $option }}</option>
                                                                            @endforeach
                                                                        </select>
                                                                    @else
                                                                        <input type="{{ $field['type'] === 'number' ? 'number' : 'text' }}" step="any" name="{{ $name }}" value="{{ $value }}" class="input-base w-full text-[12px]">
                                                                    @endif
                                                                    <div class="mt-1 flex items-center gap-1.5">
                                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-pill text-[9px] font-semibold {{ $meta['class'] }}">{{ $meta['label'] }}</span>
                                                                        @if($field['confidence'] !== null)
                                                                            <span class="text-[9px] text-tertiary">{{ number_format((float) $field['confidence'] * 100, 0) }}%</span>
                                                                        @endif
                                                                    </div>
                                                                </td>
                                                            @endforeach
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
                                                <div class="{{ $fullWidth ? 'sm:col-span-2' : '' }}">
                                                    <div class="flex items-center justify-between gap-2 mb-1.5">
                                                        <label class="text-[11px] font-semibold text-text">{{ $field['label'] }}</label>
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-pill text-[9px] font-semibold {{ $meta['class'] }}">{{ $meta['label'] }}</span>
                                                    </div>

                                                    @if($field['type'] === 'textarea')
                                                        <textarea name="{{ $name }}" rows="2" class="input-base w-full text-[13px]">{{ $value }}</textarea>
                                                    @elseif($field['type'] === 'number')
                                                        <input type="number" step="any" name="{{ $name }}" value="{{ $value }}" class="input-base w-full text-[13px]">
                                                    @elseif($field['type'] === 'date')
                                                        <input type="date" name="{{ $name }}" value="{{ $value }}" class="input-base w-full text-[13px]">
                                                    @elseif($field['type'] === 'select')
                                                        <select name="{{ $name }}" class="input-base w-full text-[13px]">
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
                                                        <input type="text" name="{{ $name }}" value="{{ $value }}" class="input-base w-full text-[13px]">
                                                    @endif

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
                            <p class="text-[11px] text-tertiary max-w-md">{{ __('admin.ocr.show.save_help') }}</p>
                            <div class="flex items-center gap-2">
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
