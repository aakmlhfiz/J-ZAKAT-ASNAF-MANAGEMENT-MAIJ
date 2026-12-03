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
    $groupedFields = $document->fields->groupBy('section');
    $sectionLabels = __('admin.ocr.show.sections');
    $icField = $document->fields->firstWhere('field_key', 'ic');
    $defaultIc = old('profil_ic', $icField?->effectiveValue());
    $fileSize = $document->file_size >= 1048576
        ? number_format($document->file_size / 1048576, 1).' MB'
        : number_format($document->file_size / 1024, 0).' KB';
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
                @if($document->page_count) · {{ $document->page_count }} {{ __('admin.ocr.show.pages') }} @endif
                @if($document->confidence !== null) · {{ __('admin.ocr.show.confidence') }}: {{ number_format((float) $document->confidence * 100, 0) }}% @endif
            </p>
            <p class="text-[11px] text-tertiary mt-1">
                {{ $document->mime_type }} · {{ $fileSize }}
                @if($document->admin) · {{ __('admin.ocr.show.uploaded_by') }} {{ $document->admin->name }} @endif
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

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <x-app-card class="p-5" :hover="false">
        <h3 class="text-h3 text-text mb-4 flex items-center gap-2">
            <i class="fa-solid fa-file-pdf text-tertiary text-[14px]"></i>
            {{ __('admin.ocr.show.preview') }}
        </h3>
        @if(str_starts_with($document->mime_type, 'image/'))
            <img src="{{ route('admin.ocr.file', $document) }}" alt="{{ $document->original_filename }}" class="w-full rounded-[8px] border border-divider">
        @else
            <iframe src="{{ route('admin.ocr.file', $document) }}" class="w-full h-[70vh] rounded-[8px] border border-divider" title="{{ $document->original_filename }}"></iframe>
        @endif
    </x-app-card>

    <div class="space-y-5">
        <x-app-card class="p-5" :hover="false">
            <h3 class="text-h3 text-text mb-4 flex items-center gap-2">
                <i class="fa-solid fa-list-check text-tertiary text-[14px]"></i>
                {{ __('admin.ocr.show.fields') }}
            </h3>

            @if($groupedFields->isEmpty())
                <p class="text-small text-secondary">{{ __('admin.ocr.show.no_fields') }}</p>
            @else
                <form method="POST" action="{{ route('admin.ocr.fields.update', $document) }}">
                    @csrf
                    @method('PUT')
                    <div class="space-y-5">
                        @foreach($groupedFields as $section => $fields)
                            <div>
                                <div class="flex items-center gap-2 mb-2">
                                    <p class="text-eyebrow text-tertiary">{{ $sectionLabels[$section] ?? ucfirst(str_replace('_', ' ', $section)) }}</p>
                                    <span class="text-[10px] text-tertiary">· {{ $fields->count() }}</span>
                                </div>
                                <div class="space-y-3">
                                    @foreach($fields as $field)
                                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 items-start">
                                            <div class="sm:col-span-1">
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <p class="text-small text-text font-medium">{{ $field->label ?: $field->field_key }}</p>
                                                    @if($field->is_verified)
                                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-pill bg-success-soft text-success text-[10px] font-semibold">
                                                            <i class="fa-solid fa-check text-[8px]"></i>
                                                            {{ __('admin.ocr.show.verified') }}
                                                        </span>
                                                    @endif
                                                </div>
                                                <p class="text-[10px] text-tertiary">
                                                    {{ __('admin.ocr.show.confidence_short') }}: {{ $field->confidence !== null ? number_format((float) $field->confidence * 100, 0).'%' : '—' }}
                                                </p>
                                            </div>
                                            <div class="sm:col-span-2">
                                                <input type="hidden" name="fields[{{ $field->id }}][id]" value="{{ $field->id }}">
                                                <input type="text" name="fields[{{ $field->id }}][verified_value]"
                                                    value="{{ $field->effectiveValue() }}"
                                                    class="input-base w-full text-[13px]">
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-5 pt-4 border-t border-divider">
                        <x-app-button type="submit" variant="primary" size="md" icon="fa-floppy-disk">{{ __('admin.ocr.actions.save_fields') }}</x-app-button>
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
                        · {{ $document->applied_at->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }}
                    @endif
                </p>
            @endif
        </x-app-card>
    </div>
</div>

<x-app-card class="p-5 mt-5" :hover="false">
    <details>
        <summary class="cursor-pointer text-h3 text-text">{{ __('admin.ocr.show.raw_text') }}</summary>
        <pre class="mt-4 text-[12px] leading-relaxed whitespace-pre-wrap break-words text-secondary">{{ data_get($document->raw_result, 'text', '—') }}</pre>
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
                            {{ __('admin.ocr.show.page') }} {{ $table['page'] ?? '—' }}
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
