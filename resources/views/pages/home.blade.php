@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
<!-- Hero Section (Ragana Dwi Pantara 2026/2027) with Dynamic Image Slider -->
<section class="relative bg-stone-900 text-white overflow-hidden min-h-[660px] lg:min-h-[760px] flex flex-col justify-start" id="hero-slider-section">
    <!-- Slider Background Images with Crossfade -->
    <div class="absolute inset-0 z-0 overflow-hidden">
        @if ($heroSlides->count() > 0)
            @foreach ($heroSlides as $index => $slide)
                <div class="hero-slide-item absolute inset-0 transition-opacity duration-1000 ease-in-out {{ $index === 0 ? 'opacity-100 active' : 'opacity-0 pointer-events-none' }}" 
                     data-index="{{ $index }}"
                     data-caption="{{ $slide->caption ?? '' }}"
                     data-title="{{ $slide->title ?? 'RAGANA DWI PANTARA' }}">
                    <img src="{{ $slide->image_url }}" alt="{{ $slide->title ?? 'Hero PMR' }}" 
                         class="w-full h-full object-cover object-center transform scale-100 transition-transform duration-[8000ms] ease-out">
                </div>
            @endforeach
        @else
            <div class="hero-slide-item absolute inset-0 opacity-100">
                <img src="/mockups/01_home.jpg" alt="PMR SMAN 1 Ciawi Hero" class="w-full h-full object-cover object-center">
            </div>
        @endif

        <!-- Gradien Merah Khas PMR Yang Disesuaikan Lebih Terang & Transparan (~40%) -->
        <div class="absolute inset-0 bg-gradient-to-r from-red-950/50 via-pmr-primary/40 to-stone-950/50 z-10 pointer-events-none"></div>
    </div>

    <!-- Hero Title & Badge (Bagian Atas) -->
    <div class="relative z-20 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 sm:pt-16 lg:pt-20 flex flex-col items-center text-center">
        <div class="inline-flex items-center gap-2 bg-black/40 backdrop-blur-md px-3.5 sm:px-4 py-1.5 rounded-full text-[10px] sm:text-xs font-bold tracking-widest text-red-200 uppercase mb-4 sm:mb-6 border border-white/20 shadow-lg">
            <span class="w-2 h-2 rounded-full bg-red-400 animate-ping"></span>
            Masa Bakti Resmi 2026/2027
        </div>
        
        <h1 class="text-3xl sm:text-5xl lg:text-6xl font-extrabold text-white tracking-tight leading-tight max-w-4xl drop-shadow-[0_4px_16px_rgba(0,0,0,0.85)]">
            RAGANA DWI PANTARA
        </h1>
    </div>

    <!-- Hero Bottom Group: Sub-headline (0.5 cm di Atas Slider) & Kontrol Navigasi Slider (0.5 cm di Atas Kartu KPI) -->
    <div class="hero-bottom-group absolute left-1/2 -translate-x-1/2 w-full max-w-4xl px-4 flex flex-col items-center text-center z-30">
        <!-- Sub-headline / Slogan Visi Organisasi (Tepat 0.5 cm / 20px di Atas Kontrol Navigasi Slider) -->
        <p class="text-sm sm:text-lg lg:text-xl text-stone-100 max-w-2xl font-semibold leading-relaxed px-2 drop-shadow-[0_2px_8px_rgba(0,0,0,0.85)]" style="margin-bottom: 20px;">
            PMR Wira SMAN 1 Ciawi &mdash; Menyatu untuk Kemanusiaan, Sigap Menolong, Mengabdi Sepenuh Hati bagi Sesama.
        </p>

        <!-- Slider Controls & Indicators (Tepat 0.5 cm di Atas Kartu KPI) -->
        @if ($heroSlides->count() > 1)
            <div class="flex items-center gap-3">
                <button type="button" onclick="prevHeroSlide()" class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-black/40 hover:bg-black/70 text-white flex items-center justify-center border border-white/20 transition backdrop-blur-sm shadow-md" title="Slide Sebelumnya">
                    <i class="fa-solid fa-chevron-left text-xs"></i>
                </button>

                <div class="flex items-center gap-1.5 sm:gap-2">
                    @foreach ($heroSlides as $i => $s)
                        <button type="button" onclick="goHeroSlide({{ $i }})" 
                                class="hero-dot h-2.5 sm:h-3 rounded-full transition-all duration-300 {{ $i === 0 ? 'bg-white w-6 sm:w-8' : 'bg-white/40 hover:bg-white/70 w-2.5 sm:w-3' }}" 
                                data-dot="{{ $i }}" 
                                title="Slide {{ $i + 1 }}"></button>
                    @endforeach
                </div>

                <button type="button" onclick="nextHeroSlide()" class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-black/40 hover:bg-black/70 text-white flex items-center justify-center border border-white/20 transition backdrop-blur-sm shadow-md" title="Slide Selanjutnya">
                    <i class="fa-solid fa-chevron-right text-xs"></i>
                </button>
            </div>
        @endif
    </div>
    <style>
        .hero-bottom-group {
            bottom: 46px; /* Dasar kontrol slider tepat 0.5 cm di atas kartu KPI mobile (overlap 24px + 22px) */
        }
        @media (min-width: 640px) {
            .hero-bottom-group {
                bottom: 60px; /* Dasar kontrol slider tepat 0.5 cm di atas kartu KPI desktop (overlap 40px + 20px) */
            }
        }
    </style>
</section>

<!-- KPI / Statistics Banner (4 Cards) -->
<section class="relative z-20 -mt-6 sm:-mt-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-2 md:grid-cols-4 gap-2.5 sm:gap-6">
        <div class="bg-white rounded-2xl p-4 sm:p-6 shadow-xl border border-slate-100 flex flex-col items-center text-center transform hover:-translate-y-1 transition duration-200">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-red-50 text-pmr-primary flex items-center justify-center text-lg sm:text-2xl mb-2 sm:mb-3 shadow-inner">
                <i class="fa-solid fa-users"></i>
            </div>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-800 tracking-tight">150+</div>
            <div class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider mt-0.5 sm:mt-1">Anggota Aktif</div>
        </div>

        <div class="bg-white rounded-2xl p-4 sm:p-6 shadow-xl border border-slate-100 flex flex-col items-center text-center transform hover:-translate-y-1 transition duration-200">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-red-50 text-pmr-primary flex items-center justify-center text-lg sm:text-2xl mb-2 sm:mb-3 shadow-inner">
                <i class="fa-solid fa-calendar-days"></i>
            </div>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-800 tracking-tight">25+</div>
            <div class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider mt-0.5 sm:mt-1">Kegiatan / Tahun</div>
        </div>

        <div class="bg-white rounded-2xl p-4 sm:p-6 shadow-xl border border-slate-100 flex flex-col items-center text-center transform hover:-translate-y-1 transition duration-200">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-red-50 text-pmr-primary flex items-center justify-center text-lg sm:text-2xl mb-2 sm:mb-3 shadow-inner">
                <i class="fa-solid fa-trophy"></i>
            </div>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-800 tracking-tight">10+</div>
            <div class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider mt-0.5 sm:mt-1">Penghargaan</div>
        </div>

        <div class="bg-white rounded-2xl p-4 sm:p-6 shadow-xl border border-slate-100 flex flex-col items-center text-center transform hover:-translate-y-1 transition duration-200">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-red-50 text-pmr-primary flex items-center justify-center text-lg sm:text-2xl mb-2 sm:mb-3 shadow-inner">
                <i class="fa-solid fa-hand-holding-heart"></i>
            </div>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-800 tracking-tight">5000+</div>
            <div class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider mt-0.5 sm:mt-1">Jiwa Terbantu</div>
        </div>
    </div>
