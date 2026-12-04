@extends('layouts.app')
@section('title', __('admin.ocr.analytics.title'))
@section('page-title', __('admin.ocr.analytics.title'))

@section('content')
<div class="mb-6 flex items-start justify-between gap-4 flex-wrap">
    <div class="flex items-start gap-3">
        <a href="{{ route('admin.ocr.index') }}" class="w-9 h-9 rounded-lg hover:bg-muted flex items-center justify-center text-tertiary hover:text-text transition-colors" aria-label="{{ __('admin.ocr.actions.back') }}">
            <i class="fa-solid fa-arrow-left text-[14px]"></i>
        </a>
        <div>
            <p class="text-eyebrow text-tertiary">{{ __('admin.ocr.eyebrow') }}</p>
            <h1 class="text-title text-text">{{ __('admin.ocr.analytics.heading') }}</h1>
            <p class="text-body text-secondary mt-1">{{ __('admin.ocr.analytics.subtitle') }}</p>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-3 md:gap-4 mb-5">
    <div class="surface p-4 flex items-center gap-3">
        <div class="w-10 h-10 rounded-[8px] bg-primary-soft text-primary flex items-center justify-center shrink-0">
            <i class="fa-solid fa-file-lines text-[14px]"></i>
        </div>
        <div>
            <p class="text-eyebrow text-tertiary">{{ __('admin.ocr.analytics.total_documents') }}</p>
            <p class="text-metric-sm text-primary mt-0.5 tabular-nums">{{ number_format($summary['total_documents']) }}</p>
        </div>
    </div>
    <div class="surface p-4 flex items-center gap-3">
        <div class="w-10 h-10 rounded-[8px] bg-warning-soft text-warning flex items-center justify-center shrink-0">
            <i class="fa-solid fa-triangle-exclamation text-[14px]"></i>
        </div>
        <div>
            <p class="text-eyebrow text-tertiary">{{ __('admin.ocr.analytics.average_missing') }}</p>
            <p class="text-metric-sm text-warning mt-0.5 tabular-nums">{{ $summary['average_missing'] }}%</p>
        </div>
    </div>
    <div class="surface p-4 flex items-center gap-3">
        <div class="w-10 h-10 rounded-[8px] bg-danger-soft text-danger flex items-center justify-center shrink-0">
            <i class="fa-solid fa-wand-magic-sparkles text-[14px]"></i>
        </div>
        <div>
            <p class="text-eyebrow text-tertiary">{{ __('admin.ocr.analytics.needs_attention') }}</p>
            <p class="text-metric-sm text-danger mt-0.5 tabular-nums">{{ number_format($summary['needs_attention']) }}</p>
        </div>
    </div>
</div>

<x-app-card class="p-5" :hover="false">
    <div class="flex items-start justify-between gap-3 flex-wrap mb-4">
        <div>
            <h2 class="text-h3 text-text">{{ __('admin.ocr.analytics.table_title') }}</h2>
            <p class="text-small text-secondary mt-1">{{ __('admin.ocr.analytics.table_help') }}</p>
        </div>
        <span class="text-[11px] text-tertiary">{{ $summary['total_fields'] }} {{ __('admin.ocr.analytics.fields_analyzed') }}</span>
    </div>

    @if($summary['total_documents'] === 0)
        <x-empty-state icon="fa-chart-column" :title="__('admin.ocr.analytics.empty_title')" :description="__('admin.ocr.analytics.empty_desc')" />
    @else
        <div class="overflow-x-auto">
            <table class="app-table is-compact min-w-[900px]">
                <thead>
                    <tr>
                        <th>{{ __('admin.ocr.analytics.field') }}</th>
                        <th>{{ __('admin.ocr.analytics.section') }}</th>
                        <th class="text-right">{{ __('admin.ocr.analytics.detected') }}</th>
                        <th class="text-right">{{ __('admin.ocr.analytics.manual') }}</th>
                        <th class="text-right">{{ __('admin.ocr.analytics.missing') }}</th>
                        <th class="w-[220px]">{{ __('admin.ocr.analytics.attention') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($fields as $field)
                        <tr>
                            <td>
                                <p class="text-small font-medium text-text">{{ $field['label'] }}</p>
                                <p class="text-[10px] text-tertiary">{{ $field['key'] }}</p>
                            </td>
                            <td class="text-small text-secondary">{{ __('admin.ocr.show.sections.'.$field['section']) }}</td>
                            <td class="text-right tabular-nums text-small text-text">{{ $field['detected'] }}</td>
                            <td class="text-right tabular-nums text-small {{ $field['manual'] > 0 ? 'text-warning' : 'text-tertiary' }}">{{ $field['manual'] }}</td>
                            <td class="text-right tabular-nums text-small {{ $field['missing'] > 0 ? 'text-danger' : 'text-success' }}">{{ $field['missing'] }}</td>
                            <td>
                                <div class="flex items-center gap-2">
                                    <div class="h-2 flex-1 rounded-pill bg-muted overflow-hidden">
                                        <div class="h-full rounded-pill {{ $field['attention_rate'] >= 70 ? 'bg-danger' : ($field['attention_rate'] >= 40 ? 'bg-warning' : 'bg-primary') }}" style="width: {{ min(100, $field['attention_rate']) }}%"></div>
                                    </div>
                                    <span class="text-[10px] font-semibold text-tertiary tabular-nums w-10 text-right">{{ $field['attention_rate'] }}%</span>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="text-[11px] text-tertiary mt-4 leading-relaxed">{{ __('admin.ocr.analytics.note') }}</p>
    @endif
</x-app-card>
@endsection
