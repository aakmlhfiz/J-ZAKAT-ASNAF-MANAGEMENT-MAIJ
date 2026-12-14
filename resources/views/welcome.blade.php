{{-- Public landing page — J-ZAKAT --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#F5F7FA">
    <meta name="description" content="{{ __('landing.meta.description') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('landing.meta.title') }}</title>
    <style>[x-cloak] { display: none !important; }</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F5F7FA] text-[#1F2937] antialiased overflow-x-hidden">

<div x-data="{ mobileNav: false }" class="relative">
    <header class="sticky top-0 z-40 bg-white/90 backdrop-blur-md border-b border-[#E2E8F0]">
        <div class="max-w-7xl mx-auto px-5 md:px-8">
            <div class="flex items-center justify-between h-16 md:h-[68px]">
                <a href="{{ url('/') }}" class="flex items-center gap-2.5 shrink-0">
                    <div class="w-9 h-9 rounded-[8px] border border-[#E2E8F0] bg-white flex items-center justify-center overflow-hidden">
                        <img src="{{ asset('images/MAIJ.PNG') }}" alt="MAIJ" class="w-full h-full object-contain p-0.5">
                    </div>
                    <div class="leading-none">
                        <p class="text-[15px] font-semibold text-[#1F2937] tracking-tight">J-ZAKAT</p>
                        <p class="text-[9.5px] text-[#5B6B7F] mt-1 tracking-[0.12em] uppercase">Majlis Agama Islam Johor</p>
                    </div>
                </a>

                <nav class="hidden xl:flex items-center gap-1">
                    @foreach(__('landing.nav.items') as $navItem)
                        <a href="{{ $navItem['href'] }}" class="px-3 py-2 rounded-[6px] text-[13px] font-medium text-[#5B6B7F] hover:text-[#15345B] hover:bg-[#F1F5F9] transition-fast whitespace-nowrap">{{ $navItem['label'] }}</a>
                    @endforeach
                </nav>

                <div class="hidden xl:flex items-center gap-2">
                    <x-language-switcher variant="light" />
                    <a href="{{ route('user.login') }}" class="btn btn-sm btn-glass">
                        <x-icon name="log-in" :size="15" /> {{ __('landing.nav.login') }}
                    </a>
                    <a href="{{ route('user.register') }}" class="btn btn-sm btn-gradient">
                        <x-icon name="hand-heart" :size="15" /> {{ __('landing.nav.apply') }}
                    </a>
                </div>

                <button @click="mobileNav = !mobileNav" class="xl:hidden w-9 h-9 rounded-[6px] border border-[#E2E8F0] hover:bg-[#F1F5F9] flex items-center justify-center text-[#475569] transition-fast" aria-label="Menu">
                    <x-icon x-show="!mobileNav" name="menu" :size="19" />
                    <x-icon x-show="mobileNav" x-cloak name="x" :size="19" />
                </button>
            </div>
        </div>

        <div x-show="mobileNav" x-cloak x-transition class="xl:hidden border-t border-[#E2E8F0] bg-white">
            <div class="px-5 py-4 space-y-1">
                @foreach(__('landing.nav.items') as $navItem)
                    <a href="{{ $navItem['href'] }}" @click="mobileNav=false" class="block px-3 py-2.5 rounded-[6px] text-[14px] font-medium text-[#475569] hover:text-[#15345B] hover:bg-[#F1F5F9] transition-fast">{{ $navItem['label'] }}</a>
                @endforeach
                <div class="pt-3 space-y-2 border-t border-[#E2E8F0]">
                    <div class="flex justify-center pb-1"><x-language-switcher variant="light" /></div>
                    <a href="{{ route('user.login') }}" class="btn btn-md btn-glass w-full"><x-icon name="log-in" :size="16" /> {{ __('landing.nav.portal_login') }}</a>
                    <a href="{{ route('login') }}" class="btn btn-md btn-glass w-full"><x-icon name="shield-check" :size="16" /> {{ __('landing.nav.admin_login') }}</a>
                    <a href="{{ route('user.register') }}" class="btn btn-md btn-gradient w-full"><x-icon name="hand-heart" :size="16" /> {{ __('landing.nav.apply') }}</a>
                </div>
            </div>
        </div>
    </header>

    <main>
    {{-- HERO --}}
    <section id="utama" class="landing-hero border-b border-[#E2E8F0]">
        <div class="landing-grid" aria-hidden="true"></div>
        <div class="landing-glow landing-glow--navy" aria-hidden="true"></div>
        <div class="landing-glow landing-glow--cyan" aria-hidden="true"></div>
        <div class="landing-glow landing-glow--gold" aria-hidden="true"></div>

        <div class="relative z-10 max-w-7xl mx-auto px-5 md:px-8 py-12 md:py-16 grid lg:grid-cols-[1.05fr_0.95fr] gap-10 lg:gap-14 items-center">
            <div class="animate-fade-in min-w-0">
                <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-[6px] text-[11px] font-semibold tracking-wide uppercase bg-white/70 text-[#245B91] border border-[#D5E3F1] shadow-sm backdrop-blur">
                    <x-icon name="landmark" :size="13" /> {{ __('landing.hero.badge') }}
                </span>

                <h1 class="mt-5 text-[36px] leading-[1.08] sm:text-[44px] lg:text-[52px] font-semibold tracking-[-0.035em] text-[#1F2937] text-balance">
                    J-ZAKAT —
                    <span class="relative inline-block text-[#15345B]">
                        {{ __('landing.hero.title') }}
                        <span class="absolute -bottom-1 left-0 h-[3px] w-16 rounded-full bg-[#B45309]/80" aria-hidden="true"></span>
                    </span>
                </h1>

                <p class="mt-6 text-[15px] leading-[1.75] text-[#5B6B7F] max-w-xl">
                    {{ __('landing.hero.lead_before') }}
                    <span class="text-[#334155] font-medium">{{ __('landing.hero.organisation') }}</span>
                    {{ __('landing.hero.lead_after') }}
                </p>

                <div class="mt-7 flex flex-col sm:flex-row gap-3">
                    <a href="{{ route('user.register') }}" class="btn btn-lg btn-gradient">
                        <x-icon name="hand-heart" :size="18" /> {{ __('landing.hero.apply') }}
                    </a>
                    <a href="{{ route('user.login') }}" class="btn btn-lg btn-glass">
                        <x-icon name="log-in" :size="18" /> {{ __('landing.hero.login') }}
                    </a>
                </div>

                <div class="mt-6 flex flex-wrap items-center gap-2 text-[11.5px] text-[#5B6B7F]">
                    <span class="landing-trust-chip"><x-icon name="shield-check" :size="14" class="text-[#15803D]" /> {{ __('landing.hero.trust.secure') }}</span>
                    <span class="landing-trust-chip"><x-icon name="activity" :size="14" class="text-[#245B91]" /> {{ __('landing.hero.trust.assessment') }}</span>
                    <span class="landing-trust-chip"><x-icon name="eye" :size="14" class="text-[#245B91]" /> {{ __('landing.hero.trust.audit') }}</span>
                </div>
            </div>

            <div class="animate-fade-in min-w-0">
                <div class="landing-arch-wrap relative mx-auto max-w-[540px] lg:ml-auto">
                    <div class="landing-arch-frame" aria-hidden="true"></div>

                    <div class="landing-arch h-[300px] sm:h-[380px] lg:h-[460px]">
                        <img src="{{ asset('images/masjid-day.jpg') }}" alt="Masjid Sultan Abu Bakar, Johor Bahru" fetchpriority="high">
                        <div class="landing-arch-caption">
                            <span class="landing-arch-caption__eyebrow">MAIJ</span>
                            <span class="landing-arch-caption__title">Masjid Sultan Abu Bakar</span>
                        </div>
                    </div>

                    <div class="landing-float-badge absolute -bottom-4 -left-3 z-20 rounded-[10px] border border-[#D5E3F1] bg-white/95 px-3.5 py-2.5 shadow-[0_18px_40px_-24px_rgba(15,23,42,0.35)] backdrop-blur sm:-left-5">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-8 w-8 items-center justify-center rounded-[8px] bg-[#EAF1F8] text-[#245B91]">
                                <x-icon name="shield-check" :size="15" />
                            </span>
                            <div>
                                <p class="text-[9px] font-semibold uppercase tracking-[0.1em] text-[#5B6B7F]">{{ __('landing.hero.badge') }}</p>
                                <p class="text-[12px] font-semibold text-[#15345B]">{{ __('landing.hero.organisation') }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-7 flex items-center justify-between gap-4 text-[11.5px] text-[#5B6B7F]">
                    <span>{{ __('landing.hero.organisation') }}</span>
                    <span>Johor Bahru</span>
                </div>
            </div>
        </div>
    </section>

    {{-- SERVICES --}}
    <section id="ciri" class="landing-section-soft relative overflow-hidden py-16 md:py-20">
        <div class="landing-grid landing-grid--soft" aria-hidden="true"></div>
        <div class="relative z-10 max-w-7xl mx-auto px-5 md:px-8">
            <div class="max-w-2xl">
                <p class="landing-kicker">{{ __('landing.features.eyebrow') }}</p>
                <h2 class="mt-3 text-[28px] sm:text-[34px] font-semibold tracking-[-0.03em] text-[#1F2937] leading-tight text-balance">{{ __('landing.features.title') }}</h2>
                <p class="mt-3 max-w-xl text-[14.5px] leading-relaxed text-[#5B6B7F]">{{ __('landing.features.subtitle') }}</p>
            </div>

            @php
                $features = [
                    ['icon' => 'clipboard-check', 'title' => __('landing.features.ai.title'), 'desc' => __('landing.features.ai.desc')],
                    ['icon' => 'calculator', 'title' => __('landing.features.kifayah.title'), 'desc' => __('landing.features.kifayah.desc')],
                    ['icon' => 'file-plus', 'title' => __('landing.features.application.title'), 'desc' => __('landing.features.application.desc')],
                    ['icon' => 'chart-line', 'title' => __('landing.features.tracking.title'), 'desc' => __('landing.features.tracking.desc')],
                ];
            @endphp
            <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-12">
                @foreach($features as $feature)
                    <div class="landing-feature-card group relative overflow-hidden {{ $loop->first ? 'lg:col-span-5' : ($loop->iteration === 2 ? 'lg:col-span-7' : 'lg:col-span-6') }}">
                        <span class="absolute inset-x-0 top-0 h-[2px] bg-gradient-to-r from-[#15345B] via-[#245B91] to-[#B45309] opacity-0 transition-opacity duration-300 group-hover:opacity-100" aria-hidden="true"></span>
                        <span class="pointer-events-none absolute -bottom-3 right-1 text-[64px] font-bold leading-none text-[#EEF4F9] transition-colors duration-300 group-hover:text-[#E4EEF7]" aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <div class="relative">
                            <div class="flex h-11 w-11 items-center justify-center rounded-[9px] bg-gradient-to-br from-[#EAF1F8] to-[#DCEAF6] text-[#245B91] ring-1 ring-[#D5E3F1] transition-transform duration-300 group-hover:-translate-y-0.5">
                                <x-icon :name="$feature['icon']" :size="20" />
                            </div>
                            <h3 class="mt-5 text-[16px] font-semibold text-[#1F2937]">{{ $feature['title'] }}</h3>
                            <p class="mt-2 max-w-md text-[13px] leading-relaxed text-[#5B6B7F]">{{ $feature['desc'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ASSISTANCE --}}
    <section id="bantuan" class="relative overflow-hidden border-b border-[#E2E8F0] bg-white py-16 md:py-20">
        <div class="landing-pattern islamic-pattern--navy opacity-[0.02]" aria-hidden="true"></div>
        <div class="relative z-10 mx-auto max-w-7xl px-5 md:px-8">
            <div class="max-w-2xl">
                <p class="landing-kicker">{{ __('landing.assistance.eyebrow') }}</p>
                <h2 class="mt-3 text-[28px] sm:text-[34px] font-semibold tracking-[-0.03em] text-[#1F2937] leading-tight text-balance">{{ __('landing.assistance.title') }}</h2>
                <p class="mt-3 max-w-xl text-[14.5px] leading-relaxed text-[#5B6B7F]">{{ __('landing.assistance.subtitle') }}</p>
            </div>

            @php
                $assistance = [
                    ['icon' => 'banknote', 'title' => __('landing.assistance.sara.title'), 'desc' => __('landing.assistance.sara.desc'), 'tone' => 'bg-[#EAF1F8] text-[#245B91]'],
                    ['icon' => 'heart-pulse', 'title' => __('landing.assistance.medical.title'), 'desc' => __('landing.assistance.medical.desc'), 'tone' => 'bg-[#FDF2F2] text-[#B42318]'],
                    ['icon' => 'graduation-cap', 'title' => __('landing.assistance.education.title'), 'desc' => __('landing.assistance.education.desc'), 'tone' => 'bg-[#FFF7ED] text-[#B45309]'],
                    ['icon' => 'house', 'title' => __('landing.assistance.housing.title'), 'desc' => __('landing.assistance.housing.desc'), 'tone' => 'bg-[#EDF7F0] text-[#15803D]'],
                ];
            @endphp

            <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach($assistance as $item)
                    <div class="landing-assistance-card group">
                        <div class="flex items-start justify-between gap-3">
                            <span class="flex h-11 w-11 items-center justify-center rounded-[9px] {{ $item['tone'] }} ring-1 ring-black/[0.03]">
                                <x-icon :name="$item['icon']" :size="20" />
                            </span>
                            <span class="mt-1 h-1.5 w-1.5 rounded-full bg-[#D5E3F1] transition-colors duration-300 group-hover:bg-[#B45309]" aria-hidden="true"></span>
                        </div>
                        <h3 class="mt-5 text-[15.5px] font-semibold text-[#1F2937]">{{ $item['title'] }}</h3>
                        <p class="mt-2 text-[12.5px] leading-relaxed text-[#5B6B7F]">{{ $item['desc'] }}</p>
                    </div>
                @endforeach
            </div>

            <div class="mt-6 flex items-start gap-2.5 rounded-[9px] border border-[#E2E8F0] bg-[#F8FAFC] px-4 py-3 text-[11.5px] leading-relaxed text-[#5B6B7F]">
                <x-icon name="info" :size="15" class="mt-0.5 shrink-0 text-[#245B91]" />
                <span>{{ __('landing.assistance.note') }}</span>
            </div>
        </div>
    </section>

    {{-- HOW TO APPLY --}}
    <section id="cara" class="bg-[#F5F7FA] py-16 md:py-20 border-y border-[#E2E8F0]">
        <div class="max-w-7xl mx-auto px-5 md:px-8">
            <div class="max-w-2xl">
                <p class="landing-kicker">{{ __('landing.how.eyebrow') }}</p>
                <h2 class="mt-3 text-[28px] sm:text-[34px] font-semibold tracking-[-0.03em] text-[#1F2937] leading-tight text-balance">{{ __('landing.how.title') }}</h2>
            </div>

            @php
                $steps = [
                    ['icon' => 'user-plus', 'title' => __('landing.how.steps.register.title'), 'desc' => __('landing.how.steps.register.desc')],
                    ['icon' => 'file-plus', 'title' => __('landing.how.steps.complete.title'), 'desc' => __('landing.how.steps.complete.desc')],
                    ['icon' => 'clipboard-check', 'title' => __('landing.how.steps.review.title'), 'desc' => __('landing.how.steps.review.desc')],
                    ['icon' => 'mail', 'title' => __('landing.how.steps.result.title'), 'desc' => __('landing.how.steps.result.desc')],
                ];
            @endphp

            <div class="relative mt-12">
                <div class="absolute bottom-8 left-[21px] top-8 w-px bg-gradient-to-b from-[#C9D8E7] via-[#C9D8E7] to-transparent lg:hidden" aria-hidden="true"></div>
                <div class="absolute left-[12.5%] right-[12.5%] top-[22px] hidden h-px bg-gradient-to-r from-transparent via-[#C9D8E7] to-transparent lg:block" aria-hidden="true"></div>

                <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-4 lg:gap-5">
                    @foreach($steps as $index => $step)
                        <div class="relative flex gap-4 lg:block">
                            <div class="relative z-10 flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#15345B] text-white shadow-[0_8px_20px_-12px_rgba(21,52,91,0.8)] ring-4 ring-[#F5F7FA]">
                                <x-icon :name="$step['icon']" :size="18" />
                            </div>
                            <div class="pt-0.5 lg:pt-5">
                                <p class="text-[10px] font-semibold uppercase tracking-[0.12em] text-[#B45309]">{{ __('landing.how.step_label', ['number' => str_pad($index + 1, 2, '0', STR_PAD_LEFT)]) }}</p>
                                <h3 class="mt-2 text-[15px] font-semibold text-[#1F2937]">{{ $step['title'] }}</h3>
                                <p class="mt-1.5 text-[13px] leading-relaxed text-[#5B6B7F]">{{ $step['desc'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-10 flex flex-col sm:flex-row gap-3">
                <a href="{{ route('user.register') }}" class="btn btn-lg btn-gradient"><x-icon name="hand-heart" :size="18" /> {{ __('landing.how.start') }}</a>
                <a href="#faq" class="btn btn-lg btn-glass"><x-icon name="circle-help" :size="18" /> {{ __('landing.how.faq') }}</a>
            </div>
        </div>
    </section>

    {{-- FAQ --}}
    <section id="faq" class="relative overflow-hidden bg-white py-16 md:py-20">
        <div class="landing-pattern islamic-pattern--navy opacity-[0.02]" aria-hidden="true"></div>
        <div class="relative z-10 mx-auto max-w-7xl px-5 md:px-8">
            <div class="grid gap-10 lg:grid-cols-[0.8fr_1.2fr] lg:gap-14">
                <div class="self-start lg:sticky lg:top-24">
                    <p class="landing-kicker">{{ __('landing.faq.eyebrow') }}</p>
                    <h2 class="mt-3 max-w-md text-[28px] sm:text-[34px] font-semibold tracking-[-0.03em] text-[#1F2937] leading-tight text-balance">{{ __('landing.faq.title') }}</h2>
                    <p class="mt-3 max-w-sm text-[14px] leading-relaxed text-[#5B6B7F]">{{ __('landing.faq.subtitle') }}</p>

                    <div class="mt-7 rounded-[12px] border border-[#D5E3F1] bg-[#F8FAFC] p-5">
                        <div class="flex h-10 w-10 items-center justify-center rounded-[9px] bg-white text-[#245B91] ring-1 ring-[#D5E3F1]">
                            <x-icon name="phone" :size="18" />
                        </div>
                        <h3 class="mt-4 text-[15px] font-semibold text-[#1F2937]">{{ __('landing.faq.help_title') }}</h3>
                        <p class="mt-1.5 text-[12.5px] leading-relaxed text-[#5B6B7F]">{{ __('landing.faq.help_desc') }}</p>
                        <a href="tel:072282928" class="mt-4 inline-flex items-center gap-2 text-[13px] font-semibold text-[#245B91] transition-colors hover:text-[#15345B]">
                            <x-icon name="phone" :size="14" />
                            {{ __('landing.faq.call') }} {{ __('landing.footer.phone') }}
                        </a>
                        <div class="mt-3 flex items-start gap-2 border-t border-[#E2E8F0] pt-3 text-[11px] leading-relaxed text-[#5B6B7F]">
                            <x-icon name="map-pin" :size="14" class="mt-0.5 shrink-0 text-[#245B91]" />
                            <span>{!! __('landing.footer.address') !!}</span>
                        </div>
                    </div>
                </div>

                <div class="space-y-3">
                    @foreach([
                        ['q' => __('landing.faq.items.eligibility.q'), 'a' => __('landing.faq.items.eligibility.a')],
                        ['q' => __('landing.faq.items.documents.q'), 'a' => __('landing.faq.items.documents.a')],
                        ['q' => __('landing.faq.items.kifayah.q'), 'a' => __('landing.faq.items.kifayah.a')],
                        ['q' => __('landing.faq.items.duration.q'), 'a' => __('landing.faq.items.duration.a')],
                    ] as $faq)
                        <details class="landing-faq-item group">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4">
                                <span class="text-[14px] font-medium text-[#1F2937]">{{ $faq['q'] }}</span>
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#EAF1F8] text-[#245B91] transition-transform duration-200 group-open:rotate-180">
                                    <x-icon name="chevron-down" :size="15" />
                                </span>
                            </summary>
                            <div class="px-5 pb-5 text-[13.5px] leading-relaxed text-[#5B6B7F]">{{ $faq['a'] }}</div>
                        </details>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- CTA --}}
    <section class="landing-cta py-16 md:py-20">
        <div class="landing-pattern islamic-pattern opacity-10" aria-hidden="true"></div>
        <div class="landing-cta-arch" aria-hidden="true"></div>
        <div class="relative z-10 mx-auto flex max-w-7xl flex-col gap-8 px-5 md:flex-row md:items-center md:justify-between md:px-8">
            <div class="max-w-2xl">
                <p class="landing-kicker landing-kicker--light">{{ __('landing.cta.eyebrow') }}</p>
                <h2 class="mt-3 text-[28px] sm:text-[36px] font-semibold tracking-[-0.03em] text-white leading-tight text-balance">{{ __('landing.cta.title') }}</h2>
                <p class="mt-3 max-w-xl text-[14px] leading-relaxed text-white/70">{{ __('landing.cta.subtitle') }}</p>
            </div>
            <div class="flex shrink-0 flex-col gap-3 sm:flex-row">
                <a href="{{ route('user.register') }}" class="btn btn-lg bg-white text-[#15345B] shadow-[0_16px_32px_-20px_rgba(0,0,0,0.65)] hover:bg-[#F1F5F9]"><x-icon name="hand-heart" :size="18" /> {{ __('landing.cta.register') }}</a>
                <a href="{{ route('user.login') }}" class="btn btn-lg border border-white/25 text-white hover:bg-white/10"><x-icon name="log-in" :size="18" /> {{ __('landing.cta.login') }}</a>
            </div>
        </div>
    </section>

    </main>

    {{-- FOOTER --}}
    <footer id="hubungi" class="landing-footer border-t border-[#E2E8F0] bg-white">
        <div class="max-w-7xl mx-auto px-5 md:px-8 py-12">
            <div class="grid md:grid-cols-4 gap-8">
                <div class="md:col-span-2">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-[8px] border border-[#E2E8F0] bg-white flex items-center justify-center overflow-hidden">
                            <img src="{{ asset('images/MAIJ.PNG') }}" alt="MAIJ" class="w-full h-full object-contain p-0.5">
                        </div>
                        <div class="leading-none">
                            <p class="text-[14px] font-semibold text-[#1F2937]">J-ZAKAT</p>
                            <p class="text-[9.5px] text-[#5B6B7F] mt-1 tracking-[0.12em] uppercase">{{ __('landing.footer.tagline') }}</p>
                        </div>
                    </div>
                    <p class="mt-4 text-[13px] leading-relaxed text-[#5B6B7F] max-w-md">{{ __('landing.footer.description') }}</p>
                    <div class="mt-5 flex items-start gap-2.5 text-[12.5px] text-[#5B6B7F]">
                        <x-icon name="map-pin" :size="16" class="text-[#245B91] shrink-0 mt-0.5" />
                        <span>{!! __('landing.footer.address') !!}</span>
                    </div>
                    <div class="mt-2 flex items-center gap-2.5 text-[12.5px] text-[#5B6B7F]">
                        <x-icon name="phone" :size="15" class="text-[#245B91]" />
                        <span>{{ __('landing.footer.phone') }}</span>
                    </div>
                </div>

                <div>
                    <h3 class="text-[11px] font-semibold uppercase tracking-[0.1em] text-[#5B6B7F] mb-3">{{ __('landing.footer.quick_links') }}</h3>
                    <ul class="space-y-2 text-[13px]">
                        <li><a href="#ciri" class="text-[#5B6B7F] hover:text-[#15345B]">{{ __('landing.footer.services') }}</a></li>
                        <li><a href="#bantuan" class="text-[#5B6B7F] hover:text-[#15345B]">{{ __('landing.footer.assistance') }}</a></li>
                        <li><a href="#cara" class="text-[#5B6B7F] hover:text-[#15345B]">{{ __('landing.footer.how') }}</a></li>
                        <li><a href="#faq" class="text-[#5B6B7F] hover:text-[#15345B]">{{ __('landing.footer.faq') }}</a></li>
                        <li><a href="{{ route('user.hadkifayah') }}" class="text-[#5B6B7F] hover:text-[#15345B]">{{ __('landing.footer.calculate') }}</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-[11px] font-semibold uppercase tracking-[0.1em] text-[#5B6B7F] mb-3">{{ __('landing.footer.account') }}</h3>
                    <ul class="space-y-2 text-[13px]">
                        <li><a href="{{ route('user.register') }}" class="text-[#5B6B7F] hover:text-[#15345B]">{{ __('landing.footer.register') }}</a></li>
                        <li><a href="{{ route('user.login') }}" class="text-[#5B6B7F] hover:text-[#15345B]">{{ __('landing.footer.portal_login') }}</a></li>
                        <li><a href="{{ route('login') }}" class="text-[#5B6B7F] hover:text-[#15345B]">{{ __('landing.footer.admin_login') }}</a></li>
                    </ul>
                </div>
            </div>

            <div class="mt-8 pt-5 border-t border-[#E2E8F0] flex flex-col sm:flex-row items-center justify-between gap-3 text-[11.5px] text-[#5B6B7F]">
                <p>{{ __('landing.footer.copyright', ['year' => date('Y')]) }}</p>
                <div class="flex items-center gap-4">
                    <a href="#" class="hover:text-[#15345B]">{{ __('landing.footer.privacy') }}</a>
                    <a href="#" class="hover:text-[#15345B]">{{ __('landing.footer.terms') }}</a>
                    <a href="#" class="hover:text-[#15345B]">{{ __('landing.footer.about') }}</a>
                </div>
            </div>
        </div>
    </footer>
</div>

</body>
</html>