</section>

<!-- About PMR Wira Intro Section -->
<section class="py-12 sm:py-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 sm:gap-12 items-center">
        <div>
            <div class="inline-flex items-center gap-2 text-pmr-primary font-bold text-xs uppercase tracking-widest mb-3">
                <i class="{{ $homeProfileImage?->display_tagline_icon ?? 'fa-solid fa-shield-heart' }}"></i> {{ $homeProfileImage?->display_tagline ?? 'Profil Ekstrakurikuler' }}
            </div>
            <h2 class="text-2xl sm:text-4xl font-extrabold text-slate-900 tracking-tight leading-tight mb-4 sm:mb-6">
                {{ $homeProfileImage?->display_headline ?? 'Membangun Karakter Kemanusiaan Generasi Muda SMAN 1 Ciawi' }}
            </h2>
            <p class="text-slate-600 leading-relaxed text-sm sm:text-base mb-6">
                {{ $homeProfileImage?->display_body_text ?? 'Palang Merah Remaja (PMR) Wira SMAN 1 Ciawi adalah wadah pembinaan dan pengembangan anggota remaja PMI tingkat SMA. Kami berkomitmen menanamkan nilai-nilai Tri Bakti PMR serta 7 Prinsip Dasar Palang Merah dan Bulan Sabit Merah Internasional.' }}
            </p>
            @php
                $homeChecklist = $homeProfileImage?->display_checklist_items ?? [
                    'Meningkatkan keterampilan pertolongan pertama (P3K) dan tanggap darurat bencana.',
                    'Menyelenggarakan aksi donor darah sukarela secara berkala bersama UDD PMI.',
                    'Membentuk jiwa kepemimpinan, kerelawanan, dan persahabatan antar siswa.',
                ];
            @endphp
            <div class="space-y-3 mb-8">
                @foreach($homeChecklist as $item)
                <div class="flex items-start gap-3">
                    <div class="w-6 h-6 rounded-full bg-red-100 text-pmr-primary flex items-center justify-center text-xs mt-0.5 flex-shrink-0">
                        <i class="fa-solid fa-check"></i>
                    </div>
                    <span class="text-xs sm:text-sm text-slate-700 font-medium">{{ $item }}</span>
                </div>
                @endforeach
            </div>
            <a href="{{ $homeProfileImage?->display_button_url ?? route('tentang-kami') }}" class="inline-flex items-center gap-2 bg-pmr-primary hover:bg-pmr-dark text-white font-bold text-xs uppercase tracking-wider px-6 py-3.5 rounded-xl shadow-md transition">
                {{ $homeProfileImage?->display_button_text ?? 'Baca Profil Selengkapnya' }} <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>
        <div class="relative">
            <div class="rounded-3xl overflow-hidden shadow-2xl border-4 border-white bg-slate-200">
                <img src="{{ $homeProfileImage?->image_url ?? asset('mockups/02_tentang_kami.jpg') }}" alt="{{ $homeProfileImage?->title ?? 'PMR SMAN 1 Ciawi Team' }}" class="w-full h-auto object-cover">
            </div>
            <div class="absolute -bottom-4 sm:-bottom-6 -left-4 sm:-left-6 bg-white p-4 sm:p-6 rounded-2xl shadow-xl border border-slate-100 flex items-center gap-3 sm:gap-4">
                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-pmr-primary text-white flex items-center justify-center text-lg sm:text-xl">
                    <i class="fa-solid fa-certificate"></i>
                </div>
                <div>
                    <div class="font-extrabold text-slate-800 text-xs sm:text-sm">{{ $homeProfileImage?->display_badge_text ?? 'Terakreditasi A' }}</div>
                    <div class="text-[10px] sm:text-xs text-slate-500">{{ $homeProfileImage?->display_badge_subtext ?? 'Unit PMR Wira Teladan Kab. Bogor' }}</div>
                </div>
            </div>
        </div>
    </div>
</section>

@if(isset($scheduledCompetition) && $scheduledCompetition)
@php
    $compEvent = $scheduledCompetition;
    $compBannerUrl = null;
    if (! empty($compEvent->banner_image)) {
        if (str_starts_with($compEvent->banner_image, 'http://') || str_starts_with($compEvent->banner_image, 'https://') || str_starts_with($compEvent->banner_image, '/')) {
            $compBannerUrl = $compEvent->banner_image;
        } else {
            $compBannerUrl = asset('storage/'.$compEvent->banner_image);
        }
    }

    $compActiveWave = $compEvent->getActiveWave();
    $compWaveLabel = $compEvent->getActiveWaveLabel();
    $compIsRegOpen = $compEvent->is_registration_open && in_array($compActiveWave, [1, 2, 'open'], true);
    $compCountdownTarget = $compEvent->getCountdownTarget() ?: $compEvent->start_date;

    $compStartDateText = $compEvent->start_date ? $compEvent->start_date->translatedFormat('d F Y') : 'Segera Diumumkan';
    if ($compEvent->start_date && $compEvent->end_date && ! $compEvent->start_date->isSameDay($compEvent->end_date)) {
        if ($compEvent->start_date->month === $compEvent->end_date->month && $compEvent->start_date->year === $compEvent->end_date->year) {
            $compStartDateText = $compEvent->start_date->format('d').' – '.$compEvent->end_date->translatedFormat('d F Y');
        } else {
            $compStartDateText = $compEvent->start_date->translatedFormat('d M').' – '.$compEvent->end_date->translatedFormat('d M Y');
        }
    }

    $compDeadlineText = null;
    if ($compEvent->is_waves_enabled) {
        if ($compActiveWave === 1 && $compEvent->wave1_end_date) {
            $compDeadlineText = $compEvent->wave1_end_date->translatedFormat('d F Y');
        } elseif ($compEvent->wave2_end_date) {
            $compDeadlineText = $compEvent->wave2_end_date->translatedFormat('d F Y');
        } elseif ($compEvent->wave1_end_date) {
            $compDeadlineText = $compEvent->wave1_end_date->translatedFormat('d F Y');
        }
    }
    if (! $compDeadlineText && $compEvent->start_date) {
        $compDeadlineText = $compEvent->start_date->copy()->subDays(3)->translatedFormat('d F Y');
    }

    $compLevels = $compEvent->categories->pluck('level')->filter()->unique()->values();
    $compLevelsText = $compLevels->isNotEmpty()
        ? 'PMR '.$compLevels->implode(', ')
        : 'PMR Mula, Madya & Wira';
    $compCategoriesCount = $compEvent->categories->count();

    $mainSponsors = ($scheduledCompetitionSponsors ?? collect())->where('tier', 'main')->values();
    $otherSponsors = ($scheduledCompetitionSponsors ?? collect())->where('tier', '!=', 'main')->values();
