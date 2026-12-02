@extends('layouts.app', [
    'title' => __('hadkifayah.settings.title'),
    'subtitle' => __('hadkifayah.settings.subtitle'),
])

@section('content')
    @php
        $categoryLabels = __('hadkifayah.categories');
        $locationLabels = __('hadkifayah.locations');
        $houseStatusLabels = __('hadkifayah.house_statuses');
    @endphp

    @if (session('success'))
        <div class="mb-6 p-4 surface flex items-center gap-3 animate-fade-in" style="background-color: var(--color-success-soft);">
            <div class="w-8 h-8 rounded-[10px] flex items-center justify-center shrink-0" style="background-color: rgba(52, 199, 89, 0.15); color: var(--color-success);">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <p class="text-body text-text font-medium flex-1">{{ session('success') }}</p>
        </div>
    @endif

    @if (session('error'))
        <div class="mb-6 p-4 surface flex items-center gap-3 animate-fade-in" style="background-color: var(--color-danger-soft);">
            <div class="w-8 h-8 rounded-[10px] flex items-center justify-center shrink-0" style="background-color: rgba(255, 59, 48, 0.15); color: var(--color-danger);">
                <i class="fa-solid fa-circle-exclamation"></i>
            </div>
            <p class="text-body text-text font-medium flex-1">{{ session('error') }}</p>
        </div>
    @endif

    <x-page-header :title="__('hadkifayah.settings.title')" :subtitle="__('hadkifayah.settings.subtitle')" :eyebrow="__('hadkifayah.settings.eyebrow')" icon="fa-sliders" />

    <div class="mb-5 p-4 rounded-[10px] border border-warning/25 bg-warning-soft/40 flex items-start gap-3">
        <i class="fa-solid fa-triangle-exclamation text-warning mt-0.5"></i>
        <p class="text-small text-text">{{ __('hadkifayah.settings.zero_warning') }}</p>
    </div>

    @if($lastUpdated)
        <div class="mb-5 p-3 rounded-[8px] bg-muted text-small text-secondary flex items-center gap-2">
            <i class="fa-solid fa-clock-rotate-left text-tertiary text-[12px]"></i>
            {{ __('hadkifayah.settings.last_updated', [
                'name' => $lastUpdated->updatedBy?->name ?? '—',
                'time' => $lastUpdated->updated_at?->locale(app()->getLocale())->translatedFormat('d M Y, h:i A') ?? '—',
            ]) }}
        </div>
    @endif

    @php
        $hasProgress = is_array($recalculateProgress);
        $progress = $hasProgress ? $recalculateProgress : [];
        $progressStatus = $progress['status'] ?? 'queued';
        $progressTotal = max(1, (int) ($progress['total'] ?? 0));
        $progressProcessed = (int) ($progress['processed'] ?? 0);
        $progressPercent = $hasProgress ? min(100, (int) round(($progressProcessed / $progressTotal) * 100)) : 0;
        $progressTone = match ($progressStatus) {
            'completed' => 'success',
            'failed' => 'danger',
            'running' => 'primary',
            default => 'warning',
        };
        $progressClasses = match ($progressStatus) {
            'completed' => ['border' => 'border-success/25', 'bg' => 'bg-success-soft/40', 'text' => 'text-success', 'bar' => 'bg-success'],
            'failed' => ['border' => 'border-danger/25', 'bg' => 'bg-danger-soft/40', 'text' => 'text-danger', 'bar' => 'bg-danger'],
            'running' => ['border' => 'border-primary/25', 'bg' => 'bg-primary-soft/40', 'text' => 'text-primary', 'bar' => 'bg-primary'],
            default => ['border' => 'border-warning/25', 'bg' => 'bg-warning-soft/40', 'text' => 'text-warning', 'bar' => 'bg-warning'],
        };
    @endphp

    <div
        data-hadkifayah-progress
        data-status-labels='@json(__('hadkifayah.settings.recalculate_status'))'
        data-processed-label="{{ __('hadkifayah.settings.recalculate_processed', ['processed' => ':processed', 'total' => ':total']) }}"
        data-changed-label="{{ __('hadkifayah.settings.recalculate_changed', ['changed' => ':changed']) }}"
        data-refresh-label="{{ __('hadkifayah.settings.recalculate_refresh') }}"
        data-queue-note="{{ __('hadkifayah.settings.recalculate_queue_note') }}"
        class="mb-5 p-4 rounded-[10px] border {{ $progressClasses['border'] }} {{ $progressClasses['bg'] }} @if(!$hasProgress) hidden @endif"
    >
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-rotate {{ $progressClasses['text'] }}" data-progress-icon></i>
                <p class="text-body font-semibold text-text">{{ __('hadkifayah.settings.recalculate_progress') }}</p>
            </div>
            <span data-progress-badge class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-pill text-[12px] font-semibold {{ $progressClasses['bg'] }} {{ $progressClasses['text'] }}">
                {{ __('hadkifayah.settings.recalculate_status.'.$progressStatus) }}
            </span>
        </div>

        <div class="mt-3 h-2 rounded-full bg-muted overflow-hidden">
            <div data-progress-bar class="h-full rounded-full {{ $progressClasses['bar'] }} transition-all" style="width: {{ $progressPercent }}%"></div>
        </div>

        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-small text-secondary">
            <span data-progress-processed>{{ __('hadkifayah.settings.recalculate_processed', ['processed' => $progressProcessed, 'total' => (int) ($progress['total'] ?? 0)]) }}</span>
            <span>·</span>
            <span data-progress-changed>{{ __('hadkifayah.settings.recalculate_changed', ['changed' => (int) ($progress['changed'] ?? 0)]) }}</span>
            <span data-progress-refresh @if(!in_array($progressStatus, ['queued', 'running'], true)) class="hidden" @endif>· {{ __('hadkifayah.settings.recalculate_refresh') }}</span>
        </div>

        <p data-progress-error class="mt-2 text-small text-danger @if(empty($progress['error'])) hidden @endif">{{ $progress['error'] ?? '' }}</p>

        <p data-progress-note class="mt-2 text-small text-tertiary">{{ __('hadkifayah.settings.recalculate_queue_note') }}</p>
    </div>

    @unless($isSuperAdmin)
        <div class="mb-5 p-4 rounded-[10px] border border-info/20 bg-info-soft/40 text-small text-text flex items-start gap-3">
            <i class="fa-solid fa-lock text-info mt-0.5"></i>
            <p>{{ __('hadkifayah.settings.super_admin_only') }}</p>
        </div>
    @endunless

    <form method="POST" action="{{ route('hadkifayah.settings.update') }}">
        @csrf

        <div class="space-y-6 stagger">
            @foreach ($order as $kategori)
                @php
                    $rows = $grouped->get($kategori, collect());
                @endphp
                @if ($rows->isNotEmpty())
                    <x-app-card :hover="false">
                        <header class="flex items-center gap-3 mb-5">
                            <div class="w-11 h-11 rounded-[8px] bg-primary-soft text-primary flex items-center justify-center ring-1 ring-primary/10">
                                <i class="fa-solid fa-sliders text-[15px]"></i>
                            </div>
                            <div>
                                <h2 class="text-h3 text-text">{{ $categoryLabels[$kategori] ?? $kategori }}</h2>
                                <p class="text-small text-secondary mt-0.5">{{ __('hadkifayah.settings.rates_count', ['count' => $rows->count()]) }}</p>
                            </div>
                        </header>

                        <div class="overflow-x-auto">
                            <table class="app-table is-compact">
                                <thead>
                                    <tr>
                                        <th>{{ __('hadkifayah.settings.location') }}</th>
                                        <th>{{ __('hadkifayah.settings.house_status') }}</th>
                                        <th class="text-right">{{ __('hadkifayah.settings.value') }}</th>
                                        <th class="text-center">{{ __('hadkifayah.settings.status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($rows as $row)
                                        <tr>
                                            <td>
                                                <span class="text-body text-text font-medium">{{ $locationLabels[$row->lokasi] ?? $row->lokasi }}</span>
                                            </td>
                                            <td>
                                                <span class="text-body text-text">{{ $houseStatusLabels[$row->status_rumah] ?? $row->status_rumah }}</span>
                                            </td>
                                            <td class="text-right">
                                                <div class="inline-flex items-center gap-2 justify-end">
                                                    <span class="text-body text-secondary font-medium">RM</span>
                                                    <input
                                                        type="number"
                                                        name="rows[{{ $row->id }}][nilai]"
                                                        value="{{ number_format($row->nilai, 2, '.', '') }}"
                                                        step="0.01"
                                                        min="0"
                                                        class="input-base w-24 sm:w-32 text-right tabular-nums py-2 text-[14px]"
                                                        @disabled(!$isSuperAdmin)
                                                        required
                                                    >
                                                </div>
                                                <input type="hidden" name="rows[{{ $row->id }}][id]" value="{{ $row->id }}">
                                            </td>
                                            <td class="text-center">
                                                @if($isSuperAdmin)
                                                    <x-toggle-switch name="rows[{{ $row->id }}][status]" :checked="$row->status === 'active'" on-value="active" off-value="inactive" />
                                                @else
                                                    <x-status-badge :status="$row->status === 'active' ? 'success' : 'secondary'">
                                                        {{ $row->status === 'active' ? __('common.status.active') : __('common.status.inactive') }}
                                                    </x-status-badge>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </x-app-card>
                @endif
            @endforeach

            @if($isSuperAdmin)
                <div class="sticky bottom-0 -mx-6 md:-mx-10 -mb-6 md:-mb-8 px-6 md:px-10 py-4 bg-bg border-t border-divider flex items-center gap-3 flex-wrap">
                    <x-app-button type="submit" variant="primary" size="lg" icon="fa-floppy-disk">{{ __('hadkifayah.settings.save') }}</x-app-button>
                    <x-app-button variant="outline" size="lg" icon="fa-calculator" href="{{ route('hadkifayah') }}">{{ __('hadkifayah.settings.calculator') }}</x-app-button>
                    <span class="ml-auto text-small text-tertiary">{{ __('hadkifayah.settings.note') }}</span>
                </div>
            @endif
        </div>
    </form>

    @if($isSuperAdmin)
        <form method="POST" action="{{ route('hadkifayah.settings.recalculate') }}" class="mt-6"
              onsubmit="return confirm(@js(__('hadkifayah.settings.recalculate_confirm')))">
            @csrf
            <x-app-card class="p-5" :hover="false">
                <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                    <div class="w-11 h-11 rounded-[8px] bg-warning-soft text-warning flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-rotate text-[15px]"></i>
                    </div>
                    <div class="flex-1">
                        <p class="text-body font-semibold text-text">{{ __('hadkifayah.settings.recalculate') }}</p>
                        <p class="text-small text-secondary mt-0.5">{{ __('hadkifayah.settings.recalculate_description') }}</p>
                    </div>
                    <x-app-button type="submit" variant="outline" size="md" icon="fa-rotate">
                        {{ __('hadkifayah.settings.recalculate_button') }}
                    </x-app-button>
                </div>
            </x-app-card>
        </form>
    @endif
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        window.realtimeReloadOn?.(['hadkifayah']);
    });
</script>
@endpush
