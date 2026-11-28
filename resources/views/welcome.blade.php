@php
    $heroDescriptionHtml = \Illuminate\Support\Str::replace(
        '{program_count}',
        '<strong class="text-[#001026] dark:text-white tabular-nums">' . e((string) $stats['programs_count']) . '</strong>',
        e($settings->hero_description)
    );

    $scheduleCounts = [
        'all' => $upcomingSchedules->count(),
        \App\Enums\SessionType::Teori->value => $upcomingSchedules->where('session_type', \App\Enums\SessionType::Teori)->count(),
        \App\Enums\SessionType::Praktik->value => $upcomingSchedules->where('session_type', \App\Enums\SessionType::Praktik)->count(),
        \App\Enums\SessionType::Evaluasi->value => $upcomingSchedules->where('session_type', \App\Enums\SessionType::Evaluasi)->count(),
        \App\Enums\SessionType::UjianAkhir->value => $upcomingSchedules->where('session_type', \App\Enums\SessionType::UjianAkhir)->count(),
    ];

    $certificationSteps = $settings->getResolvedCertificationSteps();
@endphp
<!DOCTYPE html>
<html lang="id" x-data="{
    darkMode: document.documentElement.classList.contains('dark'),
    mobileMenuOpen: false,
    searchQuery: '',
    selectedCategory: 'all',
    catalogPrograms: @js($programs->map(fn ($p) => ['code' => $p->code, 'name' => $p->name, 'stcw' => $p->stcw_reference, 'category' => $p->category ?? ''])->values()->all()),
    scheduleFilter: 'all',
    scheduleCounts: @js($scheduleCounts),
    witaTime: '',
    witaDate: '',
    get hasMatchingPrograms() {
        return this.catalogPrograms.some(p => this.matchesProgram(p.code, p.name, p.stcw, p.category));
    },
    toggleTheme() {
        this.darkMode = !this.darkMode;
        document.documentElement.classList.toggle('dark', this.darkMode);
        try {
            localStorage.setItem('lentera_theme', this.darkMode ? 'dark' : 'light');
        } catch (e) {}
    },
    updateWitaClock() {
        const now = new Date();
        try {
            this.witaTime = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Makassar',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false
            }).format(now).replace(/\./g, ':');
            this.witaDate = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Makassar',
                weekday: 'long',
                day: '2-digit',
                month: 'short',
                year: 'numeric'
            }).format(now);
        } catch (e) {
            this.witaTime = now.toTimeString().slice(0, 8);
        }
    },
    matchesProgram(code, name, stcw, category) {
        const catMatch = this.selectedCategory === 'all' || category === this.selectedCategory;
        if (!catMatch) return false;
        const q = this.searchQuery.trim().toLowerCase();
        if (q === '') return true;
        return (code + ' ' + name + ' ' + stcw + ' ' + category).toLowerCase().includes(q);
    },
    matchesSchedule(sessionType) {
        return this.scheduleFilter === 'all' || sessionType === this.scheduleFilter;
    },
    init() {
        this.updateWitaClock();
        setInterval(() => this.updateWitaClock(), 1000);
    }
}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $settings->site_title }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo2-light-fav.png') }}" media="(prefers-color-scheme: light)">
    <link rel="icon" type="image/png" href="{{ asset('images/logo2-dark-fav.png') }}" media="(prefers-color-scheme: dark)">

    <script>
        (function () {
            try {
                const saved = localStorage.getItem('lentera_theme');
                const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                const isDark = saved ? saved === 'dark' : prefersDark;
                if (isDark) {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
            } catch (e) {}
        })();
    </script>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|plus-jakarta-sans:500,600,700,800&display=swap" rel="stylesheet" />

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        html {
            scroll-behavior: smooth;
        }
    </style>
</head>
<body class="bg-[#F8F9FF] text-[#0B1C30] dark:bg-[#071426] dark:text-[#D6E3FC] font-sans transition-colors duration-200 antialiased min-h-screen flex flex-col selection:bg-[#395F95]/20 dark:selection:bg-[#FFC665]/20 dark:selection:text-[#FFC665]">

    {{-- Fixed / Sticky Maritime Header (64px) --}}
    <header class="sticky top-0 z-40 h-16 bg-white/95 dark:bg-[#0B1A2E]/95 backdrop-blur-md border-b border-[#DCE9FF] dark:border-[#1E3555] shadow-[0_1px_8px_rgba(0,0,0,0.06)] dark:shadow-lg dark:shadow-black/30 transition-colors">
        <div class="max-w-7xl mx-auto h-full px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
            {{-- Brand Identity --}}
            <a href="#beranda" class="flex items-center gap-3 group shrink-0">
                <img
                    src="{{ asset('images/logo2-light.png') }}"
                    alt="LENTERA Barombong — Politeknik Pelayaran Barombong"
                    class="h-10 sm:h-11 w-auto object-contain block dark:hidden transition-transform group-hover:scale-[1.02]"
                >
                <img
                    src="{{ asset('images/logo2-dark.png') }}"
                    alt="LENTERA Barombong — Politeknik Pelayaran Barombong"
                    class="h-10 sm:h-11 w-auto object-contain hidden dark:block transition-transform group-hover:scale-[1.02] drop-shadow"
                >
            </a>

            {{-- Desktop Navigation --}}
            <nav class="hidden md:flex items-center gap-1.5 text-sm font-semibold">
                <a href="#beranda" class="px-3.5 py-1.5 rounded-lg bg-[#EFF4FF] text-[#001026] shadow-sm dark:bg-[#FFC665]/15 dark:text-[#FFC665] dark:border dark:border-[#FFC665]/30 dark:shadow-inner transition-colors">
                    Beranda
                </a>
                <a href="#portals" class="px-3.5 py-1.5 rounded-lg text-[#44474E] hover:text-[#001026] hover:bg-[#EFF4FF] dark:text-[#94B8E8] dark:hover:text-white dark:hover:bg-[#132032] transition-colors">
                    Portal Layanan
                </a>
                <a href="#katalog" class="px-3.5 py-1.5 rounded-lg text-[#44474E] hover:text-[#001026] hover:bg-[#EFF4FF] dark:text-[#94B8E8] dark:hover:text-white dark:hover:bg-[#132032] transition-colors">
                    Program Diklat
                </a>
                <a href="#jadwal" class="px-3.5 py-1.5 rounded-lg text-[#44474E] hover:text-[#001026] hover:bg-[#EFF4FF] dark:text-[#94B8E8] dark:hover:text-white dark:hover:bg-[#132032] transition-colors">
                    Jadwal &amp; Kalender
                </a>
            </nav>

            {{-- Right Utility Actions --}}
            <div class="flex items-center gap-2">
                {{-- Light/Dark Mode Toggle --}}
                <button
                    @click="toggleTheme()"
                    type="button"
                    aria-label="Ganti Tema Terang atau Gelap"
                    title="Ganti Tema Tampilan (Terang / Gelap)"
                    class="inline-flex items-center justify-center p-2 rounded-lg border border-[#DCE9FF] dark:border-[#1E3555] bg-[#EFF4FF] dark:bg-[#071426] text-[#0B2545] dark:text-[#FFC665] hover:bg-[#DCE9FF] dark:hover:bg-[#132032] transition-colors cursor-pointer"
                >
                    <svg x-show="!darkMode" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                    </svg>
                    <svg x-show="darkMode" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </button>

                {{-- Language Indicator Pill (Stitch Pattern) --}}
                <div class="hidden sm:flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#EFF4FF] dark:bg-[#071426] border border-[#DCE9FF] dark:border-[#1E3555] text-[#395F95] dark:text-[#A5C9FA] text-[11px] font-bold">
                    <svg class="w-3.5 h-3.5 text-[#395F95] dark:text-[#FFC665]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582m15.686 0A11.953 11.953 0 0 1 12 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0 1 21 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0 1 12 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 0 1 3 12c0-1.605.42-3.113 1.157-4.418" />
                    </svg>
                    <span>ID</span>
                </div>

                <div class="h-5 w-px bg-[#DCE9FF] dark:bg-[#1E3555] hidden sm:block"></div>

                @auth
                    <a
                        href="{{ auth()->user()->getPanelUrl() }}"
                        class="hidden sm:inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-bold text-white bg-[#0B2545] hover:bg-[#134074] dark:bg-[#FFC665] dark:text-[#432C00] dark:hover:bg-[#FABC4D] transition-colors shadow-sm"
                    >
                        <span>Panel {{ auth()->user()->name }}</span>
                        <span>&rarr;</span>
                    </a>
                @else
                    <a
                        href="/taruna/login"
                        class="hidden sm:inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-bold text-white bg-[#0B2545] hover:bg-[#134074] dark:bg-[#FFC665] dark:text-[#432C00] dark:hover:bg-[#FABC4D] transition-colors shadow-sm"
                    >
                        <span>{{ $settings->hero_cta_primary_label }}</span>
                        <span>&rarr;</span>
                    </a>
                @endauth

                {{-- Mobile Menu Toggle --}}
                <button
                    @click="mobileMenuOpen = !mobileMenuOpen"
                    type="button"
                    aria-label="Buka Menu Navigasi"
                    class="md:hidden p-2 rounded-lg border border-[#DCE9FF] dark:border-[#1E3555] text-[#0B2545] dark:text-[#D6E3FC] hover:bg-[#EFF4FF] dark:hover:bg-[#132032] transition-colors"
                >
                    <svg x-show="!mobileMenuOpen" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <svg x-show="mobileMenuOpen" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Mobile Navigation Drawer --}}
        <div
            x-show="mobileMenuOpen"
            x-cloak
            x-transition
            class="md:hidden border-t border-[#DCE9FF] dark:border-[#1E3555] bg-white dark:bg-[#0B1A2E] px-4 py-4 space-y-3 shadow-lg"
        >
            <nav class="flex flex-col space-y-1.5 text-sm font-semibold text-[#0B1C30] dark:text-[#D6E3FC]">
                <a @click="mobileMenuOpen = false" href="#beranda" class="px-3 py-2 rounded-lg hover:bg-[#EFF4FF] dark:hover:bg-[#132032]">Beranda</a>
                <a @click="mobileMenuOpen = false" href="#portals" class="px-3 py-2 rounded-lg hover:bg-[#EFF4FF] dark:hover:bg-[#132032]">Portal Layanan</a>
                <a @click="mobileMenuOpen = false" href="#katalog" class="px-3 py-2 rounded-lg hover:bg-[#EFF4FF] dark:hover:bg-[#132032]">Katalog {{ $stats['programs_count'] }} DKP</a>
                <a @click="mobileMenuOpen = false" href="#jadwal" class="px-3 py-2 rounded-lg hover:bg-[#EFF4FF] dark:hover:bg-[#132032]">Jadwal Diklat (WITA)</a>
            </nav>
            <div class="pt-2 border-t border-[#DCE9FF] dark:border-[#1E3555]">
                @auth
                    <a href="{{ auth()->user()->getPanelUrl() }}" class="w-full py-2.5 px-4 rounded-lg text-xs font-bold text-white bg-[#134074] dark:bg-[#FFC665] dark:text-[#432C00] flex items-center justify-center">
                        Masuk ke Panel Saya ({{ auth()->user()->name }}) &rarr;
                    </a>
                @else
                    <a href="/taruna/login" class="w-full py-2.5 px-4 rounded-lg text-xs font-bold text-white bg-[#0B2545] dark:bg-[#FFC665] dark:text-[#432C00] flex items-center justify-center">
                        {{ $settings->hero_cta_primary_label }}
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main class="w-full flex-1 flex flex-col">
        {{-- 1. Minimalist Regulatory Announcement Bar --}}
        @if ($settings->announcement_enabled)
            <section class="w-full bg-[#001026] dark:bg-[#030C18] border-b border-[#1E3555]/80 text-white py-2.5 px-4 sm:px-6 lg:px-8">
                <div class="max-w-7xl mx-auto flex flex-col md:flex-row items-center justify-between gap-2 text-center md:text-left">
                    <div class="flex items-center gap-2.5 justify-center md:justify-start">
                        <span class="relative flex h-2 w-2 shrink-0">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#EEC14B] dark:bg-[#FFC665] opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-[#EEC14B] dark:bg-[#FFC665]"></span>
                        </span>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#FFDF98] dark:text-[#FFC665]">
                            {{ $settings->announcement_badge }}
                        </span>
                        <span class="hidden md:inline text-[#74777F] dark:text-[#1E3555]">|</span>
                        <p class="text-xs font-medium text-[#EAF1FF] dark:text-[#D6E3FC] leading-snug">
                            {{ $settings->announcement_text }}
                        </p>
                    </div>
                    <a href="{{ $settings->announcement_cta_url }}" class="shrink-0 inline-flex items-center gap-1 text-[11px] font-bold text-[#FFDF98] dark:text-[#FFC665] hover:text-white transition-colors underline-offset-4 hover:underline">
                        <span>{{ $settings->announcement_cta_label }}</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            </section>
        @endif

        {{-- 2. Hero Section: Stitch Ken Burns Maritime Modernism (Light & Dark Abyss) --}}
        <section id="beranda" class="relative w-full bg-[#F8F9FF] dark:bg-[#071426] pt-12 pb-16 sm:pt-14 sm:pb-20 border-b border-[#DCE9FF] dark:border-[#132032] overflow-hidden">
            {{-- Animated Ken Burns Maritime Backdrop (Poltekpel Barombong Campus Aerial — Light & Dark) --}}
            <div class="absolute inset-0 pointer-events-none z-0 overflow-hidden">
                <img
                    src="{{ $settings->getHeroBackgroundUrl() }}"
                    alt="Panorama Kampus Politeknik Pelayaran Barombong dan Perairan Pesisir"
                    class="w-full h-full object-cover object-center animate-kenburns"
                >

                {{-- Light Mode Azure Scrim (Stitch Exact Gradient) --}}
                <div
                    class="block dark:hidden absolute inset-0"
                    style="background: linear-gradient(to right, rgba(248, 249, 255, 0.88) 0%, rgba(248, 249, 255, 0.55) 45%, rgba(248, 249, 255, 0.15) 100%);"
                ></div>

                {{-- Dark Mode Oceanic Abyss Scrims (Stitch Exact Gradients) --}}
                <div class="hidden dark:block absolute inset-0 bg-gradient-to-r from-[#071426]/75 via-[#071426]/50 to-[#071426]/25"></div>
                <div class="hidden dark:block absolute inset-0 bg-gradient-to-t from-[#071426]/90 via-[#071426]/40 to-[#071426]/20"></div>
                <div class="hidden dark:block absolute inset-x-0 bottom-0 h-40 bg-gradient-to-t from-[#071426] via-[#071426]/90 to-transparent"></div>
            </div>

            {{-- Subtle Ambient Glows --}}
            <div class="absolute -right-24 -top-24 w-96 h-96 rounded-full bg-[#DCE9FF]/40 dark:bg-[#214872]/20 blur-3xl pointer-events-none z-[1]"></div>
            <div class="absolute left-1/4 bottom-0 w-80 h-80 rounded-full bg-[#D3E4FE]/30 dark:bg-[#FFC665]/10 blur-3xl pointer-events-none z-[1]"></div>

            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                    {{-- Left Column: Editorial Display, CTA, 4 Dynamic KPI Cards --}}
                    <div class="lg:col-span-7 flex flex-col items-start">
                        <div class="flex flex-wrap items-center gap-2 mb-5">
                            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#E5EEFF]/95 dark:bg-[#0E223D]/95 border border-[#DCE9FF] dark:border-[#1E3555] shadow-sm backdrop-blur-sm">
                                <svg class="w-4 h-4 text-[#AE860D] dark:text-[#FFC665] shrink-0" fill="currentColor" viewBox="0 0 24 24">
                                    <path fill-rule="evenodd" d="M8.603 3.799A4.49 4.49 0 0 1 12 2.25c1.357 0 2.573.6 3.397 1.549a4.49 4.49 0 0 1 3.498 1.307 4.491 4.491 0 0 1 1.307 3.497A4.49 4.49 0 0 1 21.75 12a4.49 4.49 0 0 1-1.549 3.397 4.491 4.491 0 0 1-1.307 3.497 4.491 4.491 0 0 1-3.497 1.307A4.49 4.49 0 0 1 12 21.75a4.49 4.49 0 0 1-3.397-1.549 4.49 4.49 0 0 1-3.498-1.306 4.491 4.491 0 0 1-1.307-3.498A4.49 4.49 0 0 1 2.25 12c0-1.357.6-2.573 1.549-3.397a4.49 4.49 0 0 1 1.307-3.497 4.49 4.49 0 0 1 3.497-1.307Zm7.007 6.387a.75.75 0 1 0-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 0 0-1.06 1.06l2.25 2.25a.75.75 0 0 0 1.14-.094l3.75-5.25Z" clip-rule="evenodd" />
                                </svg>
                                <span class="text-[11px] font-bold uppercase tracking-wider text-[#001026] dark:text-[#FFC665]">
                                    {{ $settings->hero_badge_text }}
                                </span>
                            </div>
                        </div>

                        <h1 class="font-display text-4xl sm:text-5xl font-bold tracking-tight text-[#001026] dark:text-white leading-[1.15] mb-5">
                            {{ $settings->hero_title_prefix }}
                            <span class="text-[#395F95] dark:text-[#FFC665] font-extrabold dark:drop-shadow-[0_0_24px_rgba(255,198,101,0.25)]">
                                {{ $settings->hero_title_highlight }}
                            </span>
                            {{ $settings->hero_title_suffix }}
                        </h1>

                        <p class="text-base sm:text-lg text-[#44474E] dark:text-[#D6E3FC]/90 leading-relaxed max-w-2xl mb-8">
                            {!! $heroDescriptionHtml !!}
                        </p>

                        <div class="flex flex-wrap items-center gap-3.5 mb-9">
                            @auth
                                <a href="{{ auth()->user()->getPanelUrl() }}" class="inline-flex items-center justify-center gap-2 bg-[#001026] hover:bg-[#395F95] dark:bg-[#FFC665] dark:text-[#432C00] dark:hover:bg-[#FABC4D] text-white px-6 py-3 rounded-lg shadow-sm dark:shadow-lg dark:shadow-[#FFC665]/20 font-bold text-sm transition-all group">
                                    <svg class="w-5 h-5 group-hover:rotate-6 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342" />
                                    </svg>
                                    <span>Akses Ruang Belajar LMS</span>
                                    <span>&rarr;</span>
                                </a>
                            @else
                                <a href="/taruna/login" class="inline-flex items-center justify-center gap-2 bg-[#001026] hover:bg-[#395F95] dark:bg-[#FFC665] dark:text-[#432C00] dark:hover:bg-[#FABC4D] text-white px-6 py-3 rounded-lg shadow-sm dark:shadow-lg dark:shadow-[#FFC665]/20 font-bold text-sm transition-all group">
                                    <svg class="w-5 h-5 group-hover:rotate-6 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342" />
                                    </svg>
                                    <span>{{ $settings->hero_cta_primary_label }}</span>
                                    <span>&rarr;</span>
                                </a>
                            @endauth
                            <a href="#jadwal" class="inline-flex items-center justify-center gap-2 bg-[#E5EEFF]/95 hover:bg-[#DCE9FF] text-[#001026] dark:bg-[#0E223D]/85 dark:hover:bg-[#132032] dark:text-white border border-[#DCE9FF] dark:border-[#1E3555] px-6 py-3 rounded-lg font-semibold text-sm transition-all shadow-sm backdrop-blur-sm">
                                <svg class="w-4 h-4 text-[#395F95] dark:text-[#A5C9FA]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                </svg>
                                <span>{{ $settings->hero_cta_secondary_label }}</span>
                            </a>
                        </div>

                        {{-- 4 Dynamic KPI Cards (Database-driven) --}}
                        <div class="w-full grid grid-cols-2 sm:grid-cols-4 gap-3.5">
                            <div class="bg-white/90 dark:bg-[#0B1A2E]/95 border border-[#DCE9FF] dark:border-[#1E3555] rounded-xl p-3.5 shadow-sm backdrop-blur-sm">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-[#395F95] dark:text-[#FFC665]">Kurikulum IMO</div>
                                <div class="font-display text-2xl font-bold text-[#001026] dark:text-white tabular-nums mt-0.5">{{ $stats['programs_count'] }}</div>
                                <div class="text-xs text-[#44474E] dark:text-[#94B8E8] leading-tight mt-0.5">Program DKP Aktif</div>
                            </div>
                            <div class="bg-white/90 dark:bg-[#0B1A2E]/95 border border-[#DCE9FF] dark:border-[#1E3555] rounded-xl p-3.5 shadow-sm backdrop-blur-sm">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-[#395F95] dark:text-[#A5C9FA]">Fasilitas Aktif</div>
                                <div class="font-display text-2xl font-bold text-[#001026] dark:text-white tabular-nums mt-0.5">{{ $stats['facilities_count'] }}</div>
                                <div class="text-xs text-[#44474E] dark:text-[#94B8E8] leading-tight mt-0.5">Kelas &amp; Simulator</div>
                            </div>
                            <div class="bg-white/90 dark:bg-[#0B1A2E]/95 border border-[#DCE9FF] dark:border-[#1E3555] rounded-xl p-3.5 shadow-sm backdrop-blur-sm">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-[#395F95] dark:text-[#59E8AB]">Angkatan Diklat</div>
                                <div class="font-display text-2xl font-bold text-[#001026] dark:text-white tabular-nums mt-0.5">{{ $stats['active_cohorts_count'] }}</div>
                                <div class="text-xs text-[#44474E] dark:text-[#94B8E8] leading-tight mt-0.5">Gelombang Berjalan</div>
                            </div>
                            <div class="bg-white/90 dark:bg-[#0B1A2E]/95 border border-[#DCE9FF] dark:border-[#1E3555] rounded-xl p-3.5 shadow-sm backdrop-blur-sm">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-[#395F95] dark:text-[#FFC665]">Peserta &amp; Mapel</div>
                                <div class="font-display text-2xl font-bold text-emerald-700 dark:text-[#59E8AB] tabular-nums mt-0.5">{{ $stats['tarunas_count'] }}</div>
                                <div class="text-xs text-[#44474E] dark:text-[#94B8E8] leading-tight mt-0.5">{{ $stats['courses_count'] }} Mata Pelajaran</div>
                            </div>
                        </div>
                    </div>

                    {{-- Right Column: Stitch Featured Simulator Photo Card & Live WITA Telemetry --}}
                    <div class="lg:col-span-5">
                        <div class="w-full relative bg-white/95 dark:bg-[#0B1A2E]/95 border border-[#DCE9FF] dark:border-[#1E3555] rounded-xl p-3.5 sm:p-4 shadow-xl dark:shadow-2xl dark:shadow-black/50 backdrop-blur-md space-y-3">
                            {{-- Card Header Strip --}}
                            <div class="flex items-center justify-between pb-2.5 border-b border-[#DCE9FF] dark:border-[#1E3555]">
                                <div class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-[#001026] dark:text-[#FFC665]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342" />
                                    </svg>
                                    <span class="text-[11px] font-bold tracking-wider uppercase text-[#001026] dark:text-white">
                                        {{ $settings->hero_card_header }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-1.5 px-2.5 py-0.5 rounded text-[11px] font-mono bg-[#EFF4FF] dark:bg-[#030C18] border border-[#DCE9FF] dark:border-[#1E3555] text-[#395F95] dark:text-[#FFC665] font-bold tabular-nums">
                                    <span class="relative flex h-1.5 w-1.5">
                                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                        <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-emerald-500"></span>
                                    </span>
                                    <span>WITA <span x-text="witaTime || '09:00:00'"></span></span>
                                </div>
                            </div>

                            {{-- Featured Simulator Portrait Card --}}
                            <div class="relative w-full h-72 sm:h-80 rounded-lg overflow-hidden border border-[#DCE9FF] dark:border-[#1E3555] bg-[#001026] dark:bg-[#030C18] group">
                                <img
                                    src="{{ $settings->getHeroCardImageUrl() }}"
                                    alt="{{ $settings->hero_card_title }}"
                                    class="w-full h-full object-cover object-center transition-transform duration-700 group-hover:scale-105"
                                >
                                <div class="absolute inset-0 bg-gradient-to-t from-[#001026]/90 via-[#001026]/30 to-transparent dark:from-[#030C18] dark:via-[#030C18]/40 dark:to-transparent pointer-events-none"></div>

                                <div class="absolute top-3 left-3 right-3 flex items-center justify-between gap-2 z-10 pointer-events-none">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-[#001026]/80 dark:bg-[#030C18]/85 text-[#EAF1FF] border border-white/15 backdrop-blur-sm" x-text="witaDate || 'Asia/Makassar (UTC+8)'"></span>
                                </div>

                                <div class="absolute bottom-0 left-0 right-0 p-4 flex flex-col items-start gap-1 z-10 pointer-events-none">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-[#FFDF98] text-[#251A00] dark:bg-[#FFC665] dark:text-[#432C00] shadow-sm mb-0.5">
                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 24 24">
                                            <path fill-rule="evenodd" d="M8.603 3.799A4.49 4.49 0 0 1 12 2.25c1.357 0 2.573.6 3.397 1.549a4.49 4.49 0 0 1 3.498 1.307 4.491 4.491 0 0 1 1.307 3.497A4.49 4.49 0 0 1 21.75 12a4.49 4.49 0 0 1-1.549 3.397 4.491 4.491 0 0 1-1.307 3.497 4.491 4.491 0 0 1-3.497 1.307A4.49 4.49 0 0 1 12 21.75a4.49 4.49 0 0 1-3.397-1.549 4.49 4.49 0 0 1-3.498-1.306 4.491 4.491 0 0 1-1.307-3.498A4.49 4.49 0 0 1 2.25 12c0-1.357.6-2.573 1.549-3.397a4.49 4.49 0 0 1 1.307-3.497 4.49 4.49 0 0 1 3.497-1.307Zm7.007 6.387a.75.75 0 1 0-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 0 0-1.06 1.06l2.25 2.25a.75.75 0 0 0 1.14-.094l3.75-5.25Z" clip-rule="evenodd" />
                                        </svg>
                                        <span>{{ $settings->hero_card_badge }}</span>
                                    </span>
                                    <h3 class="font-display text-base sm:text-lg font-bold text-white leading-snug drop-shadow-md">
                                        {{ $settings->hero_card_title }}
                                    </h3>
                                    <p class="text-[11px] font-medium text-[#EAF1FF]/90 dark:text-[#94B8E8] drop-shadow-sm">
                                        {{ $settings->hero_card_subtitle }}
                                    </p>
                                </div>
                            </div>

                            {{-- Active Cohorts Strip --}}
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-wider text-[#44474E] dark:text-[#94B8E8]">
                                    <span>Angkatan Diklat Aktif ({{ $stats['active_cohorts_count'] }})</span>
                                    <span class="text-[#395F95] dark:text-[#FFC665]">Asia/Makassar</span>
                                </div>
                                @forelse ($activeCohorts as $cohort)
                                    <div class="rounded-lg bg-[#EFF4FF] dark:bg-[#071426] border border-[#DCE9FF] dark:border-[#1E3555] px-3 py-2 flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-[#DCE9FF] text-[#001026] dark:bg-[#132032] dark:text-[#FFC665]">
                                                    {{ $cohort->trainingProgram?->code ?? 'DKP' }}
                                                </span>
                                                <span class="text-xs font-bold text-[#001026] dark:text-white truncate">{{ $cohort->code }}</span>
                                                <span class="text-[10px] text-[#74777F] dark:text-[#94B8E8] tabular-nums shrink-0">
                                                    &bull; {{ $cohort->tarunas_count }} Taruna
                                                </span>
                                            </div>
                                            <div class="text-[11px] text-[#44474E] dark:text-[#94B8E8] truncate mt-0.5">
                                                {{ $cohort->name }}
                                                @if ($cohort->tanggal_mulai && $cohort->tanggal_selesai)
                                                    ({{ $cohort->tanggal_mulai->format('d M') }} &ndash; {{ $cohort->tanggal_selesai->format('d M Y') }})
                                                @endif
                                            </div>
                                        </div>
                                        <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $cohort->status === \App\Enums\CohortStatus::Berjalan ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-400 dark:border-emerald-500/30' : 'bg-[#DCE9FF] text-[#395F95] dark:bg-[#214872]/50 dark:text-[#A5C9FA]' }}">
                                            {{ $cohort->status?->getLabel() ?? 'Aktif' }}
                                        </span>
                                    </div>
                                @empty
                                    <div class="rounded-lg bg-[#EFF4FF] dark:bg-[#071426] border border-[#DCE9FF] dark:border-[#1E3555] px-3 py-2 text-xs text-[#44474E] dark:text-[#94B8E8]">
                                        Siap melayani kalender angkatan DKP Non-Revalidasi.
                                    </div>
                                @endforelse
                            </div>

                            {{-- Server SimDiklat Status Strip --}}
                            <div class="bg-[#EFF4FF] dark:bg-[#071426] border border-[#DCE9FF] dark:border-[#1E3555] rounded-lg p-3 flex items-center justify-between shadow-sm">
                                <div class="flex items-center gap-2.5">
                                    <svg class="w-5 h-5 text-[#395F95] dark:text-[#A5C9FA] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.288 15.038a5.25 5.25 0 0 1 7.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0M12.53 18.22l-.53.53-.53-.53a.75.75 0 0 1 1.06 0Z" />
                                    </svg>
                                    <div>
                                        <div class="text-xs font-bold text-[#001026] dark:text-white leading-tight">{{ $settings->hero_server_title }}</div>
                                        <div class="text-[11px] text-[#44474E] dark:text-[#94B8E8] leading-tight">{{ $settings->hero_server_subtitle }}</div>
                                    </div>
                                </div>
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#DCE9FF] text-[#001026] dark:bg-emerald-500/10 dark:text-emerald-400 border border-[#C4C6CF]/40 dark:border-emerald-500/30">
                                    <span class="w-2 h-2 rounded-full bg-[#395F95] dark:bg-emerald-400 animate-pulse"></span>
                                    <span>ONLINE</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 3. Multi-Role Portal Access Cards --}}
        <section id="portals" class="py-14 sm:py-16 bg-[#EFF4FF] dark:bg-[#0B1A2E] border-b border-[#DCE9FF] dark:border-[#132032]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-2xl mx-auto mb-10">
                    <span class="text-xs font-bold text-[#395F95] dark:text-[#FFC665] uppercase tracking-widest">{{ $settings->portals_eyebrow }}</span>
                    <h2 class="font-display text-2xl sm:text-3xl font-bold text-[#001026] dark:text-white mt-1.5">
                        {{ $settings->portals_title }}
                    </h2>
                    <p class="text-sm text-[#44474E] dark:text-[#94B8E8] mt-1.5">
                        {{ $settings->portals_subtitle }}
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    {{-- Portal Taruna --}}
                    <div class="rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] p-6 bg-white dark:bg-[#0E223D] hover:border-[#395F95] dark:hover:border-[#FFC665]/60 shadow-sm dark:shadow-lg dark:shadow-black/20 hover:shadow-md transition-all flex flex-col justify-between">
                        <div>
                            <div class="w-11 h-11 rounded-lg bg-[#134074] text-white flex items-center justify-center mb-4 shadow-sm">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342" />
                                </svg>
                            </div>
                            <h3 class="font-display text-lg font-bold text-[#001026] dark:text-white">Portal Taruna / Catar(i)</h3>
                            <p class="text-xs text-[#44474E] dark:text-[#94B8E8] mt-2 leading-relaxed">
                                Akses materi pembelajaran interaktif, galeri ilustrasi teknis pelaut, kuis CBT bertahap, unggah laporan praktik mandiri, dan cetak transkrip resmi.
                            </p>
                            <ul class="mt-4 pt-3.5 border-t border-[#E5EEFF] dark:border-[#1E3555] text-xs text-[#44474E] dark:text-[#D6E3FC] space-y-1.5">
                                <li class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-[#395F95] dark:bg-[#A5C9FA]"></span>Autentikasi NIT / Email Terdaftar</li>
                                <li class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-[#395F95] dark:bg-[#A5C9FA]"></span>Buka Modul Otomatis (WITA)</li>
                            </ul>
                        </div>
                        <div class="mt-6">
                            <a href="/taruna" class="w-full py-2.5 px-4 rounded-lg text-xs font-bold text-white bg-[#134074] hover:bg-[#0B2545] dark:bg-[#214872] dark:hover:bg-[#395F95] transition-colors flex items-center justify-center gap-2">
                                <span>Masuk Portal Taruna</span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                    </div>

                    {{-- Portal Dosen --}}
                    <div class="rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] p-6 bg-white dark:bg-[#0E223D] hover:border-[#395F95] dark:hover:border-[#FFC665]/60 shadow-sm dark:shadow-lg dark:shadow-black/20 hover:shadow-md transition-all flex flex-col justify-between">
                        <div>
                            <div class="w-11 h-11 rounded-lg bg-[#0B2545] dark:bg-[#071426] text-[#EEC14B] dark:text-[#FFC665] flex items-center justify-center mb-4 border border-[#C59B27]/30 shadow-sm">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.35 3.836c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m8.9-4.414c.376.023.75.05 1.124.08 1.131.094 1.976 1.057 1.976 2.192V16.5A2.25 2.25 0 0 1 18 18.75h-2.25" />
                                </svg>
                            </div>
                            <h3 class="font-display text-lg font-bold text-[#001026] dark:text-white">Portal Dosen / Instruktur</h3>
                            <p class="text-xs text-[#44474E] dark:text-[#94B8E8] mt-2 leading-relaxed">
                                Kelola mata pelajaran yang diampu, pantau jadwal mengajar simulator dan kelas teori (WITA), koreksi esai kuis, serta verifikasi laporan praktik taruna.
                            </p>
                            <ul class="mt-4 pt-3.5 border-t border-[#E5EEFF] dark:border-[#1E3555] text-xs text-[#44474E] dark:text-[#D6E3FC] space-y-1.5">
                                <li class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-[#C59B27] dark:bg-[#FFC665]"></span>Rubrik Asesor Praktik &amp; Esai</li>
                                <li class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-[#C59B27] dark:bg-[#FFC665]"></span>Jadwal Mengajar Simulator Pribadi</li>
                            </ul>
                        </div>
                        <div class="mt-6">
                            <a href="/dosen" class="w-full py-2.5 px-4 rounded-lg text-xs font-bold text-white bg-[#0B2545] hover:bg-[#134074] dark:bg-[#132032] dark:border dark:border-[#1E3555] dark:hover:bg-[#214872] transition-colors flex items-center justify-center gap-2">
                                <span>Masuk Portal Dosen</span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                    </div>

                    {{-- Portal Admin --}}
                    <div class="rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] p-6 bg-white dark:bg-[#0E223D] hover:border-[#C59B27] dark:hover:border-[#FFC665] shadow-sm dark:shadow-lg dark:shadow-black/20 hover:shadow-md transition-all flex flex-col justify-between">
                        <div>
                            <div class="w-11 h-11 rounded-lg bg-[#C59B27] dark:bg-[#FFC665] text-[#001026] dark:text-[#432C00] flex items-center justify-center mb-4 shadow-sm">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0 0 12 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18" />
                                </svg>
                            </div>
                            <h3 class="font-display text-lg font-bold text-[#001026] dark:text-white">Portal Admin &amp; Akademik</h3>
                            <p class="text-xs text-[#44474E] dark:text-[#94B8E8] mt-2 leading-relaxed">
                                Manajemen angkatan diklat (cohort), impor kalender Excel anti-bentrok, pengaturan hari libur kalender WITA, override pembukaan modul, dan audit trail.
                            </p>
                            <ul class="mt-4 pt-3.5 border-t border-[#E5EEFF] dark:border-[#1E3555] text-xs text-[#44474E] dark:text-[#D6E3FC] space-y-1.5">
                                <li class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Impor Kalender Diklat (.xlsx)</li>
                                <li class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Audit Trail &amp; Override Akses</li>
                            </ul>
                        </div>
                        <div class="mt-6">
                            <a href="/admin" class="w-full py-2.5 px-4 rounded-lg text-xs font-bold text-[#251A00] bg-[#EEC14B] hover:bg-[#C59B27] hover:text-white dark:bg-[#FFC665] dark:text-[#432C00] dark:hover:bg-[#FABC4D] transition-colors flex items-center justify-center gap-2">
                                <span>Masuk Portal Admin</span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 4. Interactive Program Catalog Grid (Stitch Light & Dark Card Aesthetic) --}}
        <section id="katalog" class="py-14 sm:py-16 bg-[#F8F9FF] dark:bg-[#071426] border-b border-[#DCE9FF] dark:border-[#132032]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-6">
                    <div>
                        <span class="text-xs font-bold text-[#395F95] dark:text-[#FFC665] uppercase tracking-widest">{{ $settings->catalog_eyebrow }}</span>
                        <h2 class="font-display text-2xl sm:text-3xl font-bold text-[#001026] dark:text-white mt-1">
                            {{ $stats['programs_count'] }} {{ $settings->catalog_title }}
                        </h2>
                        <p class="text-xs sm:text-sm text-[#44474E] dark:text-[#94B8E8] mt-1 max-w-2xl">
                            {{ $settings->catalog_subtitle }}
                        </p>
                    </div>

                    {{-- Search Input --}}
                    <div class="relative w-full md:w-72">
                        <svg class="w-4 h-4 text-[#74777F] dark:text-[#94B8E8] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                        <input
                            type="text"
                            x-model="searchQuery"
                            placeholder="Cari kode, nama, atau STCW..."
                            class="w-full text-xs rounded-lg border border-[#C4C6CF] dark:border-[#1E3555] bg-white dark:bg-[#0B1A2E] text-[#0B1C30] dark:text-[#D6E3FC] placeholder-[#74777F] dark:placeholder-[#94B8E8]/60 pl-9 pr-8 py-2.5 focus:outline-none focus:ring-2 focus:ring-[#395F95] dark:focus:ring-[#FFC665]"
                        />
                        <button
                            x-show="searchQuery !== ''"
                            x-cloak
                            @click="searchQuery = ''"
                            type="button"
                            aria-label="Hapus pencarian"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[#74777F] hover:text-[#0B1C30] dark:hover:text-white"
                        >
                            &times;
                        </button>
                    </div>
                </div>

                {{-- Category Filter Pills --}}
                <div class="flex flex-wrap items-center gap-2 mb-8">
                    <button
                        type="button"
                        @click="selectedCategory = 'all'"
                        :class="selectedCategory === 'all'
                            ? 'bg-[#001026] text-white dark:bg-[#FFC665] dark:text-[#432C00] border-transparent shadow-sm'
                            : 'bg-white dark:bg-[#0E223D] text-[#44474E] dark:text-[#94B8E8] border-[#DCE9FF] dark:border-[#1E3555] hover:border-[#395F95]'"
                        class="px-3.5 py-1.5 rounded-lg text-xs font-semibold border transition-colors cursor-pointer"
                    >
                        Semua ({{ $stats['programs_count'] }})
                    </button>
                    @foreach ($categories as $category)
                        <button
                            type="button"
                            @click="selectedCategory = @js($category)"
                            :class="selectedCategory === @js($category)
                                ? 'bg-[#001026] text-white dark:bg-[#FFC665] dark:text-[#432C00] border-transparent shadow-sm'
                                : 'bg-white dark:bg-[#0E223D] text-[#44474E] dark:text-[#94B8E8] border-[#DCE9FF] dark:border-[#1E3555] hover:border-[#395F95]'"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-semibold border transition-colors cursor-pointer"
                        >
                            {{ $category }}
                        </button>
                    @endforeach
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                    @foreach ($programs as $prog)
                        <div
                            x-show="matchesProgram(@js($prog->code), @js($prog->name), @js($prog->stcw_reference), @js($prog->category ?? ''))"
                            class="rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] bg-white dark:bg-[#0E223D] p-5 shadow-sm dark:shadow-lg dark:shadow-black/20 hover:shadow-md hover:border-[#395F95] dark:hover:border-[#FFC665]/50 transition-all flex flex-col justify-between"
                        >
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-3">
                                    <span class="px-2.5 py-0.5 rounded text-[11px] font-bold bg-[#DCE9FF] text-[#001026] dark:bg-[#132032] dark:border dark:border-[#1E3555] dark:text-[#FFC665]">
                                        {{ $prog->stcw_reference }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded text-[11px] font-mono font-bold text-[#395F95] dark:text-[#A5C9FA] bg-[#EFF4FF] dark:bg-[#071426] border border-[#DCE9FF]/60 dark:border-[#1E3555]">
                                        {{ $prog->code }}
                                    </span>
                                </div>

                                @if ($prog->imo_model_course)
                                    <div class="text-[11px] font-mono font-semibold text-[#AE860D] dark:text-[#FFC665] mb-1">
                                        {{ $prog->imo_model_course }}
                                    </div>
                                @endif

                                <h3 class="font-display text-base font-bold text-[#001026] dark:text-white leading-snug mb-2">
                                    {{ $prog->name }}
                                </h3>

                                @if ($prog->description)
                                    <p class="text-xs text-[#44474E] dark:text-[#94B8E8] line-clamp-2 leading-relaxed mb-4">
                                        {{ $prog->description }}
                                    </p>
                                @endif

                                {{-- Stitch Metadata Detail Box (Dynamic DB Counts) --}}
                                <div class="bg-[#EFF4FF] dark:bg-[#071426] border border-[#DCE9FF]/80 dark:border-[#1E3555] rounded-lg p-3 space-y-1.5 text-[11px]">
                                    <div class="flex justify-between items-center gap-2">
                                        <span class="text-[#44474E] dark:text-[#94B8E8]">Durasi Kurikulum:</span>
                                        <span class="font-bold text-[#001026] dark:text-white tabular-nums">{{ $prog->standard_days }} Hari</span>
                                    </div>
                                    <div class="flex justify-between items-center gap-2">
                                        <span class="text-[#44474E] dark:text-[#94B8E8]">Mata Pelajaran / Angkatan:</span>
                                        <span class="font-semibold text-[#001026] dark:text-white tabular-nums">{{ $prog->courses_count }} Mapel &bull; {{ $prog->active_cohorts_count }} Angkatan</span>
                                    </div>
                                    <div class="flex justify-between items-center gap-2">
                                        <span class="text-[#44474E] dark:text-[#94B8E8]">Kategori:</span>
                                        <span class="font-semibold text-[#395F95] dark:text-[#A5C9FA] truncate">{{ $prog->category ?? 'Diklat DKP' }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 pt-3 border-t border-[#E5EEFF] dark:border-[#1E3555] flex items-center justify-between text-xs">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-400 dark:border-emerald-500/30 inline-flex items-center gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <span>Aktif (Non-Revalidasi)</span>
                                </span>
                                <a href="/taruna" class="font-bold text-[11px] text-[#001026] hover:text-[#395F95] dark:text-[#FFC665] dark:hover:text-white inline-flex items-center gap-1 transition-colors">
                                    <span>Silabus</span>
                                    <span>&rsaquo;</span>
                                </a>
                            </div>
                        </div>
                    @endforeach

                    {{-- Empty Search / Filter State --}}
                    <div
                        x-show="!hasMatchingPrograms"
                        x-cloak
                        class="col-span-full py-12 px-6 text-center bg-white dark:bg-[#0E223D] rounded-xl border border-dashed border-[#DCE9FF] dark:border-[#1E3555]"
                    >
                        <svg class="w-10 h-10 mx-auto text-[#74777F] dark:text-[#94B8E8] mb-3" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                        <p class="text-sm font-bold text-[#001026] dark:text-white">Tidak ada program diklat yang cocok</p>
                        <p class="text-xs text-[#74777F] dark:text-[#94B8E8] mt-1">Coba sesuaikan kata kunci pencarian atau pilih kategori lain.</p>
                        <button
                            type="button"
                            @click="searchQuery = ''; selectedCategory = 'all'"
                            class="mt-3.5 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold text-[#395F95] dark:text-[#FFC665] bg-[#EFF4FF] dark:bg-[#071426] border border-[#DCE9FF] dark:border-[#1E3555] hover:bg-[#DCE9FF] dark:hover:bg-[#132032] transition-colors cursor-pointer"
                        >
                            Reset Pencarian &amp; Filter
                        </button>
                    </div>
                </div>
            </div>
        </section>

        {{-- 5. Live Training Schedule Preview (WITA) --}}
        <section id="jadwal" class="py-14 sm:py-16 bg-white dark:bg-[#0A192F] border-b border-[#DCE9FF] dark:border-[#132032]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-6">
                    <div>
                        <div class="inline-flex items-center gap-1.5 font-mono text-xs font-bold uppercase text-[#395F95] dark:text-[#FFC665]">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                            <span>{{ $settings->schedule_eyebrow }}</span>
                        </div>
                        <h2 class="font-display text-2xl sm:text-3xl font-bold text-[#001026] dark:text-white mt-1">
                            {{ $settings->schedule_title }}
                        </h2>
                        <p class="text-xs sm:text-sm text-[#44474E] dark:text-[#94B8E8] mt-1">
                            {{ $settings->schedule_subtitle }}
                        </p>
                    </div>

                    {{-- Filter Chips --}}
                    <div class="flex flex-wrap items-center gap-1.5">
                        @foreach ([
                            'all' => 'Semua Sesi',
                            \App\Enums\SessionType::Teori->value => 'Teori',
                            \App\Enums\SessionType::Praktik->value => 'Praktik',
                            \App\Enums\SessionType::Evaluasi->value => 'Evaluasi',
                            \App\Enums\SessionType::UjianAkhir->value => 'Ujian Akhir',
                        ] as $filterKey => $filterLabel)
                            <button
                                type="button"
                                @click="scheduleFilter = '{{ $filterKey }}'"
                                :class="scheduleFilter === '{{ $filterKey }}'
                                    ? 'bg-[#001026] text-white dark:bg-[#FFC665] dark:text-[#432C00] border-transparent font-bold shadow-sm'
                                    : 'bg-[#E5EEFF] text-[#44474E] dark:bg-[#0E223D] dark:text-[#94B8E8] border-[#DCE9FF] dark:border-[#1E3555] hover:bg-[#DCE9FF] dark:hover:bg-[#132032] dark:hover:text-white'"
                                class="px-3.5 py-1.5 rounded-lg text-xs font-semibold border transition-all cursor-pointer"
                            >
                                <span>{{ $filterLabel }}</span>
                                <span class="ml-1 opacity-75 tabular-nums">({{ $scheduleCounts[$filterKey] ?? 0 }})</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- High-Density Data Table Card --}}
                <div class="overflow-x-auto rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] bg-white dark:bg-[#0B1A2E] shadow-sm dark:shadow-xl dark:shadow-black/30">
                    <table class="w-full text-left text-xs border-collapse tabular-nums">
                        <thead>
                            <tr class="bg-[#DCE9FF]/60 dark:bg-[#030C18] text-[#001026] dark:text-[#94B8E8] border-b border-[#DCE9FF] dark:border-[#1E3555] text-[11px] font-bold uppercase tracking-wider">
                                <th class="px-4 py-3.5">Tanggal</th>
                                <th class="px-4 py-3.5">Waktu Sesi</th>
                                <th class="px-4 py-3.5">Jenis</th>
                                <th class="px-4 py-3.5">Program / Angkatan</th>
                                <th class="px-4 py-3.5">Materi / Sub-Topik</th>
                                <th class="px-4 py-3.5">Fasilitas / Lab</th>
                                <th class="px-4 py-3.5">Dosen Instruktur</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E5EEFF] dark:divide-[#1E3555]/50 text-[#0B1C30] dark:text-[#D6E3FC]">
                            @forelse ($upcomingSchedules as $sched)
                                @php
                                    $sessionKey = $sched->session_type?->value ?? \App\Enums\SessionType::Teori->value;
                                    $badgeClass = match ($sched->session_type) {
                                        \App\Enums\SessionType::Praktik => 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-500/20 dark:text-[#FFC665] dark:border-[#FFC665]/40',
                                        \App\Enums\SessionType::Evaluasi => 'bg-indigo-50 text-indigo-800 border border-indigo-200 dark:bg-indigo-500/20 dark:text-[#A5C9FA] dark:border-[#A5C9FA]/40',
                                        \App\Enums\SessionType::UjianAkhir => 'bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30',
                                        default => 'bg-[#DCE9FF] text-[#001026] dark:bg-emerald-500/15 dark:text-emerald-400 dark:border dark:border-emerald-500/30',
                                    };
                                @endphp
                                <tr
                                    x-show="matchesSchedule('{{ $sessionKey }}')"
                                    class="hover:bg-[#EFF4FF]/70 dark:hover:bg-[#0E223D] transition-colors odd:bg-white even:bg-[#EFF4FF]/30 dark:odd:bg-transparent dark:even:bg-[#071426]/40"
                                >
                                    <td class="px-4 py-3.5 font-semibold whitespace-nowrap text-[#001026] dark:text-white">
                                        {{ \Carbon\CarbonImmutable::parse($sched->waktu_mulai)->setTimezone('Asia/Makassar')->format('d M Y') }}
                                    </td>
                                    <td class="px-4 py-3.5 font-mono text-[#44474E] dark:text-[#94B8E8] whitespace-nowrap">
                                        {{ \Carbon\CarbonImmutable::parse($sched->waktu_mulai)->setTimezone('Asia/Makassar')->format('H:i') }} -
                                        {{ \Carbon\CarbonImmutable::parse($sched->waktu_selesai)->setTimezone('Asia/Makassar')->format('H:i') }} WITA
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $badgeClass }}">
                                            {{ $sched->session_type?->getLabel() ?? 'Teori' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <span class="font-bold text-[#395F95] dark:text-[#FFC665]">
                                            [{{ $sched->cohort?->trainingProgram?->code ?? '-' }}]
                                        </span>
                                        <span class="text-[#44474E] dark:text-[#94B8E8]">{{ $sched->cohort?->name }}</span>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="font-semibold text-[#001026] dark:text-white">{{ $sched->course?->title ?? '-' }}</div>
                                        <div class="text-[11px] text-[#44474E] dark:text-[#94B8E8]">{{ $sched->subTopic?->title ?? $sched->title ?? 'Sesi Umum' }}</div>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <span class="font-mono font-semibold text-[#0B1C30] dark:text-[#D6E3FC]">{{ $sched->facility?->code }}</span>
                                        @if ($sched->facility?->name)
                                            <span class="text-[#74777F] dark:text-[#94B8E8]">({{ $sched->facility->name }})</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 font-medium whitespace-nowrap">
                                        {{ $sched->dosen?->name ?? '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-[#44474E] dark:text-[#94B8E8]">
                                        Belum ada data jadwal diklat yang tercatat untuk periode ini.
                                    </td>
                                </tr>
                            @endforelse
                            @if ($upcomingSchedules->isNotEmpty())
                                <tr x-show="(scheduleCounts[scheduleFilter] ?? 0) === 0" x-cloak>
                                    <td colspan="7" class="px-4 py-8 text-center text-[#44474E] dark:text-[#94B8E8]">
                                        Belum ada sesi jadwal untuk jenis sesi yang dipilih pada periode ini.
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        {{-- 6. Alur Perjalanan Sertifikasi (Dynamic Steps — Stitch Light & Dark Milestone Style) --}}
        <section class="py-14 sm:py-16 bg-[#EFF4FF] dark:bg-[#071426] border-b border-[#DCE9FF] dark:border-[#132032]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-2xl mx-auto mb-10">
                    <span class="text-xs font-bold text-[#395F95] dark:text-[#FFC665] uppercase tracking-widest">{{ $settings->steps_eyebrow }}</span>
                    <h2 class="font-display text-2xl sm:text-3xl font-bold text-[#001026] dark:text-white mt-1">
                        {{ $settings->steps_title }}
                    </h2>
                    <p class="text-xs sm:text-sm text-[#44474E] dark:text-[#94B8E8] mt-1">
                        {{ $settings->steps_subtitle }}
                    </p>
                </div>

                @php
                    $stepBadgeClasses = [
                        'bg-[#001026] text-white dark:bg-[#FFC665] dark:text-[#432C00] dark:shadow-md dark:shadow-[#FFC665]/20',
                        'bg-[#395F95] text-white dark:bg-[#A5C9FA] dark:text-[#00325A] dark:shadow-md dark:shadow-[#A5C9FA]/20',
                        'bg-[#001026] text-white dark:bg-[#FFC665] dark:text-[#432C00] dark:shadow-md dark:shadow-[#FFC665]/20',
                        'bg-[#FFDF98] text-[#251A00] dark:bg-[#59E8AB] dark:text-[#003824] dark:shadow-md dark:shadow-[#59E8AB]/20',
                    ];
                    $stepTagClasses = [
                        'text-[#395F95] dark:text-[#FFC665]',
                        'text-[#395F95] dark:text-[#A5C9FA]',
                        'text-[#395F95] dark:text-[#FFC665]',
                        'text-[#395F95] dark:text-[#59E8AB]',
                    ];
                @endphp

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    @foreach ($certificationSteps as $milestone)
                        <div class="rounded-xl bg-white dark:bg-[#0E223D] border border-[#DCE9FF] dark:border-[#1E3555] p-6 flex flex-col justify-between shadow-sm dark:shadow-lg dark:shadow-black/20">
                            <div>
                                <div class="w-10 h-10 rounded-full {{ $stepBadgeClasses[$loop->index % 4] }} flex items-center justify-center font-display font-bold text-base mb-4">
                                    {{ $loop->iteration }}
                                </div>
                                <h3 class="font-display text-base font-bold text-[#001026] dark:text-white mb-2">
                                    {{ $milestone['title'] }}
                                </h3>
                                <p class="text-xs text-[#44474E] dark:text-[#94B8E8] leading-relaxed">
                                    {{ $milestone['description'] }}
                                </p>
                            </div>
                            <div class="mt-5 pt-3 border-t border-[#E5EEFF] dark:border-[#1E3555]">
                                <span class="font-mono text-[10px] font-bold tracking-wider {{ $stepTagClasses[$loop->index % 4] }}">
                                    {{ $milestone['tag'] }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    </main>

    {{-- Institutional Footer (Single Cohesive Footer — Poltekpel Barombong) --}}
    <footer class="w-full bg-[#001026] dark:bg-[#030A14] text-[#B1C7F0] dark:text-[#94B8E8] py-12 border-t border-white/10 dark:border-[#1E3555] mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-8 pb-8">
                {{-- Col 1: Institutional Authority --}}
                <div class="md:col-span-5 flex flex-col items-start">
                    <div class="mb-3">
                        <img
                            src="{{ asset('images/logo2-dark.png') }}"
                            alt="LENTERA Barombong — Politeknik Pelayaran Barombong"
                            class="h-11 sm:h-12 w-auto object-contain"
                        >
                    </div>
                    <p class="text-xs text-[#B1C7F0]/90 dark:text-[#94B8E8] max-w-sm mb-3 leading-relaxed">
                        {{ $settings->footer_description }}
                    </p>
                    <div class="inline-flex items-center gap-2 text-xs font-semibold text-[#FFDF98] dark:text-[#FFC665]">
                        <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 24 24">
                            <path fill-rule="evenodd" d="M8.603 3.799A4.49 4.49 0 0 1 12 2.25c1.357 0 2.573.6 3.397 1.549a4.49 4.49 0 0 1 3.498 1.307 4.491 4.491 0 0 1 1.307 3.497A4.49 4.49 0 0 1 21.75 12a4.49 4.49 0 0 1-1.549 3.397 4.491 4.491 0 0 1-1.307 3.497 4.491 4.491 0 0 1-3.497 1.307A4.49 4.49 0 0 1 12 21.75a4.49 4.49 0 0 1-3.397-1.549 4.49 4.49 0 0 1-3.498-1.306 4.491 4.491 0 0 1-1.307-3.498A4.49 4.49 0 0 1 2.25 12c0-1.357.6-2.573 1.549-3.397a4.49 4.49 0 0 1 1.307-3.497 4.49 4.49 0 0 1 3.497-1.307Zm7.007 6.387a.75.75 0 1 0-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 0 0-1.06 1.06l2.25 2.25a.75.75 0 0 0 1.14-.094l3.75-5.25Z" clip-rule="evenodd" />
                        </svg>
                        <span>{{ $settings->footer_compliance_note }}</span>
                    </div>
                </div>

                {{-- Col 2: Lokasi & Kontak Kampus --}}
                <div class="md:col-span-4 flex flex-col">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-white mb-3">Lokasi &amp; Kontak Kampus</h4>
                    <address class="not-italic text-xs text-[#B1C7F0]/90 dark:text-[#94B8E8] leading-relaxed">
                        {!! nl2br(e($settings->campus_address)) !!}
                    </address>
                    <div class="mt-4 space-y-1.5 text-xs text-[#EAF1FF] dark:text-[#D6E3FC]">
                        <p class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-[#FFDF98] dark:text-[#FFC665] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" />
                            </svg>
                            <span>{{ $settings->campus_phone }}</span>
                        </p>
                        <p class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-[#FFDF98] dark:text-[#FFC665] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                            </svg>
                            <span>{{ $settings->campus_email }}</span>
                        </p>
                    </div>
                </div>

                {{-- Col 3: Tautan Cepat & Helpdesk --}}
                <div class="md:col-span-3 flex flex-col justify-between gap-4">
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-white mb-3">Tautan Cepat Portal</h4>
                        <ul class="text-xs space-y-2">
                            <li><a href="/taruna" class="hover:text-[#FFDF98] dark:hover:text-[#FFC665] transition-colors">Portal Taruna / Catar(i) &rarr;</a></li>
                            <li><a href="/dosen" class="hover:text-[#FFDF98] dark:hover:text-[#FFC665] transition-colors">Portal Dosen / Instruktur &rarr;</a></li>
                            <li><a href="/admin" class="hover:text-[#FFDF98] dark:hover:text-[#FFC665] transition-colors">Portal Administrasi Akademik &rarr;</a></li>
                        </ul>
                    </div>
                    <a
                        href="{{ $settings->whatsapp_url }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center justify-center gap-2 bg-[#DCE9FF] text-[#001026] hover:bg-white dark:bg-[#FFC665] dark:text-[#432C00] dark:hover:bg-[#FABC4D] transition-colors px-4 py-2.5 rounded-lg text-xs font-bold shadow-sm"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 0 1 .778-.332 48.294 48.294 0 0 0 5.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
                        </svg>
                        <span>{{ $settings->whatsapp_label }}</span>
                    </a>
                </div>
            </div>

            {{-- Copyright Bar --}}
            <div class="pt-6 border-t border-white/10 dark:border-[#1E3555] flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-[#B1C7F0]/80 dark:text-[#94B8E8]">
                <div>
                    &copy; {{ date('Y') }} {{ $settings->footer_copyright }}
                </div>
                <div class="text-[11px] font-mono text-[#778DB2] dark:text-[#FFC665]/80">
                    {{ $settings->footer_legal_note }}
                </div>
            </div>
        </div>
    </footer>

</body>
</html>