@endphp

<!-- Informasi & Pengumuman Kegiatan Lomba Terjadwal + Logo Sponsor -->
<section id="pengumuman-lomba" class="relative py-12 sm:py-20 bg-gradient-to-b from-white via-slate-50 to-slate-100/80 border-t border-slate-200/70 overflow-hidden">
    <!-- Decorative soft glows -->
    <div class="absolute top-0 left-10 w-72 h-72 bg-pmr-primary/5 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute bottom-0 right-10 w-80 h-80 bg-amber-500/10 rounded-full blur-3xl pointer-events-none"></div>

    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Section Header -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-end mb-8 sm:mb-10 gap-4">
            <div>
                <div class="inline-flex items-center gap-2 bg-red-50 border border-red-200 text-pmr-primary px-3.5 py-1.5 rounded-full text-[11px] font-extrabold uppercase tracking-widest mb-3">
                    <span class="w-2 h-2 rounded-full bg-red-600 animate-pulse"></span>
                    <span>Agenda Lomba Terjadwal</span>
                </div>
                <h2 class="text-2xl sm:text-4xl font-extrabold text-slate-900 tracking-tight leading-tight">
                    Informasi &amp; Pengumuman Kegiatan Lomba
                </h2>
                <p class="text-slate-600 text-xs sm:text-sm mt-2 max-w-2xl leading-relaxed">
                    Ajang kompetisi kepalangmerahan resmi yang telah dijadwalkan dan diselenggarakan oleh PMR Wira SMAN 1 Ciawi.
                </p>
            </div>
            <a href="{{ route('lomba.index') }}" class="inline-flex items-center gap-2 bg-white hover:bg-red-50 text-pmr-primary border border-red-200 font-bold text-xs px-4 py-2.5 rounded-xl shadow-2xs transition whitespace-nowrap">
                <span>Buka Portal Lomba</span>
                <i class="fa-solid fa-arrow-right text-[11px]"></i>
            </a>
        </div>

        <!-- Main Featured Competition Card -->
        <div class="relative bg-white rounded-3xl border border-slate-200 shadow-xl shadow-slate-900/5 overflow-hidden">
            <!-- Top accent gradient bar -->
            <div class="h-1 w-full bg-gradient-to-r from-pmr-primary via-red-600 to-amber-500"></div>

            <div class="grid grid-cols-1 lg:grid-cols-12">
                <!-- Left Poster / Banner Panel -->
                <div class="lg:col-span-5 relative gradient-pmr text-white p-6 sm:p-7 flex flex-col justify-between min-h-[320px] sm:min-h-[420px] overflow-hidden">
                    @if($compBannerUrl)
                        <img src="{{ $compBannerUrl }}" alt="{{ $compEvent->title }}" class="absolute inset-0 w-full h-full object-cover object-center">
                        <div class="absolute inset-0 bg-gradient-to-t from-stone-950/90 via-red-950/45 to-stone-950/55"></div>
                    @else
                        <div class="absolute -top-12 -right-12 w-56 h-56 rounded-full bg-amber-400/20 blur-2xl pointer-events-none"></div>
                        <div class="absolute -bottom-16 -left-12 w-60 h-60 rounded-full bg-red-500/25 blur-2xl pointer-events-none"></div>
                    @endif

                    <!-- Top Floating Badges -->
                    <div class="relative z-10 flex items-center justify-between gap-2 flex-wrap">
                        @if($compIsRegOpen)
                            <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-emerald-600/95 text-white text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider shadow-lg">
                                <span class="w-2 h-2 rounded-full bg-emerald-200 animate-ping"></span>
                                Pendaftaran Dibuka
                            </span>
                        @elseif($compActiveWave === 'upcoming')
                            <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-amber-500/95 text-stone-950 text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider shadow-lg">
                                <i class="fa-solid fa-clock"></i> Segera Dibuka
                            </span>
                        @else
                            <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-stone-900/85 text-amber-300 border border-white/20 text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider shadow-lg">
                                <i class="fa-solid fa-calendar-check"></i> Terjadwal
                            </span>
                        @endif

                        @if($compEvent->start_date)
                            <span class="px-3 py-1 rounded-full bg-black/40 backdrop-blur-sm border border-white/20 text-amber-200 text-[10px] font-extrabold uppercase tracking-wider">
                                Tahun {{ $compEvent->start_date->format('Y') }}
                            </span>
                        @endif
                    </div>

                    <!-- Center Poster Title (shown prominently when no custom banner image) -->
                    @if(! $compBannerUrl)
                        <div class="relative z-10 text-center py-4 px-2">
                            <div class="flex items-end justify-center gap-2 sm:gap-3 mb-3">
                                <img src="{{ $compEvent->getCountdownMascotLeftUrl() }}" alt="Maskot Kiri {{ $compEvent->title }}" class="h-28 sm:h-36 w-auto object-contain drop-shadow-[0_10px_18px_rgba(0,0,0,0.45)] transition-transform duration-300 hover:scale-105">
                                <img src="{{ $compEvent->getCountdownMascotRightUrl() }}" alt="Maskot Kanan {{ $compEvent->title }}" class="h-28 sm:h-36 w-auto object-contain drop-shadow-[0_10px_18px_rgba(0,0,0,0.45)] transition-transform duration-300 hover:scale-105">
                            </div>
                            <div class="text-[10px] sm:text-[11px] font-bold tracking-[0.2em] uppercase text-red-200 mb-1.5">
                                PMR Wira SMAN 1 Ciawi
                            </div>
                            <div class="text-2xl sm:text-3xl font-black tracking-tight leading-tight text-white drop-shadow">
                                {{ $compEvent->title }}
                            </div>
                            @if($compEvent->start_date)
                                <div class="inline-block mt-3 px-4 py-1 rounded-full bg-gradient-to-r from-amber-500 to-amber-400 text-stone-950 text-xs font-black tracking-widest uppercase shadow">
                                    {{ $compEvent->start_date->translatedFormat('F Y') }}
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="relative z-10 my-auto"></div>
                    @endif

                    <!-- Bottom Poster Strip -->
                    <div class="relative z-10 bg-black/45 backdrop-blur-md border border-white/15 rounded-2xl px-4 py-3 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-red-200">Kategori Peserta</div>
                            <div class="text-xs sm:text-sm font-extrabold text-white truncate mt-0.5">{{ $compLevelsText }}</div>
                        </div>
                        @if($compCategoriesCount > 0)
                            <span class="shrink-0 px-2.5 py-1 rounded-lg bg-amber-500/20 border border-amber-400/40 text-amber-200 text-[11px] font-extrabold">
                                {{ $compCategoriesCount }} Cabang Lomba
                            </span>
                        @endif
                    </div>
                </div>

                <!-- Right Event Details -->
                <div class="lg:col-span-7 p-6 sm:p-8 lg:p-9 flex flex-col justify-between gap-5">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap mb-2.5">
                            @if($compWaveLabel)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[11px] font-extrabold uppercase tracking-wider">
                                    <i class="fa-solid fa-star text-amber-500 text-[10px]"></i>
                                    {{ $compWaveLabel }}
                                </span>
                            @endif
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-red-50 text-pmr-primary border border-red-200 text-[11px] font-bold">
                                <i class="fa-solid fa-trophy text-[10px]"></i>
                                Kompetisi Resmi PMR
                            </span>
                        </div>

                        <h3 class="text-xl sm:text-2xl lg:text-3xl font-extrabold text-slate-900 tracking-tight leading-snug">
                            {{ $compEvent->title }}
                        </h3>

                        @if($compEvent->theme)
                            <p class="text-slate-500 text-xs sm:text-sm italic mt-1.5 leading-relaxed">
                                &ldquo;{{ $compEvent->theme }}&rdquo;
                            </p>
                        @elseif($compEvent->description)
                            <p class="text-slate-600 text-xs sm:text-sm mt-2 leading-relaxed line-clamp-2">
                                {{ Str::limit(strip_tags($compEvent->description), 160) }}
                            </p>
                        @endif
                    </div>

                    <!-- 2x2 Info Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="flex items-center gap-3 p-3.5 bg-slate-50 border border-slate-200/80 rounded-2xl">
                            <div class="w-10 h-10 rounded-xl bg-red-50 text-pmr-primary flex items-center justify-center shrink-0">
                                <i class="fa-regular fa-calendar-days text-base"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Tanggal Pelaksanaan</div>
                                <div class="text-xs sm:text-sm font-extrabold text-slate-900 truncate mt-0.5">{{ $compStartDateText }}</div>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 p-3.5 bg-slate-50 border border-slate-200/80 rounded-2xl">
                            <div class="w-10 h-10 rounded-xl bg-red-50 text-pmr-primary flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-location-dot text-base"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Lokasi Kegiatan</div>
                                <div class="text-xs sm:text-sm font-extrabold text-slate-900 truncate mt-0.5">{{ $compEvent->location ?: 'SMAN 1 Ciawi, Kab. Bogor' }}</div>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 p-3.5 bg-slate-50 border border-slate-200/80 rounded-2xl">
                            <div class="w-10 h-10 rounded-xl bg-red-50 text-pmr-primary flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-users text-base"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Tingkat Kompetisi</div>
                                <div class="text-xs sm:text-sm font-extrabold text-slate-900 truncate mt-0.5">{{ $compLevelsText }}</div>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 p-3.5 bg-slate-50 border border-slate-200/80 rounded-2xl">
                            <div class="w-10 h-10 rounded-xl bg-red-50 text-pmr-primary flex items-center justify-center shrink-0">
                                <i class="fa-regular fa-clock text-base"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Batas Pendaftaran</div>
                                <div class="text-xs sm:text-sm font-extrabold text-slate-900 truncate mt-0.5">{{ $compDeadlineText ?: 'Lihat Juknis' }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Countdown Strip -->
                    @if($compCountdownTarget && $compCountdownTarget->isFuture())
                        <div class="bg-gradient-to-r from-stone-900 via-stone-900 to-red-950 rounded-2xl px-4 sm:px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-white shadow-md"
                             id="home-competition-countdown"
                             data-target="{{ $compCountdownTarget->toIso8601String() }}">
                            <div>
                                <div class="text-[10px] font-extrabold uppercase tracking-widest text-amber-400">
                                    Hitung Mundur Pelaksanaan
                                </div>
                                <div class="text-xs text-stone-200 font-medium mt-0.5">
                                    Segera daftarkan kontingen sekolah Anda sebelum kuota terpenuhi.
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <div class="bg-white/10 border border-white/15 rounded-xl px-2.5 py-1.5 min-w-[52px] text-center">
                                    <div class="text-base sm:text-lg font-black leading-none tabular-nums" data-cd="days">00</div>
                                    <div class="text-[9px] font-bold uppercase tracking-wider text-red-200 mt-1">Hari</div>
                                </div>
                                <div class="bg-white/10 border border-white/15 rounded-xl px-2.5 py-1.5 min-w-[52px] text-center">
                                    <div class="text-base sm:text-lg font-black leading-none tabular-nums" data-cd="hours">00</div>
                                    <div class="text-[9px] font-bold uppercase tracking-wider text-red-200 mt-1">Jam</div>
                                </div>
                                <div class="bg-white/10 border border-white/15 rounded-xl px-2.5 py-1.5 min-w-[52px] text-center">
                                    <div class="text-base sm:text-lg font-black leading-none tabular-nums" data-cd="minutes">00</div>
                                    <div class="text-[9px] font-bold uppercase tracking-wider text-red-200 mt-1">Menit</div>
                                </div>
                                <div class="bg-white/10 border border-white/15 rounded-xl px-2.5 py-1.5 min-w-[52px] text-center">
                                    <div class="text-base sm:text-lg font-black leading-none tabular-nums" data-cd="seconds">00</div>
                                    <div class="text-[9px] font-bold uppercase tracking-wider text-red-200 mt-1">Detik</div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Action Buttons -->
                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        @if($compIsRegOpen && $compEvent->isRegisterButtonVisible())
                            <a href="{{ route('lomba.register') }}" class="inline-flex items-center justify-center gap-2 bg-pmr-primary hover:bg-pmr-dark text-white font-extrabold text-xs uppercase tracking-wider px-6 py-3.5 rounded-xl shadow-lg shadow-red-900/20 transition transform hover:-translate-y-0.5">
                                <span>Daftar Lomba Sekarang</span>
                                <i class="fa-solid fa-arrow-right text-[11px]"></i>
                            </a>
                        @endif

                        <a href="{{ route('lomba.index') }}" class="inline-flex items-center justify-center gap-2 bg-white hover:bg-slate-50 text-slate-800 border border-slate-300 font-bold text-xs px-5 py-3.5 rounded-xl transition">
                            <i class="fa-regular fa-file-lines text-pmr-primary"></i>
                            <span>Lihat Detail &amp; Juknis</span>
                        </a>

                        @if($compEvent->isStatusButtonVisible())
                            <a href="{{ route('lomba.status') }}" class="sm:ml-auto inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 hover:text-pmr-primary transition">
                                <span>Cek Status Pendaftaran</span>
                                <i class="fa-solid fa-chevron-right text-[10px]"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Integrated Official Sponsors & Partners Showcase -->
        @if(isset($scheduledCompetitionSponsors) && $scheduledCompetitionSponsors->isNotEmpty())
            <div class="mt-6 bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-7">
                <div class="flex items-center justify-center gap-4 mb-6">
                    <div class="h-px flex-1 bg-gradient-to-r from-transparent via-slate-200 to-slate-200"></div>
                    <div class="inline-flex items-center gap-2 text-[11px] font-extrabold uppercase tracking-[0.15em] text-slate-500 text-center">
                        <i class="fa-solid fa-star text-pmr-primary text-xs"></i>
                        <span>Didukung Oleh &amp; Sponsor Resmi Kegiatan</span>
                    </div>
                    <div class="h-px flex-1 bg-gradient-to-l from-transparent via-slate-200 to-slate-200"></div>
                </div>

                <div class="space-y-6">
                    @if($mainSponsors->isNotEmpty())
                        <div class="flex flex-wrap items-stretch justify-center gap-4 sm:gap-5">
                            @foreach($mainSponsors as $sponsor)
                                @php $tag = $sponsor->website_url ? 'a' : 'div'; @endphp
                                <{{ $tag }}
                                    @if($sponsor->website_url) href="{{ $sponsor->website_url }}" target="_blank" rel="noopener noreferrer" @endif
                                    class="relative group bg-gradient-to-b from-white to-amber-50/70 border border-amber-300/90 hover:border-amber-400 rounded-2xl px-6 pt-6 pb-4 w-[calc(50%-0.5rem)] sm:w-[230px] md:w-[260px] flex flex-col items-center justify-center text-center gap-2.5 shadow-xs hover:shadow-md transition"
                                    title="{{ $sponsor->name }}{{ $sponsor->subtitle ? ' — '.$sponsor->subtitle : '' }}">
                                    <span class="absolute -top-2.5 left-1/2 -translate-x-1/2 bg-amber-500 text-white text-[9px] font-black uppercase tracking-widest px-3 py-0.5 rounded-full whitespace-nowrap shadow-2xs">
                                        Sponsor Utama
                                    </span>
                                    <div class="h-16 sm:h-20 w-full flex items-center justify-center">
                                        <img src="{{ $sponsor->logo_url }}" alt="{{ $sponsor->name }}" class="max-h-16 sm:max-h-20 max-w-full w-auto object-contain group-hover:scale-105 transition-transform duration-200">
                                    </div>
                                    <div class="w-full min-w-0 pt-1 border-t border-amber-200/60">
                                        <div class="text-xs sm:text-sm font-extrabold text-slate-900 leading-tight truncate">{{ $sponsor->name }}</div>
                                        @if($sponsor->subtitle)
                                            <div class="text-[10px] font-semibold text-slate-500 truncate mt-0.5">{{ $sponsor->subtitle }}</div>
                                        @endif
                                    </div>
                                </{{ $tag }}>
                            @endforeach
                        </div>
                    @endif

                    @if($otherSponsors->isNotEmpty())
                        <div class="flex flex-wrap items-stretch justify-center gap-3 sm:gap-3.5">
                            @foreach($otherSponsors as $sponsor)
                                @php $tag = $sponsor->website_url ? 'a' : 'div'; @endphp
                                <{{ $tag }}
                                    @if($sponsor->website_url) href="{{ $sponsor->website_url }}" target="_blank" rel="noopener noreferrer" @endif
                                    class="group bg-slate-50/90 hover:bg-white border border-slate-200/90 hover:border-slate-300 rounded-2xl px-3.5 py-3.5 w-[calc(50%-0.375rem)] sm:w-[152px] md:w-[164px] flex flex-col items-center justify-center text-center gap-2 transition shadow-2xs hover:shadow-sm"
                                    title="{{ $sponsor->name }}{{ $sponsor->subtitle ? ' — '.$sponsor->subtitle : '' }}">
                                    <div class="h-12 sm:h-14 w-full flex items-center justify-center">
                                        <img src="{{ $sponsor->logo_url }}" alt="{{ $sponsor->name }}" class="max-h-12 sm:max-h-14 max-w-full w-auto object-contain group-hover:scale-105 transition-transform duration-200">
                                    </div>
                                    <div class="w-full min-w-0">
                                        <div class="text-[11px] font-bold text-slate-700 leading-tight truncate">{{ $sponsor->name }}</div>
                                    </div>
                                </{{ $tag }}>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div>
</section>
@endif

<!-- 3 Program Unggulan / Pilar Layanan -->
<section class="py-12 sm:py-20 bg-slate-100/70 border-y border-slate-200/80">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-3xl mx-auto mb-10 sm:mb-16">
            <div class="text-pmr-primary font-bold text-xs uppercase tracking-widest mb-2">{{ $homePillars?->display_tagline ?? 'Pilar Aksi Kemanusiaan' }}</div>
            <h2 class="text-2xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">{{ $homePillars?->display_headline ?? 'Program Unggulan PMR Wira' }}</h2>
            <p class="text-slate-600 text-xs sm:text-sm mt-2 sm:mt-3">{{ $homePillars?->display_body_text ?? 'Tiga bidang layanan utama yang menjadi denyut nadi pengabdian kami di lingkungan SMAN 1 Ciawi.' }}</p>
        </div>

        @php
            $displayPrograms = $homePillars?->display_programs ?? [
                [
                    'icon' => 'fa-solid fa-droplet',
                    'title' => 'Donor Darah Sukarela',
                    'description' => 'Edukasi pentingnya donor darah bagi remaja usia 17 tahun ke atas serta aksi donor darah berkala bekerja sama dengan PMI Kabupaten Bogor.',
                    'button_text' => 'Cek Stok & Jadwal',
                    'button_url' => route('donor-darah'),
                ],
                [
                    'icon' => 'fa-solid fa-kit-medical',
                    'title' => 'Pertolongan Pertama (PP)',
                    'description' => 'Pelatihan intensif pembalutan, pembidaian, RJP/CPR, dan evakuasi korban untuk memastikan keselamatan di setiap kegiatan sekolah.',
                    'button_text' => 'Lihat Modul & Kegiatan',
                    'button_url' => route('kegiatan'),
                ],
                [
                    'icon' => 'fa-solid fa-shield-halved',
                    'title' => 'Siaga Bencana & Sosial',
                    'description' => 'Simulasi evakuasi gempa, sekolah aman bencana, serta penggalangan donasi dan bakti sosial untuk warga terdampak musibah.',
                    'button_text' => 'Panduan Mitigasi',
                    'button_url' => route('artikel.index') . '?kategori=kesiapsiagaan-bencana',
                ],
            ];
        @endphp

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 sm:gap-8">
            @foreach($displayPrograms as $prog)
            <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-sm hover:shadow-xl border border-slate-200/60 transition duration-300 flex flex-col">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-red-50 text-pmr-primary flex items-center justify-center text-2xl sm:text-3xl mb-4 sm:mb-6 shadow-inner">
                    <i class="{{ $prog['icon'] ?? 'fa-solid fa-star' }}"></i>
                </div>
                <h3 class="text-lg sm:text-xl font-bold text-slate-800 mb-2 sm:mb-3">{{ $prog['title'] ?? '' }}</h3>
                <p class="text-slate-600 text-xs sm:text-sm leading-relaxed mb-6 flex-grow">
                    {{ $prog['description'] ?? '' }}
                </p>
                <a href="{{ $prog['button_url'] ?? '#' }}" class="text-pmr-primary font-bold text-xs uppercase tracking-wider flex items-center gap-1.5 hover:gap-2.5 transition-all">
                    {{ $prog['button_text'] ?? 'Lihat Selengkapnya' }} <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>
            @endforeach
        </div>
    </div>
</section>

<!-- Showcase Prestasi & Rekam Jejak Juara Section -->
@if(isset($featuredAchievements) && $featuredAchievements->count() > 0)
<section class="py-16 sm:py-24 bg-gradient-to-b from-stone-900 via-stone-950 to-stone-900 text-white relative overflow-hidden">
    <!-- Glow ambient effects -->
    <div class="absolute top-0 left-1/4 w-96 h-96 bg-amber-500/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute bottom-0 right-1/4 w-96 h-96 bg-red-600/10 rounded-full blur-3xl pointer-events-none"></div>

    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-end mb-10 sm:mb-14 gap-4">
            <div>
                <div class="inline-flex items-center gap-2 bg-amber-500/15 border border-amber-500/30 px-3.5 py-1.5 rounded-full text-[11px] font-bold text-amber-300 uppercase tracking-widest mb-3 shadow-inner">
                    <i class="fa-solid fa-trophy text-amber-400"></i> Etalase Prestasi & Kejuaraan
                </div>
                <h2 class="text-2xl sm:text-4xl font-extrabold text-white tracking-tight leading-tight">
                    Rekam Jejak Prestasi & Kebanggaan Relawan
                </h2>
                <p class="text-stone-300 text-xs sm:text-sm mt-2 max-w-2xl leading-relaxed">
                    Dedikasi, ketangkasan, dan jiwa kemanusiaan anggota PMR Wira SMAN 1 Ciawi yang terbukti dalam berbagai ajang kejuaraan bergengsi.
                </p>
            </div>
            <a href="{{ url('/prestasi') }}" class="inline-flex items-center gap-2 bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700 text-stone-950 font-extrabold text-xs sm:text-sm px-6 py-3.5 rounded-xl shadow-lg shadow-amber-500/20 transition-all transform hover:-translate-y-0.5 whitespace-nowrap">
                <span>Lihat Seluruh Prestasi</span>
                <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 sm:gap-8">
            @foreach($featuredAchievements as $ach)
                <div class="group bg-stone-900/80 rounded-3xl overflow-hidden border border-amber-500/20 hover:border-amber-400/50 shadow-xl hover:shadow-2xl hover:shadow-amber-500/10 transition-all duration-300 flex flex-col">
                    <!-- Image Wrapper -->
                    <div class="relative h-56 sm:h-64 bg-stone-950 overflow-hidden">
                        <img src="{{ $ach->trophy_image_url }}" alt="{{ $ach->title }}" class="w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-500">
                        <div class="absolute inset-0 bg-gradient-to-t from-stone-950 via-stone-950/40 to-transparent"></div>
                        
                        <!-- Badges -->
                        <div class="absolute top-3.5 left-3.5 flex flex-wrap gap-2">
                            <span class="px-3 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider {{ $ach->rank_badge_class }} shadow-lg">
                                {{ $ach->rank }}
                            </span>
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-black/60 text-stone-200 backdrop-blur-md border border-white/10">
                                {{ $ach->level }}
                            </span>
                        </div>

                        <!-- Date Badge -->
                        <div class="absolute bottom-3 left-4 text-xs text-stone-300 flex items-center gap-1.5 font-medium">
                            <i class="fa-regular fa-calendar text-amber-400"></i>
                            <span>{{ $ach->event_date->translatedFormat('d F Y') }}</span>
                        </div>

                        @if($ach->gallery_images && count($ach->gallery_images) > 0)
                            <div class="absolute bottom-3 right-4 bg-black/60 backdrop-blur-md px-2.5 py-1 rounded-full text-[10px] font-bold text-amber-300 border border-amber-500/30 flex items-center gap-1">
                                <i class="fa-solid fa-camera"></i>
                                <span>{{ count($ach->gallery_images) }} Foto</span>
                            </div>
                        @endif
                    </div>

                    <!-- Content -->
                    <div class="p-6 flex flex-col flex-grow">
                        <div class="text-[11px] font-bold text-amber-400 uppercase tracking-widest mb-1.5">
                            {{ $ach->event_name }}
                        </div>
                        <h3 class="text-base sm:text-lg font-bold text-white mb-2 leading-snug group-hover:text-amber-300 transition-colors">
                            <a href="{{ url('/prestasi') }}">{{ $ach->title }}</a>
                        </h3>
                        <p class="text-stone-400 text-xs leading-relaxed mb-4 line-clamp-2">
                            {{ $ach->description }}
                        </p>

                        <!-- Organizer & Action -->
                        <div class="pt-4 border-t border-stone-800/80 mt-auto flex items-center justify-between text-xs text-stone-400">
                            <span class="truncate max-w-[180px]">
                                <i class="fa-solid fa-building-columns text-stone-500 mr-1"></i> {{ $ach->organizer ?? 'PMR Wira SMAN 1 Ciawi' }}
                            </span>
                            <a href="{{ url('/prestasi') }}" class="text-amber-400 group-hover:text-amber-300 font-bold flex items-center gap-1 hover:underline">
                                Detail <i class="fa-solid fa-angle-right text-[10px]"></i>
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<!-- Latest Articles Section (Matching Mockup 07) -->
<section class="py-12 sm:py-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-end mb-8 sm:mb-12 gap-3 sm:gap-4">
        <div>
            <div class="text-pmr-primary font-bold text-xs uppercase tracking-widest mb-1.5">Pusat Edukasi & Publikasi</div>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Artikel & Tips P3K Terkini</h2>
        </div>
        <a href="{{ route('artikel.index') }}" class="text-pmr-primary hover:text-pmr-dark font-bold text-xs sm:text-sm flex items-center gap-2">
            Lihat Semua Artikel <i class="fa-solid fa-arrow-right"></i>
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 sm:gap-8">
        @forelse ($latestArticles as $art)
            <article class="bg-white rounded-3xl overflow-hidden shadow-sm hover:shadow-xl border border-slate-100 transition duration-300 flex flex-col">
                <div class="relative h-44 sm:h-48 overflow-hidden bg-slate-100">
                    <img src="{{ $art->thumbnail ?: '/mockups/07_artikel.jpg' }}" alt="{{ $art->title }}" class="w-full h-full object-cover transform hover:scale-105 transition duration-300">
                    <div class="absolute top-3.5 left-3.5 bg-pmr-primary text-white text-[10px] sm:text-[11px] font-bold px-3 py-1 rounded-full shadow">
                        {{ $art->category->name ?? 'Edukasi' }}
                    </div>
                </div>
                <div class="p-5 sm:p-6 flex flex-col flex-grow">
                    <div class="flex items-center gap-3 text-xs text-slate-400 mb-2.5 sm:mb-3">
                        <span><i class="fa-regular fa-calendar mr-1"></i> {{ $art->published_at ? $art->published_at->format('d M Y') : date('d M Y') }}</span>
                        <span>&bull;</span>
                        <span><i class="fa-regular fa-clock mr-1"></i> {{ $art->estimated_reading_time }}</span>
                    </div>
                    <h3 class="font-bold text-slate-900 text-base sm:text-lg mb-2.5 leading-snug hover:text-pmr-primary transition">
                        <a href="{{ route('artikel.show', $art->slug) }}">{{ $art->title }}</a>
                    </h3>
                    <p class="text-slate-600 text-xs leading-relaxed mb-4 sm:mb-6 flex-grow line-clamp-3">
                        {{ $art->excerpt ?: Str::limit(strip_tags($art->body), 110) }}
                    </p>
                    <a href="{{ route('artikel.show', $art->slug) }}" class="text-pmr-primary font-bold text-xs uppercase tracking-wider flex items-center gap-1.5 hover:gap-2.5 transition-all">
                        Baca Selengkapnya <i class="fa-solid fa-angle-right text-xs"></i>
                    </a>
                </div>
            </article>
        @empty
            <div class="col-span-3 text-center py-12 text-slate-400">
                Belum ada artikel yang dipublikasikan.
            </div>
        @endforelse
    </div>
</section>

<!-- Call to Action Banner -->
<section class="py-12 sm:py-16 gradient-pmr text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h2 class="text-2xl sm:text-4xl font-extrabold mb-3 sm:mb-4 tracking-tight">Siap Menjadi Bagian dari Anggota PMR ?</h2>
        <p class="text-red-100 max-w-2xl mx-auto text-xs sm:text-base mb-6 sm:mb-8 leading-relaxed">
            Pendaftaran calon relawan PMR Wira SMAN 1 Ciawi periode Ragana Dwi Pantara 2026/2027 telah dibuka secara daring. Daftarkan diri Anda sekarang tanpa dipungut biaya!
        </p>
        <a href="{{ route('kontak') }}#daftar" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-white text-pmr-primary hover:bg-red-50 font-bold px-6 sm:px-8 py-3.5 sm:py-4 rounded-full shadow-2xl text-xs sm:text-sm uppercase tracking-wider transition transform active:scale-95">
            <i class="fa-solid fa-clipboard-check text-red-600"></i> Isi Formulir Pendaftaran Online
        </a>
    </div>
</section>

@if(isset($activePopupBanner) && $activePopupBanner)
    <!-- Modal Popup Banner Iklan / Pengumuman (Sesuai Mockup) -->
    <div id="home-popup-banner-modal" class="fixed inset-0 z-[60] bg-stone-950/85 backdrop-blur-md hidden flex items-center justify-center p-3 sm:p-6 md:p-8 select-none animate-in fade-in duration-300">
        
        <!-- Modal Card Container (Enlarged for High Impact & Readability) -->
        <div class="relative bg-stone-900 border border-amber-500/40 rounded-3xl max-w-xl sm:max-w-2xl md:max-w-3xl lg:max-w-4xl w-full max-h-[94vh] shadow-2xl overflow-y-auto flex flex-col p-4 sm:p-6 md:p-8 text-center animate-in zoom-in-95 duration-300">
            
            <!-- Tombol Close (X) di Pojok Kanan Atas -->
            <button type="button" onclick="closeHomePopupBanner()" class="absolute top-3.5 right-3.5 sm:top-5 sm:right-5 w-9 h-9 sm:w-11 sm:h-11 rounded-full bg-stone-950/80 hover:bg-white text-white hover:text-stone-950 flex items-center justify-center transition text-base sm:text-lg z-30 shadow-xl border border-white/20" title="Tutup Pengumuman">
                <i class="fa-solid fa-xmark"></i>
            </button>

            <!-- Badge Pengumuman Resmi -->
            <div class="mb-3 sm:mb-4">
                <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-pmr-primary text-white text-[11px] sm:text-xs font-black uppercase tracking-wider shadow-md border border-red-400/40">
                    <i class="fa-solid fa-bullhorn text-amber-300 text-xs sm:text-sm"></i> Pengumuman Resmi
                </span>
            </div>

            <!-- Konten Gambar Banner (Dapat Diklik jika ada target_url) -->
            <div class="rounded-2xl overflow-hidden bg-stone-950 border border-white/10 shadow-2xl mb-4 sm:mb-6 relative group {{ !empty($activePopupBanner->target_url) ? 'cursor-pointer' : '' }}">
                @if(!empty($activePopupBanner->target_url))
                    <a href="{{ route('popup-banner.click', $activePopupBanner->id) }}" {{ $activePopupBanner->open_in_new_tab ? 'target=_blank' : '' }} onclick="recordPopupClick()" class="block">
                        <img src="{{ $activePopupBanner->image_url }}" alt="{{ $activePopupBanner->title }}" class="w-full h-auto max-h-[68vh] sm:max-h-[72vh] md:max-h-[76vh] object-contain mx-auto group-hover:scale-[1.01] transition-transform duration-300">
                    </a>
                @else
                    <img src="{{ $activePopupBanner->image_url }}" alt="{{ $activePopupBanner->title }}" class="w-full h-auto max-h-[68vh] sm:max-h-[72vh] md:max-h-[76vh] object-contain mx-auto">
                @endif
            </div>

            <!-- Judul Pengumuman -->
            @if($activePopupBanner->title)
                <h3 class="text-base sm:text-lg md:text-xl font-black text-white leading-snug mb-4 px-2">
                    {{ $activePopupBanner->title }}
                </h3>
            @endif

            <!-- Tombol Aksi: Sesuai Permintaan User (Hanya Tombol Info & Tombol Lewati/Tutup) -->
            <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-1">
                @if(!empty($activePopupBanner->target_url))
                    <!-- Tombol Info Lebih Lanjut -->
                    <a href="{{ route('popup-banner.click', $activePopupBanner->id) }}" {{ $activePopupBanner->open_in_new_tab ? 'target=_blank' : '' }} onclick="recordPopupClick()" class="w-full sm:w-auto px-8 py-3.5 rounded-2xl bg-pmr-primary hover:bg-pmr-dark text-white text-xs sm:text-sm font-black uppercase tracking-wider transition shadow-xl shadow-red-950/40 flex items-center justify-center gap-2.5 transform hover:-translate-y-0.5">
                        <span>{{ $activePopupBanner->button_text ?: 'Info Lebih Lanjut' }}</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                @endif

                <!-- Tombol Lewati & Tutup (Dengan Countdown Otomatis 30 Detik) -->
                <button type="button" onclick="closeHomePopupBanner()" class="w-full sm:w-auto px-7 py-3.5 rounded-2xl bg-white/15 hover:bg-white/25 text-stone-200 hover:text-white text-xs sm:text-sm font-bold transition border border-white/20 inline-flex items-center justify-center gap-2.5">
                    <span>Lewati & Tutup</span>
                    <span id="popup-auto-close-timer" class="text-[11px] px-2 py-0.5 rounded-full bg-white/20 text-white font-mono font-bold" title="Otomatis tertutup dalam 30 detik">30s</span>
                </button>
            </div>

            <!-- Progress Bar Indikator 30 Detik -->
            <div class="w-full bg-white/10 h-1 rounded-full overflow-hidden mt-3" title="Otomatis tertutup dalam 30 detik">
                <div id="popup-progress-bar" class="h-full bg-gradient-to-r from-amber-400 to-amber-500 transition-all duration-1000 ease-linear" style="width: 100%;"></div>
            </div>

            <!-- Checkbox Opsi Cerdas: Jangan Tampilkan Lagi Hari Ini -->
            <div class="mt-4 pt-3 border-t border-white/10 flex items-center justify-center">
                <label class="inline-flex items-center gap-2 text-xs sm:text-sm text-stone-400 cursor-pointer hover:text-stone-300">
                    <input type="checkbox" id="dont-show-again-checkbox" class="w-4 h-4 rounded text-pmr-primary bg-stone-800 border-stone-700 focus:ring-pmr-primary">
                    <span>Jangan tampilkan lagi hari ini</span>
                </label>
            </div>

        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
    let currentSlide = 0;
    const slides = document.querySelectorAll('.hero-slide-item');
    const dots = document.querySelectorAll('.hero-dot');
    const totalSlides = slides.length;
    let slideInterval = null;

    function showSlide(index) {
        if (totalSlides <= 1) return;

        if (index >= totalSlides) currentSlide = 0;
        else if (index < 0) currentSlide = totalSlides - 1;
        else currentSlide = index;

        slides.forEach((slide, i) => {
            if (i === currentSlide) {
                slide.classList.remove('opacity-0', 'pointer-events-none');
                slide.classList.add('opacity-100', 'active');
            } else {
                slide.classList.remove('opacity-100', 'active');
                slide.classList.add('opacity-0', 'pointer-events-none');
            }
        });

        dots.forEach((dot, i) => {
            if (i === currentSlide) {
                dot.classList.add('bg-white', 'w-8');
                dot.classList.remove('bg-white/40');
            } else {
                dot.classList.remove('bg-white', 'w-8');
                dot.classList.add('bg-white/40');
            }
        });
    }

    function nextHeroSlide() {
        showSlide(currentSlide + 1);
        resetAutoSlide();
    }

    function prevHeroSlide() {
        showSlide(currentSlide - 1);
        resetAutoSlide();
    }

    function goHeroSlide(index) {
        showSlide(index);
        resetAutoSlide();
    }

    function startAutoSlide() {
        if (totalSlides > 1) {
            slideInterval = setInterval(() => {
                showSlide(currentSlide + 1);
            }, 6000);
        }
    }

    function resetAutoSlide() {
        if (slideInterval) clearInterval(slideInterval);
        startAutoSlide();
    }

    document.addEventListener('DOMContentLoaded', () => {
        startAutoSlide();

        // Popup Banner Logic (Auto Delay, 30s Auto Dismiss & Tracking)
        @if(isset($activePopupBanner) && $activePopupBanner)
            const popupBannerId = {{ $activePopupBanner->id }};
            const storageKey = 'pmr_popup_closed_' + popupBannerId;
            const lastClosed = localStorage.getItem(storageKey);
            const now = new Date().getTime();
            const oneDay = 24 * 60 * 60 * 1000;

            const urlParams = new URLSearchParams(window.location.search);
            const forceShow = urlParams.has('show_popup') || urlParams.has('popup') || urlParams.has('preview');

            @auth
            const shouldShow = true;
            @else
            const shouldShow = forceShow || (!lastClosed || (now - parseInt(lastClosed)) > oneDay);
            @endauth

            if (shouldShow) {
                setTimeout(() => {
                    const modal = document.getElementById('home-popup-banner-modal');
                    if (modal) {
                        modal.classList.remove('hidden');
                        startPopupAutoCloseTimer();
                        
                        // Kirim impression tracking secara silent via background fetch
                        fetch("{{ route('popup-banner.impression', $activePopupBanner->id) }}", {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Content-Type': 'application/json'
                            }
                        }).catch(() => {});
                    }
                }, 800);
            }
        @endif
    });

    let popupAutoCloseTimer = null;
    let popupSecondsRemaining = 30;

    function startPopupAutoCloseTimer() {
        clearPopupAutoCloseTimer();
        popupSecondsRemaining = 30;
        updatePopupTimerDisplay();

        popupAutoCloseTimer = setInterval(() => {
            popupSecondsRemaining--;
            updatePopupTimerDisplay();

            if (popupSecondsRemaining <= 0) {
                clearPopupAutoCloseTimer();
                closeHomePopupBanner();
            }
        }, 1000);
    }

    function updatePopupTimerDisplay() {
        const timerBadge = document.getElementById('popup-auto-close-timer');
        const progressBar = document.getElementById('popup-progress-bar');
        if (timerBadge) {
            timerBadge.textContent = Math.max(0, popupSecondsRemaining) + 's';
        }
        if (progressBar) {
            const pct = Math.max(0, (popupSecondsRemaining / 30) * 100);
            progressBar.style.width = pct + '%';
        }
    }

    function clearPopupAutoCloseTimer() {
        if (popupAutoCloseTimer) {
            clearInterval(popupAutoCloseTimer);
            popupAutoCloseTimer = null;
        }
    }

    function closeHomePopupBanner() {
        clearPopupAutoCloseTimer();
        const modal = document.getElementById('home-popup-banner-modal');
        if (modal) {
            modal.classList.add('hidden');
        }

        @if(isset($activePopupBanner) && $activePopupBanner)
            const checkbox = document.getElementById('dont-show-again-checkbox');
            if (checkbox && checkbox.checked) {
                localStorage.setItem('pmr_popup_closed_{{ $activePopupBanner->id }}', new Date().getTime().toString());
            }
        @endif
    }

    function recordPopupClick() {
        clearPopupAutoCloseTimer();
        closeHomePopupBanner();
    }

    // Live Countdown untuk Section Pengumuman Lomba di Beranda
    (function initHomeCompetitionCountdown() {
        const el = document.getElementById('home-competition-countdown');
        if (!el) return;

        const targetStr = el.getAttribute('data-target');
        if (!targetStr) return;

        const targetTime = new Date(targetStr).getTime();
        if (isNaN(targetTime)) return;

        const daysEl = el.querySelector('[data-cd="days"]');
        const hoursEl = el.querySelector('[data-cd="hours"]');
        const minutesEl = el.querySelector('[data-cd="minutes"]');
        const secondsEl = el.querySelector('[data-cd="seconds"]');

        const pad = (n) => String(Math.max(0, Math.floor(n))).padStart(2, '0');

        function tick() {
            const diff = targetTime - Date.now();
            if (diff <= 0) {
                if (daysEl) daysEl.textContent = '00';
                if (hoursEl) hoursEl.textContent = '00';
                if (minutesEl) minutesEl.textContent = '00';
                if (secondsEl) secondsEl.textContent = '00';
                return;
            }

            const days = diff / (1000 * 60 * 60 * 24);
            const hours = (diff / (1000 * 60 * 60)) % 24;
            const minutes = (diff / (1000 * 60)) % 60;
            const seconds = (diff / 1000) % 60;

            if (daysEl) daysEl.textContent = pad(days);
            if (hoursEl) hoursEl.textContent = pad(hours);
            if (minutesEl) minutesEl.textContent = pad(minutes);
            if (secondsEl) secondsEl.textContent = pad(seconds);
        }

        tick();
        setInterval(tick, 1000);
    })();
</script>
@endpush
