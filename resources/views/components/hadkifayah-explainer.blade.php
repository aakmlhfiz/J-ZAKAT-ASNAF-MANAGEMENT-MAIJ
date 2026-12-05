@props(['open' => true])

<div {{ $attributes->merge(['class' => 'mt-5']) }}>
    <x-app-card padding="p-0" class="overflow-hidden" :hover="false">
        <details @if($open) open @endif class="group">
            <summary class="cursor-pointer list-none px-5 py-4 hover:bg-muted/30 transition-colors">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-[8px] bg-[#EAF1F8] text-[#245B91] flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-circle-info text-[13px]"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-small font-semibold text-text">{{ __('portal_household.hadkifayah.explainer.title') }}</p>
                            <p class="text-[11px] text-secondary mt-0.5">{{ __('portal_household.hadkifayah.explainer.subtitle') }}</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-down text-tertiary text-[10px] group-open:rotate-180 transition-transform shrink-0"></i>
                </div>
            </summary>

            <div class="px-5 pb-5 pt-1 border-t border-divider space-y-5">
                <div class="grid sm:grid-cols-3 gap-3">
                    @foreach([
                        ['icon' => 'wallet', 'title' => __('portal_household.hadkifayah.explainer.step_income_title'), 'desc' => __('portal_household.hadkifayah.explainer.step_income_desc')],
                        ['icon' => 'list-checks', 'title' => __('portal_household.hadkifayah.explainer.step_needs_title'), 'desc' => __('portal_household.hadkifayah.explainer.step_needs_desc')],
                        ['icon' => 'scale', 'title' => __('portal_household.hadkifayah.explainer.step_compare_title'), 'desc' => __('portal_household.hadkifayah.explainer.step_compare_desc')],
                    ] as $step)
                        <div class="rounded-lg border border-divider bg-[#F8FAFC] p-3">
                            <span class="w-8 h-8 rounded-[8px] bg-white text-[#245B91] border border-divider flex items-center justify-center">
                                <x-icon :name="$step['icon']" :size="14" />
                            </span>
                            <p class="mt-2 text-[12px] font-semibold text-text">{{ $step['title'] }}</p>
                            <p class="mt-1 text-[11px] leading-relaxed text-secondary">{{ $step['desc'] }}</p>
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center justify-center gap-2 rounded-lg border border-divider bg-[#F8FAFC] px-3 py-2.5 text-[11px] font-semibold text-text">
                    <span>{{ __('portal_household.hadkifayah.explainer.formula_income') }}</span>
                    <span class="text-tertiary">−</span>
                    <span>{{ __('portal_household.hadkifayah.explainer.formula_needs') }}</span>
                    <span class="text-tertiary">=</span>
                    <span class="text-[#245B91]">{{ __('portal_household.hadkifayah.explainer.formula_balance') }}</span>
                </div>

                <div class="grid sm:grid-cols-3 gap-2">
                    <div class="rounded-lg bg-danger-soft/60 p-3">
                        <p class="text-[11px] font-semibold text-danger">{{ __('portal_household.hadkifayah.explainer.fakir_title') }}</p>
                        <p class="mt-1 text-[10px] leading-relaxed text-secondary">{{ __('portal_household.hadkifayah.explainer.fakir_desc') }}</p>
                    </div>
                    <div class="rounded-lg bg-warning-soft/70 p-3">
                        <p class="text-[11px] font-semibold text-warning">{{ __('portal_household.hadkifayah.explainer.miskin_title') }}</p>
                        <p class="mt-1 text-[10px] leading-relaxed text-secondary">{{ __('portal_household.hadkifayah.explainer.miskin_desc') }}</p>
                    </div>
                    <div class="rounded-lg bg-success-soft/60 p-3">
                        <p class="text-[11px] font-semibold text-success">{{ __('portal_household.hadkifayah.explainer.not_eligible_title') }}</p>
                        <p class="mt-1 text-[10px] leading-relaxed text-secondary">{{ __('portal_household.hadkifayah.explainer.not_eligible_desc') }}</p>
                    </div>
                </div>

                <p class="-mt-2 text-[10px] leading-relaxed text-tertiary">{{ __('portal_household.hadkifayah.explainer.review_note') }}</p>

                <div class="rounded-lg border border-[#D5E3F1] bg-[#EAF1F8]/60 p-4">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.08em] text-[#245B91]">{{ __('portal_household.hadkifayah.explainer.example_title') }}</p>
                    <p class="mt-1 text-[12px] leading-relaxed text-text">{{ __('portal_household.hadkifayah.explainer.example_body') }}</p>
                </div>

                <details class="group rounded-lg border border-divider bg-white">
                    <summary class="cursor-pointer list-none px-4 py-3 flex items-center justify-between gap-3">
                        <span class="text-[11px] font-semibold text-text">{{ __('portal_household.hadkifayah.explainer.rates_title') }}</span>
                        <i class="fa-solid fa-chevron-down text-tertiary text-[9px] group-open:rotate-180 transition-transform"></i>
                    </summary>
                    <div class="px-4 pb-4 overflow-x-auto">
                        <table class="app-table is-compact min-w-[560px]">
                            <thead>
                                <tr>
                                    <th>{{ __('portal_household.hadkifayah.explainer.household') }}</th>
                                    <th class="text-right">{{ __('portal_household.hadkifayah.explainer.bandar') }}</th>
                                    <th class="text-right">{{ __('portal_household.hadkifayah.explainer.luar_bandar') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach([
                                    ['label' => __('portal_household.hadkifayah.explainer.household_head'), 'bandar' => 831.25, 'luar' => 806.25],
                                    ['label' => __('portal_household.hadkifayah.explainer.household_spouse'), 'bandar' => 1093.75, 'luar' => 1068.75],
                                    ['label' => __('portal_household.hadkifayah.explainer.household_teen'), 'bandar' => 1443.75, 'luar' => 1418.75],
                                    ['label' => __('portal_household.hadkifayah.explainer.household_primary'), 'bandar' => 1706.25, 'luar' => 1681.25],
                                    ['label' => __('portal_household.hadkifayah.explainer.household_under5'), 'bandar' => 1956.25, 'luar' => 1931.25],
                                ] as $row)
                                    <tr>
                                        <td class="text-[11px]">{{ $row['label'] }}</td>
                                        <td class="text-right text-[11px] tabular-nums">RM {{ number_format($row['bandar'], 2) }}</td>
                                        <td class="text-right text-[11px] tabular-nums">RM {{ number_format($row['luar'], 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <p class="text-[10px] text-tertiary mt-2">{{ __('portal_household.hadkifayah.explainer.rates_note') }}</p>
                    </div>
                </details>

                <div class="grid sm:grid-cols-2 gap-3">
                    <div class="rounded-lg border border-divider p-3">
                        <p class="text-[11px] font-semibold text-text flex items-center gap-2">
                            <i class="fa-solid fa-hand-holding-heart text-[#245B91] text-[11px]"></i>
                            {{ __('portal_household.hadkifayah.explainer.sara_title') }}
                        </p>
                        <p class="mt-1 text-[10px] leading-relaxed text-secondary">{{ __('portal_household.hadkifayah.explainer.sara_desc') }}</p>
                    </div>
                    <div class="rounded-lg border border-divider p-3">
                        <p class="text-[11px] font-semibold text-text flex items-center gap-2">
                            <i class="fa-solid fa-stethoscope text-[#245B91] text-[11px]"></i>
                            {{ __('portal_household.hadkifayah.explainer.medical_title') }}
                        </p>
                        <p class="mt-1 text-[10px] leading-relaxed text-secondary">{{ __('portal_household.hadkifayah.explainer.medical_desc') }}</p>
                    </div>
                </div>

                <p class="text-[10px] leading-relaxed text-tertiary">{{ __('portal_household.hadkifayah.explainer.disclaimer') }}</p>
            </div>
        </details>
    </x-app-card>
</div>
