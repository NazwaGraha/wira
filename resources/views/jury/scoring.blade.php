@extends('jury.layout')

@section('title', 'Form Penilaian: ' . $category->name . ' (' . $category->level . ')')

@push('styles')
<style>
    .pill-active-theme {
        {!! $pillActiveStyle ?? '' !!}
    }
    .input-time-lg {
        font-size: 1.65rem !important;
        line-height: 1 !important;
    }
    .no-native-spinner::-webkit-outer-spin-button,
    .no-native-spinner::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .no-native-spinner {
        -moz-appearance: textfield;
        appearance: textfield;
    }
</style>
@endpush

@section('content')
@php
    $catName = strtolower($category->name);
    $catCode = strtoupper($category->code ?? '');
    $catLevel = ucfirst(strtolower($category->level ?? 'Madya'));

    $isLKTR = str_contains($catName, 'tandu') || str_contains($catName, 'lktr') || str_starts_with($catCode, 'LKTR');
    $isPRS = str_contains($catName, 'pendidikan remaja sebaya') || str_contains($catName, 'prs') || str_starts_with($catCode, 'PRS');
    $isMewarnai = str_contains($catName, 'mewarnai') || str_starts_with($catCode, 'MEWARNAI');
    $isOlim = str_contains($catName, 'olimpiade') || str_contains($catName, 'olympiade') || str_starts_with($catCode, 'OLIM');
    $isPP = str_contains($catName, 'pertolongan pertama') || str_starts_with($catCode, 'LPP') || str_starts_with($catCode, 'PP');
    $isLKCT = str_contains($catName, 'cuci tangan') || str_contains($catName, 'lkct') || str_starts_with($catCode, 'LKCT');
    $isFavorite = $category->scoring_type === 'social_engagement'
        || str_contains($catName, 'favorite')
        || str_contains($catName, 'favorit')
        || str_starts_with($catCode, 'FAV');

    // WARNA HANYA UNTUK HEADER CARD & BADGE NOMOR URUT (SESUAI PERMINTAAN USER):
    if ($catLevel === 'Mula') {
        $levelBadge = 'bg-emerald-600 text-white shadow-md shadow-emerald-950/50';
        $headerGradient = 'from-emerald-950 via-teal-950 to-slate-900 border-b border-emerald-600/40';
        $orderBadge = 'bg-emerald-600 text-white shadow';
        $activeDot = 'bg-emerald-400';
        $activeBorder = 'border-emerald-600/40';
        $subText = 'text-emerald-400';
        $accentText = 'text-emerald-400';
        $accentBorder = 'border-emerald-500';
        $accentRing = 'focus:ring-emerald-500';
        $accentBgSoft = 'bg-emerald-500/10 text-emerald-300 border-emerald-500/30';
        $pillActiveStyle = 'background: linear-gradient(135deg, #059669 0%, #047857 100%) !important; color:#fff !important; box-shadow:0 3px 8px rgba(5,150,105,0.4); border-color:#10b981 !important;';
    } elseif ($catLevel === 'Wira') {
        $levelBadge = 'bg-amber-500 text-slate-950 shadow-md shadow-amber-950/50 font-black';
        $headerGradient = 'from-amber-950 via-yellow-950 to-slate-900 border-b border-amber-600/40';
        $orderBadge = 'bg-amber-500 text-slate-950 shadow font-black';
        $activeDot = 'bg-amber-400';
        $activeBorder = 'border-amber-600/40';
        $subText = 'text-amber-400';
        $accentText = 'text-amber-400';
        $accentBorder = 'border-amber-500';
        $accentRing = 'focus:ring-amber-500';
        $accentBgSoft = 'bg-amber-500/10 text-amber-300 border-amber-500/30';
        $pillActiveStyle = 'background: linear-gradient(135deg, #d97706 0%, #b45309 100%) !important; color:#fff !important; box-shadow:0 3px 8px rgba(217,119,6,0.4); border-color:#f59e0b !important;';
    } else { // Madya (Default Biru, Persis Screenshot User)
        $levelBadge = 'bg-blue-600 text-white shadow-md shadow-blue-950/50';
        $headerGradient = 'from-sky-950 via-blue-950 to-slate-900 border-b border-blue-600/40';
        $orderBadge = 'bg-blue-600 text-white shadow';
        $activeDot = 'bg-sky-400';
        $activeBorder = 'border-blue-600/40';
        $subText = 'text-sky-400';
        $accentText = 'text-sky-400';
        $accentBorder = 'border-blue-500';
        $accentRing = 'focus:ring-blue-500';
        $accentBgSoft = 'bg-sky-500/10 text-sky-300 border-sky-500/30';
        $pillActiveStyle = 'background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%) !important; color:#fff !important; box-shadow:0 3px 8px rgba(37,99,235,0.4); border-color:#38bdf8 !important;';
    }

    $existingRubric = $existingRubric ?? [];
    $existingSubtotals = $existingSubtotals ?? [];
@endphp

<div class="flex-1 flex flex-col bg-slate-950 text-slate-100 min-h-screen pb-4">

    <!-- ================= HEADER CARD (DENGAN TEMA WARNA SESUAI TINGKATAN) ================= -->
    <div class="bg-gradient-to-r {{ $headerGradient }} px-4 pt-3 pb-3.5 shrink-0">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <a href="{{ route('jury.dashboard') }}" class="w-8 h-8 rounded-xl bg-slate-900/80 hover:bg-slate-800 flex items-center justify-center text-slate-200 text-xs border border-slate-700/60 transition active:scale-95">
                    <i class="fa-solid fa-chevron-left"></i>
                </a>
                <div class="flex items-center gap-2">
                    <div class="bg-white p-1 rounded-lg shrink-0 shadow-xs border border-slate-700/60 flex items-center justify-center">
                        <img src="{{ asset('images/logo_pmi_sman1ciawi_official.png') }}" alt="Logo PMI SMAN 1 Ciawi" class="h-6 w-auto object-contain">
                    </div>
                    <div>
                        <div class="text-[9px] font-bold {{ $subText }} flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full {{ $activeDot }} animate-ping"></span>
                            PORTAL JURI • LIVE
                        </div>
                        <h2 class="text-xs sm:text-sm font-black text-white leading-tight truncate max-w-[170px]">
                            {{ $category->name }}
                        </h2>
                    </div>
                </div>
            </div>
            <!-- Pill Badge Tingkatan (Mula=Hijau, Madya=Biru, Wira=Kuning) -->
            <span class="{{ $levelBadge }} text-[9.5px] font-black px-2.5 py-0.5 rounded-full tracking-wider uppercase">
                {{ strtoupper($category->level) }}
            </span>
        </div>

        @if ($activeTeam)
            <!-- Card Regu Aktif (Persis Seperti Cuplikan Gambar) -->
            <div class="mt-2.5 bg-slate-950/85 p-2.5 rounded-2xl border {{ $activeBorder }} flex items-center justify-between shadow-inner">
                <div class="flex items-center gap-2.5 min-w-0">
                    <!-- Pill Badge No. Urut Peserta (Mula=Hijau, Madya=Biru, Wira=Kuning) -->
                    <span class="px-2.5 py-1 rounded-xl {{ $orderBadge }} font-mono font-black text-xs shrink-0">
                        {{ $activeTeam->order_number ?: ($activeTeam->team_label ?: 'A-001') }}
                    </span>
                    <div class="min-w-0">
                        <div class="text-xs font-black text-white leading-tight truncate">
                            {{ $activeTeam->school_name ?? $activeTeam->registration?->school_name ?? $activeTeam->team_name }}
                        </div>
                        <div class="text-[9.5px] text-slate-400 mt-0.5 truncate">
                            {{ $activeTeam->team_name ?: ('Regu ' . $activeTeam->team_label) }} • Peserta {{ $teams->search(fn($item) => $item->id === $activeTeam->id) + 1 }} dari {{ $teams->count() }}
                        </div>
                    </div>
                </div>
                <button type="button" onclick="document.getElementById('carousel-teams-box').classList.toggle('hidden')" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-[10px] font-bold text-slate-200 flex items-center gap-1 border border-slate-700 shrink-0 ml-2 active:scale-95 transition">
                    <span>Ganti</span> <i class="fa-solid fa-chevron-right text-[8px]"></i>
                </button>
            </div>
        @endif
    </div>

    <!-- Alert Notifikasi -->
    @if (session('success'))
        <div class="m-3 p-3 rounded-xl bg-emerald-950/80 border border-emerald-500/40 text-emerald-300 text-xs flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-400 text-sm"></i>
                <span class="font-bold">{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-400">✕</button>
        </div>
    @endif

    @if (session('error'))
        <div class="m-3 p-3 rounded-xl bg-rose-950/80 border border-rose-500/40 text-rose-300 text-xs flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-circle-exclamation text-rose-400 text-sm"></i>
                <span class="font-bold">{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-400">✕</button>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="m-3 p-3 rounded-xl bg-rose-950/80 border border-rose-500/40 text-rose-300 text-xs shadow-xs">
            <p class="font-bold mb-1">Nilai belum tersimpan. Periksa kembali input berikut:</p>
            <ul class="list-disc pl-4 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Grid No. Urut Peserta Mobile (5 Kolom x Maks. 3 Baris / 15 Kartu per Halaman) -->
    @php
        $orderedTeams = $teams->values();
        $totalTeamsCount = $orderedTeams->count();
        $scoredTeamsCount = $isJury
            ? $juryScoresByTeam->count()
            : $orderedTeams->filter(fn ($t) => $t->scores->isNotEmpty())->count();
        $teamsPerPage = 15; // 5 kolom x 3 baris
        $teamPages = $orderedTeams->chunk($teamsPerPage);
        $totalTeamPages = max(1, $teamPages->count());
        $activeTeamIndex = $activeTeam
            ? $orderedTeams->search(fn ($t) => $t->id === $activeTeam->id)
            : 0;
        $initialTeamPage = $activeTeamIndex !== false
            ? ((int) floor($activeTeamIndex / $teamsPerPage)) + 1
            : 1;
        $isWiraLevel = $catLevel === 'Wira';
        $activePillBg = $isWiraLevel ? 'bg-slate-950/20 text-slate-950' : 'bg-black/25 text-white';
        $pageBtnActiveClass = $isWiraLevel
            ? 'bg-amber-500 text-slate-950 border-amber-400 shadow-sm'
            : ($catLevel === 'Mula'
                ? 'bg-emerald-600 text-white border-emerald-400 shadow-sm'
                : 'bg-blue-600 text-white border-sky-400 shadow-sm');
        $pageBtnInactiveClass = 'bg-slate-800 text-slate-300 border-slate-700 hover:border-slate-500';
    @endphp
    <div id="carousel-teams-box" class="bg-slate-900 border-b {{ $activeBorder }} px-3 py-3 shrink-0" data-current-page="{{ $initialTeamPage }}" data-total-pages="{{ $totalTeamPages }}">
        <div class="flex items-center justify-between gap-2 mb-2.5">
            <span class="text-[10px] font-extrabold text-slate-300 uppercase tracking-wider">PILIH NO. URUT PESERTA:</span>
            <span class="text-[10px] font-extrabold text-emerald-400 bg-emerald-950/70 border border-emerald-500/40 px-2.5 py-0.5 rounded-full tracking-wide shrink-0">
                {{ $scoredTeamsCount }} / {{ $totalTeamsCount }} DINILAI
            </span>
        </div>

        @if(isset($withdrawnTeams) && $withdrawnTeams->isNotEmpty())
            <div class="mb-2.5 px-3 py-2 rounded-xl bg-amber-500/15 border border-amber-400/40 text-amber-200 text-[11px] flex flex-wrap items-center gap-1.5">
                <i class="fa-solid fa-triangle-exclamation text-amber-400 shrink-0"></i>
                <span class="font-extrabold uppercase tracking-wide text-amber-300">Dilewati (MUNDUR/SKIP):</span>
                @foreach($withdrawnTeams as $wTeam)
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-950/70 border border-amber-400/30 font-mono font-bold text-amber-100 line-through">
                        {{ $wTeam->order_number ?: '-' }}
                    </span>
                    <span class="text-slate-300 text-[10px]">({{ $wTeam->registration?->school_name ?: $wTeam->team_name }})@if(!$loop->last),@endif</span>
                @endforeach
            </div>
        @endif

        @if ($totalTeamsCount === 0)
            <div class="text-xs text-slate-500 py-2 italic text-center bg-slate-950/50 rounded-xl border border-dashed border-slate-800">
                Belum ada regu terdaftar di cabang lomba ini.
            </div>
        @else
            @foreach ($teamPages as $pageIdx => $pageTeams)
                @php
                    $pageNum = $pageIdx + 1;
                @endphp
                <div class="team-page-grid grid grid-cols-5 gap-2 {{ $pageNum !== $initialTeamPage ? 'hidden' : '' }}" data-team-page="{{ $pageNum }}">
                    @foreach ($pageTeams as $t)
                        @php
                            $globalNumber = ($pageIdx * $teamsPerPage) + $loop->iteration;
                            $isActive = $activeTeam && $activeTeam->id === $t->id;
                            $teamScore = $isJury ? $juryScoresByTeam->get($t->id) : $t->scores->first();
                            $hasScore = $teamScore !== null;
                            $scoreVal = $hasScore ? number_format((float) $teamScore->final_score, 0) : null;
                            $badgeNo = $t->order_number ?: $globalNumber;
                        @endphp
                        <a href="{{ route('jury.scoring', ['category' => $category->id, 'team_id' => $t->id]) }}"
                            title="Peserta {{ $badgeNo }}{{ $t->school_name ? ' - ' . $t->school_name : '' }}"
                            class="relative w-full min-w-0 min-h-[58px] px-1 py-2 rounded-xl flex flex-col items-center justify-center gap-1 transition active:scale-95 select-none
                            {{ $isActive
                                ? $orderBadge . ' ring-2 ring-white/90 shadow-lg'
                                : ($hasScore
                                    ? 'bg-slate-800/95 text-white border border-emerald-500/60 hover:border-emerald-400'
                                    : 'bg-slate-950/80 text-slate-200 border border-slate-700/80 hover:border-slate-500') }}">
                            @if ($hasScore && ! $isActive)
                                <span class="absolute -top-1.5 -right-1.5 w-4 h-4 rounded-full bg-emerald-950 border border-emerald-400/90 flex items-center justify-center text-emerald-400 text-[8px] shadow-xs">
                                    <i class="fa-solid fa-check"></i>
                                </span>
                            @endif

                            <span class="font-mono-num text-[13px] font-black leading-none tracking-tight whitespace-nowrap {{ $isActive ? '' : ($hasScore ? 'text-white' : 'text-slate-200') }}">
                                {{ $badgeNo }}
                            </span>

                            @if ($isActive)
                                <span class="text-[8.5px] font-extrabold leading-none px-1.5 py-0.5 rounded-full whitespace-nowrap {{ $activePillBg }}">
                                    ● Menilai
                                </span>
                            @elseif ($hasScore)
                                <span class="font-mono-num text-[10px] font-extrabold leading-none px-1.5 py-0.5 rounded-md bg-emerald-950/90 border border-emerald-500/30 text-emerald-300 whitespace-nowrap">
                                    {{ $scoreVal }}
                                </span>
                            @else
                                <span class="text-[9.5px] font-semibold leading-none text-slate-500 whitespace-nowrap">
                                    Belum
                                </span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endforeach

            @if ($totalTeamPages > 1)
                <div class="mt-3 pt-2.5 border-t border-slate-800/90 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-1.5 overflow-x-auto scroll-hidden">
                        <button type="button" id="team-page-prev" onclick="changeTeamPage(-1)"
                            aria-label="Halaman peserta sebelumnya"
                            class="w-7 h-7 rounded-lg bg-slate-800 border border-slate-700 text-slate-200 hover:border-slate-500 disabled:opacity-35 disabled:cursor-not-allowed flex items-center justify-center text-[11px] shrink-0 active:scale-95 transition">
                            <i class="fa-solid fa-chevron-left"></i>
                        </button>

                        @for ($p = 1; $p <= $totalTeamPages; $p++)
                            @php
                                $rangeStart = (($p - 1) * $teamsPerPage) + 1;
                                $rangeEnd = min($p * $teamsPerPage, $totalTeamsCount);
                            @endphp
                            <button type="button"
                                onclick="goToTeamPage({{ $p }})"
                                data-team-page-btn="{{ $p }}"
                                data-active-class="{{ $pageBtnActiveClass }}"
                                data-inactive-class="{{ $pageBtnInactiveClass }}"
                                class="px-2.5 h-7 rounded-lg border text-[11px] font-extrabold whitespace-nowrap shrink-0 active:scale-95 transition {{ $p === $initialTeamPage ? $pageBtnActiveClass : $pageBtnInactiveClass }}">
                                {{ $rangeStart }}–{{ $rangeEnd }}
                            </button>
                        @endfor

                        <button type="button" id="team-page-next" onclick="changeTeamPage(1)"
                            aria-label="Halaman peserta berikutnya"
                            class="w-7 h-7 rounded-lg bg-slate-800 border border-slate-700 text-slate-200 hover:border-slate-500 disabled:opacity-35 disabled:cursor-not-allowed flex items-center justify-center text-[11px] shrink-0 active:scale-95 transition">
                            <i class="fa-solid fa-chevron-right"></i>
                        </button>
                    </div>

                    <span id="team-page-indicator" class="text-[10px] font-bold text-slate-400 whitespace-nowrap shrink-0">
                        Hal {{ $initialTeamPage }} / {{ $totalTeamPages }}
                    </span>
                </div>
            @endif
        @endif
    </div>

    @if ($activeTeam)
        <!-- ================= BAGIAN DOKUMENTASI FOTO (DEPAN/BELAKANG + HP JADUL) ================= -->
        @include('jury.partials.camera-card', ['cameraTeam' => $activeTeam, 'cameraPhotos' => $activePhotos])

        <!-- ================= FORM PENILAIAN GRID SESUAI KATEGORI (DARK SLATE NETRAL) ================= -->
        <form id="scoring-form" action="{{ route('jury.save-score', ['category' => $category->id, 'team' => $activeTeam->id]) }}" method="POST" novalidate class="p-3 space-y-3 flex-1">
            @csrf

            <div id="score-save-feedback" hidden role="alert" class="p-3 rounded-xl bg-rose-950/80 border border-rose-500/40 text-rose-300 text-xs"></div>

            <!-- Hidden Inputs Penampung Skor & Waktu -->
            <input type="hidden" name="final_score" id="input-final-score" value="{{ old('final_score', $activeScore ? $activeScore->final_score : '0') }}">
            <input type="hidden" name="minutes" id="input-minutes" value="{{ old('minutes', $recordedMinutes) }}">
            <input type="hidden" name="seconds" id="input-seconds" value="{{ old('seconds', $recordedSeconds) }}">

            @if ($isLKTR)
                <!-- ========================================================================= -->
                <!-- 1. RUBRIK KETANGKASAN TANDU REGULER (LKTR) - MOBILE OPTIMIZED -->
                <!-- ========================================================================= -->

                @php
                    $ketepatanItems = [
                        ['num' => 1, 'key' => 'ketepatan_1', 'label' => '1. Bentuk Simetris', 'desc' => 'Kerapihan bentuk tandu seimbang kiri & kanan', 'opts' => [14, 28, 43], 'ranges' => ['0-14', '15-28', '29-43'], 'max' => 43],
                        ['num' => 2, 'key' => 'ketepatan_2', 'label' => '2. Jarak ikatan jangkar sejajar', 'desc' => 'Simetri posisi ikatan jangkar seberang palang', 'opts' => [14, 28, 43], 'ranges' => ['0-14', '15-28', '29-43'], 'max' => 43],
                        ['num' => 3, 'key' => 'ketepatan_3', 'label' => '3. Ikatan mati 4', 'desc' => 'Ketepatan simpul mati pada 4 sudut bambu', 'opts' => [14, 28, 43], 'ranges' => ['0-14', '15-28', '29-43'], 'max' => 43],
                        ['num' => 4, 'key' => 'ketepatan_4', 'label' => '4. Ikatan jangkar 7', 'desc' => 'Ketepatan 7 ikatan jangkar sepanjang tandu', 'opts' => [14, 28, 43], 'ranges' => ['0-14', '15-28', '29-43'], 'max' => 43],
                        ['num' => 5, 'key' => 'ketepatan_5', 'label' => '5. Tali tubuh', 'desc' => 'Pemasangan tali tubuh pengaman korban', 'opts' => [14, 28, 43], 'ranges' => ['0-14', '15-28', '29-43'], 'max' => 43],
                        ['num' => 6, 'key' => 'ketepatan_6', 'label' => '6. Sisa bambu pendek & panjang', 'desc' => 'Ketepatan ukuran sisa ujung bambu standar', 'opts' => [14, 28, 43], 'ranges' => ['0-14', '15-28', '29-43'], 'max' => 43],
                        ['num' => 7, 'key' => 'ketepatan_7', 'label' => '7. Mitela Presisi rapih', 'desc' => 'Kerapihan lipatan & kekencangan mitela', 'opts' => [14, 28, 43], 'ranges' => ['0-14', '15-28', '29-43'], 'max' => 43],
                    ];

                    $kekuatanItems = [
                        ['num' => 1, 'key' => 'kekuatan_1', 'label' => '1. Kekuatan Jaring / tali jangkar', 'desc' => 'Kekokohan anyaman jaring saat diuji beban', 'opts' => [44, 88, 133], 'ranges' => ['0-44', '45-88', '89-133'], 'max' => 133],
                        ['num' => 2, 'key' => 'kekuatan_2', 'label' => '2. Kekuatan bambu pendek (diputar)', 'desc' => 'Uji puntir pada bambu palang pendek', 'opts' => [44, 88, 133], 'ranges' => ['0-44', '45-88', '89-133'], 'max' => 133],
                        ['num' => 3, 'key' => 'kekuatan_3', 'label' => '3. Kekuatan bambu panjang (diputar/goyang)', 'desc' => 'Uji goyang & puntir pada bambu utama', 'opts' => [44, 88, 133], 'ranges' => ['0-44', '45-88', '89-133'], 'max' => 133],
                    ];
                @endphp

                <!-- BANNER INFO: NILAI DAPAT DIKETIK LANGSUNG -->
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-2.5 flex items-center gap-2.5 shadow-xs">
                    <div class="w-7 h-7 rounded-xl bg-slate-800 flex items-center justify-center text-xs {{ $accentText }} shrink-0">
                        <i class="fa-solid fa-keyboard"></i>
                    </div>
                    <div class="text-[9.5px] leading-tight text-slate-300">
                        <strong class="text-white">Nilai Dapat Di-input Bebas:</strong> Ketik nilai langsung pada kotak input putih atau pilih tombol rentang rubrik untuk pengisian cepat.
                    </div>
                </div>

                <!-- STOPWATCH WAKTU TEMPUH (MOBILE ERGONOMIC) -->
                <div class="bg-slate-900 rounded-2xl p-3 border border-slate-800 space-y-2.5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-1.5 text-slate-300 text-[10px] font-black uppercase">
                            <i class="fa-solid fa-stopwatch text-amber-400"></i> WAKTU TEMPUH TANDU
                        </div>
                        <span class="text-[8.5px] font-bold px-2 py-0.5 rounded-full {{ $accentBgSoft }} border">
                            {{ $catLevel === 'Mula' ? '10 Interval: Max 10:00' : '6 Interval: Max 06:00' }}
                        </span>
                    </div>

                    <!-- Digital Time Display Box & Live Points -->
                    <div class="flex items-center justify-between bg-black/60 rounded-xl p-3 border border-slate-800">
                        <div>
                            <div id="stopwatch-display" class="text-3xl font-black font-mono text-white tracking-widest leading-none">
                                {{ sprintf('%02d:%02d', $recordedMinutes, $recordedSeconds) }}
                            </div>
                            <div class="text-[9px] text-slate-400 mt-1 font-bold">Menit : Detik</div>
                        </div>
                        <div class="text-right">
                            <span class="text-[9px] text-slate-400 block font-bold uppercase">Poin Waktu:</span>
                            <span id="display-time-points" class="text-lg font-black font-mono {{ $accentText }} bg-slate-950 px-2.5 py-1 rounded-xl border border-slate-800">
                                +0 Pts
                            </span>
                        </div>
                    </div>

                    <!-- Active Interval Highlight Badge -->
                    <div class="bg-slate-950 p-2 rounded-xl border border-slate-800 flex items-center justify-between text-[10px]">
                        <span class="text-slate-400 font-medium">Interval Terpilih:</span>
                        <span id="time-tier-label" class="font-mono font-black {{ $accentText }} bg-slate-900 px-2 py-0.5 rounded border border-slate-800">
                            -
                        </span>
                    </div>

                    <!-- Manual Time Inputs (Diperbesar agar mudah dibaca & diketik di mobile) -->
                    <div class="bg-slate-950/80 p-3 rounded-xl border border-slate-700/80 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-slate-200 font-extrabold flex items-center gap-1.5">
                                <i class="fa-solid fa-pen text-[11px] text-amber-400"></i> Ketik Manual Waktu:
                            </span>
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Menit : Detik</span>
                        </div>
                        <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2.5">
                            <div class="flex flex-col items-center gap-1">
                                <div class="w-full h-16 flex items-stretch bg-slate-900 border-2 border-slate-700 rounded-xl overflow-hidden focus-within:border-amber-400 focus-within:ring-2 focus-within:ring-amber-400/30 transition">
                                    <input type="number" id="input-minutes-box" inputmode="numeric" min="0" max="59" value="{{ $recordedMinutes }}" oninput="handleManualTimeChange()" class="input-time-lg no-native-spinner flex-1 min-w-0 h-full text-center font-mono-num font-black bg-transparent text-white focus:outline-none" placeholder="00">
                                    <div class="w-11 shrink-0 flex flex-col border-l border-slate-700/90 bg-slate-800/90">
                                        <button type="button" onclick="stepManualTime('input-minutes-box', 1)" aria-label="Tambah menit" class="flex-1 flex items-center justify-center text-slate-100 hover:bg-amber-500/25 hover:text-amber-300 active:bg-amber-500 active:text-slate-950 border-b border-slate-700/90 transition">
                                            <i class="fa-solid fa-chevron-up text-sm"></i>
                                        </button>
                                        <button type="button" onclick="stepManualTime('input-minutes-box', -1)" aria-label="Kurangi menit" class="flex-1 flex items-center justify-center text-slate-100 hover:bg-amber-500/25 hover:text-amber-300 active:bg-amber-500 active:text-slate-950 transition">
                                            <i class="fa-solid fa-chevron-down text-sm"></i>
                                        </button>
                                    </div>
                                </div>
                                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Menit</span>
                            </div>
                            <span class="text-3xl font-mono-num font-black text-slate-400 pb-4">:</span>
                            <div class="flex flex-col items-center gap-1">
                                <div class="w-full h-16 flex items-stretch bg-slate-900 border-2 border-slate-700 rounded-xl overflow-hidden focus-within:border-amber-400 focus-within:ring-2 focus-within:ring-amber-400/30 transition">
                                    <input type="number" id="input-seconds-box" inputmode="numeric" min="0" max="59" value="{{ $recordedSeconds }}" oninput="handleManualTimeChange()" class="input-time-lg no-native-spinner flex-1 min-w-0 h-full text-center font-mono-num font-black bg-transparent text-white focus:outline-none" placeholder="00">
                                    <div class="w-11 shrink-0 flex flex-col border-l border-slate-700/90 bg-slate-800/90">
                                        <button type="button" onclick="stepManualTime('input-seconds-box', 1)" aria-label="Tambah detik" class="flex-1 flex items-center justify-center text-slate-100 hover:bg-amber-500/25 hover:text-amber-300 active:bg-amber-500 active:text-slate-950 border-b border-slate-700/90 transition">
                                            <i class="fa-solid fa-chevron-up text-sm"></i>
                                        </button>
                                        <button type="button" onclick="stepManualTime('input-seconds-box', -1)" aria-label="Kurangi detik" class="flex-1 flex items-center justify-center text-slate-100 hover:bg-amber-500/25 hover:text-amber-300 active:bg-amber-500 active:text-slate-950 transition">
                                            <i class="fa-solid fa-chevron-down text-sm"></i>
                                        </button>
                                    </div>
                                </div>
                                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Detik</span>
                            </div>
                        </div>
                    </div>

                    <!-- Stopwatch Controls (Thumb Friendly) -->
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" id="btn-timer-start" onclick="toggleStopwatch()" class="py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-black text-xs flex items-center justify-center gap-1.5 shadow active:scale-95 transition">
                            <i id="icon-timer-btn" class="fa-solid fa-play text-[9px]"></i> <span id="label-timer-btn">Mulai</span>
                        </button>
                        <button type="button" onclick="resetStopwatch()" class="py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs border border-slate-700 flex items-center justify-center gap-1.5 active:scale-95 transition">
                            <i class="fa-solid fa-rotate-right text-[9px]"></i> Reset 00:00
                        </button>
                    </div>
                </div>

                <!-- Hidden Inputs Subtotals -->
                <input type="hidden" name="subtotals[ketepatan]" id="input-subtotal-ketepatan" value="0">
                <input type="hidden" name="subtotals[kekuatan]" id="input-subtotal-kekuatan" value="0">
                <input type="hidden" name="subtotals[teknis]" id="input-subtotal-teknis" value="0">
                <input type="hidden" name="subtotals[waktu]" id="input-subtotal-waktu" value="0">

                <!-- BAGIAN I: KETEPATAN (Maksimal: 301 Poin) -->
                <div class="bg-slate-900 rounded-2xl p-3 border border-slate-800 space-y-2.5">
                    <div class="flex items-center justify-between pb-1.5 border-b border-slate-800">
                        <span class="text-[11px] font-black text-slate-200 uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fa-solid fa-compass-drafting text-rose-500"></i> I. KETEPATAN (7 BUTIR)
                        </span>
                        <span class="text-[10px] font-mono font-black {{ $accentText }} bg-slate-950 px-2 py-0.5 rounded border border-slate-800">
                            <span id="subtotal-ketepatan">0</span> / 301 Pts
                        </span>
                    </div>

                    @foreach ($ketepatanItems as $it)
                        @php
                            $currVal = isset($existingRubric[$it['key']]) ? (int)$existingRubric[$it['key']] : null;
                            $hasVal = ($currVal !== null && $currVal !== '');
                        @endphp
                        <input type="hidden" name="rubric[{{ $it['key'] }}]" id="rubric_{{ $it['key'] }}" value="{{ $hasVal ? $currVal : '' }}" class="rubric-lktr-ketepatan" data-key="{{ $it['key'] }}" data-max="{{ $it['max'] }}">

                        <div class="p-2.5 rounded-2xl bg-slate-950/70 border border-slate-800/80 space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="text-[11px] font-bold text-white leading-tight block">{{ $it['label'] }}</span>
                                    <p class="text-[8.5px] text-slate-400 mt-0.5 leading-snug">{{ $it['desc'] }}</p>
                                </div>
                                <span class="text-[8.5px] font-bold text-slate-400 bg-slate-900 px-1.5 py-0.5 rounded shrink-0 border border-slate-800">Max {{ $it['max'] }}</span>
                            </div>

                            <!-- ROW INPUT NILAI LANGSUNG (BISA DIKETIK BEBAS) -->
                            <div class="flex items-center justify-between bg-slate-900/90 p-2 rounded-xl border border-slate-800">
                                <span class="text-[9.5px] font-extrabold text-slate-300 flex items-center gap-1.5">
                                    <i class="fa-solid fa-pen-to-square {{ $accentText }}"></i> Input Nilai:
                                </span>
                                <div class="flex items-center gap-1.5">
                                    <button type="button" onclick="stepLktrValue('{{ $it['key'] }}', -1, {{ $it['max'] }})" class="w-7 h-7 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 font-black text-sm flex items-center justify-center border border-slate-700 active:scale-90 transition">-</button>
                                    
                                    <input type="number" 
                                           id="input_box_{{ $it['key'] }}" 
                                           min="0" 
                                           max="{{ $it['max'] }}" 
                                           value="{{ $hasVal ? $currVal : '' }}" 
                                           placeholder="0" 
                                           oninput="handleLktrDirectInput('{{ $it['key'] }}', {{ $it['max'] }}, this.value)" 
                                           class="w-16 h-7 text-center font-mono font-black text-xs bg-white text-slate-950 border-2 {{ $accentBorder }} rounded-lg shadow-sm focus:outline-none focus:ring-2 transition">
                                    
                                    <button type="button" onclick="stepLktrValue('{{ $it['key'] }}', 1, {{ $it['max'] }})" class="w-7 h-7 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 font-black text-sm flex items-center justify-center border border-slate-700 active:scale-90 transition">+</button>
                                    <span class="text-[9.5px] font-bold text-slate-400 ml-0.5">/ {{ $it['max'] }}</span>
                                </div>
                            </div>

                            <!-- 3 TOMBOL PILIH CEPAT / RENTANG RUBRIK -->
                            <div class="grid grid-cols-3 gap-1.5">
                                @foreach ($it['ranges'] as $rIdx => $rLabel)
                                    @php
                                        $targetVal = $it['opts'][$rIdx];
                                        $isBtnActive = false;
                                        if ($hasVal) {
                                            if ($rIdx === 0 && $currVal <= 14) $isBtnActive = true;
                                            elseif ($rIdx === 1 && $currVal >= 15 && $currVal <= 28) $isBtnActive = true;
                                            elseif ($rIdx === 2 && $currVal >= 29) $isBtnActive = true;
                                        }
                                    @endphp
                                    <button type="button" 
                                            id="btn_pill_{{ $it['key'] }}_{{ $rIdx }}" 
                                            onclick="setLktrRubricPill('{{ $it['key'] }}', {{ $targetVal }}, {{ $it['max'] }})" 
                                            class="btn-pill-{{ $it['key'] }} py-1.5 rounded-xl text-[9px] font-bold border transition text-center {{ $isBtnActive ? 'pill-active-theme text-white' : 'border-slate-800 bg-slate-900 text-slate-400 hover:bg-slate-800' }}">
                                        {{ $rLabel }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- BAGIAN II: KEKUATAN (Maksimal: 399 Poin) -->
                <div class="bg-slate-900 rounded-2xl p-3 border border-slate-800 space-y-2.5">
                    <div class="flex items-center justify-between pb-1.5 border-b border-slate-800">
                        <span class="text-[11px] font-black text-slate-200 uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fa-solid fa-dumbbell text-amber-500"></i> II. KEKUATAN (3 BUTIR)
                        </span>
                        <span class="text-[10px] font-mono font-black {{ $accentText }} bg-slate-950 px-2 py-0.5 rounded border border-slate-800">
                            <span id="subtotal-kekuatan">0</span> / 399 Pts
                        </span>
                    </div>

                    @foreach ($kekuatanItems as $it)
                        @php
                            $currVal = isset($existingRubric[$it['key']]) ? (int)$existingRubric[$it['key']] : null;
                            $hasVal = ($currVal !== null && $currVal !== '');
                        @endphp
                        <input type="hidden" name="rubric[{{ $it['key'] }}]" id="rubric_{{ $it['key'] }}" value="{{ $hasVal ? $currVal : '' }}" class="rubric-lktr-kekuatan" data-key="{{ $it['key'] }}" data-max="{{ $it['max'] }}">

                        <div class="p-2.5 rounded-2xl bg-slate-950/70 border border-slate-800/80 space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="text-[11px] font-bold text-white leading-tight block">{{ $it['label'] }}</span>
                                    <p class="text-[8.5px] text-slate-400 mt-0.5 leading-snug">{{ $it['desc'] }}</p>
                                </div>
                                <span class="text-[8.5px] font-bold text-slate-400 bg-slate-900 px-1.5 py-0.5 rounded shrink-0 border border-slate-800">Max {{ $it['max'] }}</span>
                            </div>

                            <!-- ROW INPUT NILAI LANGSUNG (BISA DIKETIK BEBAS) -->
                            <div class="flex items-center justify-between bg-slate-900/90 p-2 rounded-xl border border-slate-800">
                                <span class="text-[9.5px] font-extrabold text-slate-300 flex items-center gap-1.5">
                                    <i class="fa-solid fa-pen-to-square {{ $accentText }}"></i> Input Nilai:
                                </span>
                                <div class="flex items-center gap-1.5">
                                    <button type="button" onclick="stepLktrValue('{{ $it['key'] }}', -1, {{ $it['max'] }})" class="w-7 h-7 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 font-black text-sm flex items-center justify-center border border-slate-700 active:scale-90 transition">-</button>
                                    
                                    <input type="number" 
                                           id="input_box_{{ $it['key'] }}" 
                                           min="0" 
                                           max="{{ $it['max'] }}" 
                                           value="{{ $hasVal ? $currVal : '' }}" 
                                           placeholder="0" 
                                           oninput="handleLktrDirectInput('{{ $it['key'] }}', {{ $it['max'] }}, this.value)" 
                                           class="w-16 h-7 text-center font-mono font-black text-xs bg-white text-slate-950 border-2 {{ $accentBorder }} rounded-lg shadow-sm focus:outline-none focus:ring-2 transition">
                                    
                                    <button type="button" onclick="stepLktrValue('{{ $it['key'] }}', 1, {{ $it['max'] }})" class="w-7 h-7 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 font-black text-sm flex items-center justify-center border border-slate-700 active:scale-90 transition">+</button>
                                    <span class="text-[9.5px] font-bold text-slate-400 ml-0.5">/ {{ $it['max'] }}</span>
                                </div>
                            </div>

                            <!-- 3 TOMBOL PILIH CEPAT / RENTANG RUBRIK -->
                            <div class="grid grid-cols-3 gap-1.5">
                                @foreach ($it['ranges'] as $rIdx => $rLabel)
                                    @php
                                        $targetVal = $it['opts'][$rIdx];
                                        $isBtnActive = false;
                                        if ($hasVal) {
                                            if ($rIdx === 0 && $currVal <= 44) $isBtnActive = true;
                                            elseif ($rIdx === 1 && $currVal >= 45 && $currVal <= 88) $isBtnActive = true;
                                            elseif ($rIdx === 2 && $currVal >= 89) $isBtnActive = true;
                                        }
                                    @endphp
                                    <button type="button" 
                                            id="btn_pill_{{ $it['key'] }}_{{ $rIdx }}" 
                                            onclick="setLktrRubricPill('{{ $it['key'] }}', {{ $targetVal }}, {{ $it['max'] }})" 
                                            class="btn-pill-{{ $it['key'] }} py-1.5 rounded-xl text-[9px] font-bold border transition text-center {{ $isBtnActive ? 'pill-active-theme text-white' : 'border-slate-800 bg-slate-900 text-slate-400 hover:bg-slate-800' }}">
                                        {{ $rLabel }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

            @elseif ($isPRS)
                <!-- ========================================================================= -->
                <!-- 2. RUBRIK PENDIDIKAN REMAJA SEBAYA (PRS) RESMI 11 ITEM (MADYA & WIRA) -->
                <!-- ========================================================================= -->

                @php
                    $isWira = ($catLevel === 'Wira');
                    $optsAtributPrs = [20, 30, 55, 80];
                    $maxAtributPrs = 80;

                    $prsGroups = [
                        [
                            'no' => '1',
                            'title' => 'Materi',
                            'icon' => 'fa-book-open',
                            'max_badge' => 'Maks. 150',
                            'items' => [
                                [
                                    'key' => 'materi_relevansi',
                                    'label' => 'Relevansi materi dan pembahasan dengan judul atau tema',
                                    'options' => [60, 90, 120, 150],
                                    'max' => 150,
                                    'has_empty_first' => false,
                                ],
                            ],
                        ],
                        [
                            'no' => '2',
                            'title' => 'Komunikasi',
                            'icon' => 'fa-comments',
                            'max_badge' => 'Maks. 480',
                            'items' => [
                                [
                                    'key' => 'komunikasi_komunikatif',
                                    'label' => 'a. Komunikatif',
                                    'options' => [60, 80, 100, 120],
                                    'max' => 120,
                                    'has_empty_first' => false,
                                ],
                                [
                                    'key' => 'komunikasi_tanya_jawab',
                                    'label' => 'b. Penguasaan Materi (Tanya Jawab)',
                                    'options' => [40, 60, 90, 120],
                                    'max' => 120,
                                    'has_empty_first' => false,
                                ],
                                [
                                    'key' => 'komunikasi_suasana',
                                    'label' => 'c. Kemampuan menghidupkan suasana audience',
                                    'options' => [50, 60, 70, 80],
                                    'max' => 80,
                                    'has_empty_first' => false,
                                ],
                                [
                                    'key' => 'komunikasi_percaya_diri',
                                    'label' => 'd. Kepercayaan diri (Penyajian Menarik)',
                                    'options' => [40, 60, 80],
                                    'max' => 80,
                                    'has_empty_first' => true,
                                ],
                                [
                                    'key' => 'komunikasi_gestur',
                                    'label' => 'e. Intonasi dan gestur tubuh',
                                    'options' => [30, 45, 60, 80],
                                    'max' => 80,
                                    'has_empty_first' => false,
                                ],
                            ],
                        ],
                        [
                            'no' => '3',
                            'title' => 'Keterampilan',
                            'icon' => 'fa-wand-magic-sparkles',
                            'max_badge' => 'Maks. 180',
                            'items' => [
                                [
                                    'key' => 'keterampilan_alat_peraga',
                                    'label' => 'Kreativitas alat peraga',
                                    'options' => [60, 80, 100, 120],
                                    'max' => 120,
                                    'has_empty_first' => false,
                                ],
                                [
                                    'key' => 'keterampilan_logo',
                                    'label' => 'Penggunaan Logo PMI dan Sekolah Penyelenggara',
                                    'options' => [10, 25, 45, 60],
                                    'max' => 60,
                                    'has_empty_first' => false,
                                ],
                            ],
                        ],
                        [
                            'no' => '4',
                            'title' => 'Penampilan',
                            'icon' => 'fa-shirt',
                            'max_badge' => 'Maks. 130',
                            'items' => [
                                [
                                    'key' => 'penampilan_kerapihan',
                                    'label' => 'Kerapihan berpakaian',
                                    'options' => [20, 30, 40, 50],
                                    'max' => 50,
                                    'has_empty_first' => false,
                                ],
                                [
                                    'key' => 'penampilan_atribut',
                                    'label' => 'Atribut sesuai dengan CID PMI' . ($isWira ? ' (WIRA: 20-80)' : ' (MADYA: 20-80)'),
                                    'options' => $optsAtributPrs,
                                    'max' => $maxAtributPrs,
                                    'has_empty_first' => false,
                                ],
                            ],
                        ],
                        [
                            'no' => '5',
                            'title' => 'Manajemen Waktu',
                            'icon' => 'fa-clock',
                            'max_badge' => 'Maks. 60',
                            'items' => [
                                [
                                    'key' => 'manajemen_waktu',
                                    'label' => 'Manajemen Waktu',
                                    'options' => [15, 30, 45, 60],
                                    'max' => 60,
                                    'has_empty_first' => false,
                                ],
                            ],
                        ],
                    ];
                @endphp

                <div class="space-y-3">
                    <!-- STOPWATCH DURASI TAMPIL PRS -->
                    <div class="bg-slate-900 rounded-2xl p-3 border {{ $isWira ? 'border-amber-500/30' : 'border-blue-500/30' }} space-y-2.5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-1.5 text-slate-300 text-[10px] font-black uppercase">
                                <i class="fa-solid fa-stopwatch {{ $isWira ? 'text-amber-400' : 'text-sky-400' }}"></i> Waktu Tampil Presentasi PRS
                            </div>
                            <span class="text-[8.5px] font-bold px-2.5 py-0.5 rounded-full {{ $isWira ? 'bg-amber-500/20 text-amber-300 border border-amber-500/30' : 'bg-blue-500/20 text-blue-300 border border-blue-500/30' }}">
                                Tingkat {{ $catLevel }} &bull; Maks. 1.000 Poin
                            </span>
                        </div>

                        <div class="flex items-center justify-between bg-black/60 rounded-xl p-3 border border-slate-800">
                            <div>
                                <div id="stopwatch-display-prs" class="text-3xl font-black font-mono text-white tracking-widest leading-none">
                                    {{ sprintf('%02d:%02d', $recordedMinutes, $recordedSeconds) }}
                                </div>
                                <div class="text-[9px] text-slate-400 mt-1 font-bold">Durasi Tampil (Menit : Detik)</div>
                            </div>
                            <!-- Stopwatch Controls -->
                            <div class="flex items-center gap-2">
                                <button type="button" id="btn-timer-start-prs" onclick="toggleStopwatchPrs()" class="px-3.5 py-2 rounded-xl {{ $isWira ? 'bg-amber-500 hover:bg-amber-400 text-slate-950 font-black' : 'bg-blue-600 hover:bg-blue-500 text-white font-bold' }} text-xs flex items-center gap-1.5 shadow active:scale-95 transition">
                                    <i id="icon-timer-btn-prs" class="fa-solid fa-play text-[10px]"></i> <span id="label-timer-btn-prs">Mulai</span>
                                </button>
                                <button type="button" onclick="resetStopwatchPrs()" class="p-2 px-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs border border-slate-700 active:scale-95 transition" title="Reset">
                                    <i class="fa-solid fa-rotate-right"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Manual Time Input -->
                        <div class="bg-slate-950/70 p-2.5 rounded-xl border border-slate-800/80 flex items-center justify-between text-xs">
                            <span class="text-[10px] text-slate-300 font-bold flex items-center gap-1">
                                <i class="fa-solid fa-pen text-[9px] text-slate-400"></i> Ketik Waktu Manual:
                            </span>
                            <div class="flex items-center gap-1.5 font-mono font-bold">
                                <input type="number" id="input-minutes-prs" min="0" max="99" value="{{ $recordedMinutes }}" oninput="handlePrsManualTimeChange()" class="w-12 h-7 text-center font-bold text-xs bg-slate-900 text-white border border-slate-700 rounded-lg focus:outline-none {{ $isWira ? 'focus:border-amber-400' : 'focus:border-blue-500' }}" placeholder="00">
                                <span class="text-slate-400 text-xs">m</span>
                                <span class="text-slate-500">:</span>
                                <input type="number" id="input-seconds-prs" min="0" max="59" value="{{ $recordedSeconds }}" oninput="handlePrsManualTimeChange()" class="w-12 h-7 text-center font-bold text-xs bg-slate-900 text-white border border-slate-700 rounded-lg focus:outline-none {{ $isWira ? 'focus:border-amber-400' : 'focus:border-blue-500' }}" placeholder="00">
                                <span class="text-slate-400 text-xs">d</span>
                            </div>
                        </div>
                    </div>

                    <!-- KARTU PENILAIAN PER KATEGORI -->
                    @foreach ($prsGroups as $group)
                        <div class="bg-slate-900 rounded-2xl p-3 border {{ $isWira ? 'border-amber-500/20' : 'border-blue-500/20' }} space-y-2.5">
                            <div class="flex items-center justify-between pb-1.5 border-b border-slate-800">
                                <span class="text-[11px] font-black {{ $isWira ? 'text-amber-400' : 'text-sky-400' }} uppercase tracking-wide flex items-center gap-1.5">
                                    <i class="fa-solid {{ $group['icon'] }}"></i> {{ $group['no'] }}. {{ $group['title'] }}
                                </span>
                                <span class="text-[9px] font-mono font-bold px-2 py-0.5 rounded-full {{ $isWira ? 'bg-amber-500/10 text-amber-300 border border-amber-500/30' : 'bg-blue-500/10 text-sky-300 border border-blue-500/30' }}">
                                    {{ $group['max_badge'] }}
                                </span>
                            </div>

                            <div class="space-y-2">
                                @foreach ($group['items'] as $item)
                                    @php
                                        $currVal = intval($existingRubric[$item['key']] ?? 0);
                                    @endphp
                                    <input type="hidden" name="rubric[{{ $item['key'] }}]" id="rubric_{{ $item['key'] }}" value="{{ $currVal > 0 ? $currVal : '' }}" class="rubric-prs-item">
                                    <div class="bg-slate-950/70 rounded-xl p-2.5 border border-slate-800/80">
                                        <div class="flex items-start justify-between gap-2 mb-1.5">
                                            <span class="text-[10.5px] font-bold text-slate-200 leading-snug">{{ $item['label'] }}</span>
                                            <span id="display_{{ $item['key'] }}" class="font-mono font-black text-xs {{ $isWira ? 'text-amber-400' : 'text-sky-400' }} shrink-0">
                                                {{ $currVal > 0 ? $currVal . ' / ' . $item['max'] : '- / ' . $item['max'] }}
                                            </span>
                                        </div>
                                        <div class="grid grid-cols-4 gap-1.5">
                                            @if($item['has_empty_first'])
                                                <div class="py-2 rounded-xl text-center text-xs font-mono font-bold bg-slate-900/40 text-slate-600 border border-slate-800/40">
                                                    -
                                                </div>
                                            @endif
                                            @foreach ($item['options'] as $optVal)
                                                @php
                                                    $isSelected = ($currVal === $optVal);
                                                    $activeStyle = $isWira
                                                        ? 'bg-gradient-to-r from-amber-500 to-yellow-500 text-slate-950 font-black shadow-md shadow-amber-500/40 border border-amber-300'
                                                        : 'bg-gradient-to-r from-blue-600 to-sky-600 text-white font-black shadow-md shadow-blue-600/40 border border-blue-400';
                                                    $inactiveStyle = 'bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700/60 font-bold';
                                                @endphp
                                                <button type="button" onclick="setPrsScore('{{ $item['key'] }}', {{ $optVal }}, {{ $item['max'] }}, this)" class="btn-prs-{{ $item['key'] }} py-2 rounded-xl text-xs transition active:scale-95 {{ $isSelected ? $activeStyle : $inactiveStyle }}">
                                                    {{ $optVal }}
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

            @elseif ($isMewarnai)
                <!-- ========================================================================= -->
                <!-- 3. RUBRIK LOMBA MEWARNAI (MULA) -->
                <!-- ========================================================================= -->
                @php
                    $v1 = old('rubric.criteria_1', $existingRubric['criteria_1'] ?? '');
                    $v2 = old('rubric.criteria_2', $existingRubric['criteria_2'] ?? '');
                    $v3 = old('rubric.criteria_3', $existingRubric['criteria_3'] ?? '');
                @endphp

                <div class="space-y-2.5">
                    <!-- Kriteria 1: Kerapihan & Kebersihan (Max 40) -->
                    <div class="bg-slate-900 rounded-2xl p-3 border border-slate-800">
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <span class="text-[11px] font-bold text-slate-200">1. Kerapihan & Kebersihan</span>
                            <span class="shrink-0 rounded-full bg-amber-200/80 px-2.5 py-0.5 text-[10px] font-mono font-bold text-amber-900">1 - 40 poin</span>
                        </div>
                        <input type="number" name="rubric[criteria_1]" id="rubric_c1" class="rubric-mewarnai-item w-full rounded-xl border border-amber-300 bg-amber-50/80 px-3 py-2 text-center font-mono font-black text-base text-amber-900 focus:outline-none focus:ring-2 focus:ring-amber-500" min="0" max="40" step="0.01" value="{{ $v1 }}" placeholder="1 - 40" aria-label="Nilai kerapihan dan kebersihan" oninput="recalculateMewarnai()">
                        <p class="text-[8.5px] text-slate-400 mt-2">Goresan tidak keluar batas pola dan kertas bersih tanpa noda.</p>
                    </div>

                    <!-- Kriteria 2: Kombinasi Warna (Max 40) -->
                    <div class="bg-slate-900 rounded-2xl p-3 border border-slate-800">
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <span class="text-[11px] font-bold text-slate-200">2. Kombinasi Warna & Estetika</span>
                            <span class="shrink-0 rounded-full bg-sky-200/80 px-2.5 py-0.5 text-[10px] font-mono font-bold text-sky-900">1 - 40 poin</span>
                        </div>
                        <input type="number" name="rubric[criteria_2]" id="rubric_c2" class="rubric-mewarnai-item w-full rounded-xl border border-sky-300 bg-sky-50/80 px-3 py-2 text-center font-mono font-black text-base text-sky-900 focus:outline-none focus:ring-2 focus:ring-sky-500" min="0" max="40" step="0.01" value="{{ $v2 }}" placeholder="1 - 40" aria-label="Nilai kombinasi warna dan estetika" oninput="recalculateMewarnai()">
                        <p class="text-[8.5px] text-slate-400 mt-2">Harmonisasi pencampuran warna, gradasi halus & teknik.</p>
                    </div>

                    <!-- Kriteria 3: Kreativitas (Max 20) -->
                    <div class="bg-slate-900 rounded-2xl p-3 border border-slate-800">
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <span class="text-[11px] font-bold text-slate-200">3. Kreativitas & Inovasi</span>
                            <span class="shrink-0 rounded-full bg-emerald-200/80 px-2.5 py-0.5 text-[10px] font-mono font-bold text-emerald-900">1 - 20 poin</span>
                        </div>
                        <input type="number" name="rubric[criteria_3]" id="rubric_c3" class="rubric-mewarnai-item w-full rounded-xl border border-emerald-300 bg-emerald-50/80 px-3 py-2 text-center font-mono font-black text-base text-emerald-900 focus:outline-none focus:ring-2 focus:ring-emerald-500" min="0" max="20" step="0.01" value="{{ $v3 }}" placeholder="1 - 20" aria-label="Nilai kreativitas dan inovasi" oninput="recalculateMewarnai()">
                        <p class="text-[8.5px] text-slate-400 mt-2">Penambahan ornamen latar belakang kreatif dan keberanian inovasi.</p>
                    </div>
                </div>

                <div class="bg-slate-900 rounded-2xl p-3.5 border border-slate-800">
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-xs font-black text-slate-200 uppercase tracking-wide">
                            Waktu Pelaksanaan
                        </label>
                        <span class="text-[10px] text-slate-400 font-mono font-bold">mm:ss</span>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="flex items-center gap-2 text-xs text-slate-400 font-bold">
                            Menit:
                            <input type="number" name="manual_minutes" id="input-minutes-box" value="{{ old('manual_minutes', $recordedMinutes) }}" min="0" max="180" step="1" oninput="syncManualTime()" class="w-full bg-black/40 border border-slate-700 rounded-xl py-2 text-center font-mono font-black text-lg text-white">
                        </label>
                        <label class="flex items-center gap-2 text-xs text-slate-400 font-bold">
                            Detik:
                            <input type="number" name="manual_seconds" id="input-seconds-box" value="{{ old('manual_seconds', $recordedSeconds) }}" min="0" max="59" step="1" oninput="syncManualTime()" class="w-full bg-black/40 border border-slate-700 rounded-xl py-2 text-center font-mono font-black text-lg text-white">
                        </label>
                    </div>
                </div>

            @elseif ($isOlim)
                <!-- ========================================================================= -->
                <!-- 4. RUBRIK OLIMPIADE KEPALANGMERAHAN (OLIM) 50 SOAL -->
                <!-- ========================================================================= -->
                @php
                    $olimBenar = intval($existingRubric['benar'] ?? 0);
                    $olimSalah = intval($existingRubric['salah'] ?? 0);
                    $olimKosong = max(0, 50 - ($olimBenar + $olimSalah));
                    $olimScore = $olimBenar - $olimSalah;
                @endphp

                <!-- Stopwatch & Input Waktu Pengerjaan -->
                <div class="bg-slate-900 rounded-2xl p-3 border border-slate-800 space-y-2.5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-black uppercase text-slate-300 flex items-center gap-1.5">
                            <i class="fa-solid fa-stopwatch {{ $catLevel === 'Madya' ? 'text-sky-400' : 'text-amber-400' }}"></i> STOPWATCH WAKTU PENGERJAAN
                        </span>
                        <span class="text-[8.5px] font-mono text-slate-400 bg-slate-950 px-2 py-0.5 rounded border border-slate-800">
                            Format [MM]:SS
                        </span>
                    </div>

                    <div class="flex items-center justify-between bg-black/60 rounded-xl p-2.5 border border-slate-800">
                        <div>
                            <div id="stopwatch-display" class="text-2xl font-black font-mono {{ $catLevel === 'Madya' ? 'text-sky-400' : 'text-amber-400' }} tracking-wider">
                                {{ sprintf('%02d:%02d', $recordedMinutes, $recordedSeconds) }}
                            </div>
                            <div class="text-[8px] text-slate-400 mt-0.5 font-bold">Waktu Tempuh Olimpiade</div>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" onclick="toggleStopwatch()" class="px-3 py-1.5 rounded-lg {{ $catLevel === 'Madya' ? 'bg-blue-600 hover:bg-blue-500 text-white' : 'bg-amber-500 hover:bg-amber-600 text-slate-950 font-black' }} font-bold text-xs active:scale-95 transition flex items-center gap-1 shadow">
                                <i id="icon-timer-btn" class="fa-solid fa-play text-[9px]"></i>
                                <span id="label-timer-btn">Mulai</span>
                            </button>
                            <button type="button" onclick="resetStopwatch()" class="p-1.5 px-2.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs border border-slate-700 active:scale-95 transition" title="Reset">
                                <i class="fa-solid fa-rotate-right"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Koreksi Waktu Manual Fleksibel -->
                    <div class="bg-slate-950/70 rounded-xl p-2 border border-slate-800/80 flex items-center justify-between gap-2">
                        <span class="text-[9.5px] font-bold text-slate-400 shrink-0">Koreksi Manual:</span>
                        <div class="flex items-center gap-1.5">
                            <div class="flex items-center gap-1">
                                <input type="number" id="input-minutes-box" value="{{ $recordedMinutes }}" min="0" max="180" oninput="syncManualTime()" class="w-12 bg-black/60 border border-slate-700 rounded-lg py-1 text-center font-mono font-bold text-xs text-white">
                                <span class="text-[9px] text-slate-500">m</span>
                            </div>
                            <span class="text-slate-600">:</span>
                            <div class="flex items-center gap-1">
                                <input type="number" id="input-seconds-box" value="{{ $recordedSeconds }}" min="0" max="59" oninput="syncManualTime()" class="w-12 bg-black/60 border border-slate-700 rounded-lg py-1 text-center font-mono font-bold text-xs text-white">
                                <span class="text-[9px] text-slate-500">s</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Input Benar, Salah, Kosong Olimpiade -->
                <div class="bg-slate-900 rounded-2xl p-3 border border-slate-800 space-y-3 shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-800/80 pb-2">
                        <span class="text-[11px] font-black text-slate-100 uppercase tracking-wide">
                            LEMBAR JAWABAN (50 SOAL)
                        </span>
                        <span class="text-[9.5px] font-mono font-bold text-slate-400 bg-slate-950 px-2 py-0.5 rounded-lg border border-slate-800">
                            Bobot: B (+1) • S (-1) • K (0)
                        </span>
                    </div>

                    <!-- Row 1: Jawaban Benar -->
                    <div class="bg-slate-950/60 p-2.5 rounded-xl border border-slate-800/80 flex items-center justify-between">
                        <div>
                            <div class="text-xs font-bold text-emerald-400 flex items-center gap-1">
                                <i class="fa-solid fa-circle-check"></i> Jawaban Benar (+1)
                            </div>
                            <div class="text-[9px] text-slate-400 mt-0.5">Jumlah butir soal dijawab tepat</div>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" onclick="adjustMobileOlim('benar', -1)" class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold text-sm flex items-center justify-center">-</button>
                            <input type="number" name="rubric[benar]" id="mobile-olim-benar" value="{{ $olimBenar }}" min="-999" max="999" oninput="recalculateMobileOlim()" class="w-16 bg-black/70 border border-emerald-500/40 rounded-lg py-1.5 text-center font-mono font-black text-base text-emerald-300 outline-none">
                            <button type="button" onclick="adjustMobileOlim('benar', 1)" class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold text-sm flex items-center justify-center">+</button>
                        </div>
                    </div>

                    <!-- Row 2: Jawaban Salah -->
                    <div class="bg-slate-950/60 p-2.5 rounded-xl border border-slate-800/80 flex items-center justify-between">
                        <div>
                            <div class="text-xs font-bold text-rose-400 flex items-center gap-1">
                                <i class="fa-solid fa-circle-xmark"></i> Jawaban Salah (&minus;1)
                            </div>
                            <div class="text-[9px] text-slate-400 mt-0.5">Jumlah butir soal dijawab keliru</div>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" onclick="adjustMobileOlim('salah', -1)" class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold text-sm flex items-center justify-center">-</button>
                            <input type="number" name="rubric[salah]" id="mobile-olim-salah" value="{{ $olimSalah }}" min="-999" max="999" oninput="recalculateMobileOlim()" class="w-16 bg-black/70 border border-rose-500/40 rounded-lg py-1.5 text-center font-mono font-black text-base text-rose-300 outline-none">
                            <button type="button" onclick="adjustMobileOlim('salah', 1)" class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold text-sm flex items-center justify-center">+</button>
                        </div>
                    </div>

                    <!-- Row 3: Tidak Dijawab / Kosong -->
                    <div class="bg-slate-950/60 p-2.5 rounded-xl border border-slate-800/80 flex items-center justify-between">
                        <div>
                            <div class="text-xs font-bold text-slate-300 flex items-center gap-1">
                                <i class="fa-solid fa-circle-minus"></i> Tidak Dijawab / Kosong (0)
                            </div>
                            <div class="text-[9px] text-slate-400 mt-0.5">Jumlah butir soal tidak dijawab</div>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" onclick="adjustMobileOlim('kosong', -1)" class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold text-sm flex items-center justify-center">-</button>
                            <input type="number" name="rubric[kosong]" id="mobile-olim-kosong" value="{{ $olimKosong }}" min="0" max="999" oninput="recalculateMobileOlim()" class="w-16 bg-black/70 border border-slate-600 rounded-lg py-1.5 text-center font-mono font-bold text-base text-slate-200 outline-none">
                            <button type="button" onclick="adjustMobileOlim('kosong', 1)" class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold text-sm flex items-center justify-center">+</button>
                        </div>
                    </div>

                    <!-- Row 4: Nilai Akhir Manual Opsional (Mendukung Nilai Minus, contoh: -34) -->
                    @php
                        $olimManualVal = isset($existingRubric['manual_score']) && $existingRubric['manual_score'] !== ''
                            ? $existingRubric['manual_score']
                            : (($activeScore && ! empty($activeScore->score_details['is_manual_score'])) ? $activeScore->final_score : '');
                    @endphp
                    <div class="bg-slate-950/60 p-2.5 rounded-xl border border-amber-500/30 flex items-center justify-between gap-2">
                        <div>
                            <div class="text-xs font-bold text-amber-300 flex items-center gap-1">
                                <i class="fa-solid fa-pen-to-square"></i> Nilai Akhir Langsung (Opsional)
                            </div>
                            <div class="text-[9px] text-slate-400 mt-0.5">Bisa diisi minus, contoh: -34 (kosongkan untuk rumus otomatis)</div>
                        </div>
                        <input type="number" name="rubric[manual_score]" id="mobile-olim-manual-score" value="{{ $olimManualVal }}" min="-999" max="999" step="any" placeholder="Auto" oninput="recalculateMobileOlim()" class="w-20 bg-black/70 border border-amber-500/50 rounded-lg py-1.5 text-center font-mono font-black text-base text-amber-300 outline-none">
                    </div>
                </div>

            @elseif ($isPP)
                <!-- ========================================================================= -->
                <!-- 4. RUBRIK PERTOLONGAN PERTAMA (PP) RESMI SUA BHAKTI BERKARYA (MOBILE-FIRST) -->
                <!-- ========================================================================= -->
                
                @php
                    $scenarioTitle = match ($catLevel) {
                        'Mula' => '1. Sayat • 2. Mimisan',
                        'Wira' => '1. Syok • 2. Patah Tulang',
                        default => '1. Pingsan • 2. Robek',
                    };

                    $targetTimeLabel = match ($catLevel) {
                        'Mula' => 'Target: 7 Menit (1m Kasus + 6m Tindakan)',
                        'Wira' => 'Target: 8 Menit (1m Kasus + 7m Tindakan)',
                        default => 'Target: 8 Menit (1m Kasus + 7m Tindakan)',
                    };

                    if ($catLevel === 'Mula') {
                        $ppSections = [
                            1 => [
                                'title' => '1. APD (ALAT PELINDUNG DIRI)',
                                'max' => 20,
                                'items' => [
                                    '1_a' => ['label' => 'Terpasang sarung tangan lateks', 'options' => [0, 5, 10]],
                                    '1_b' => ['label' => 'Terpasang masker', 'options' => [0, 5, 10]],
                                ]
                            ],
                            2 => [
                                'title' => '2. PENILAIAN KEADAAN',
                                'max' => 30,
                                'items' => [
                                    '2_a' => ['label' => 'Menjelaskan mekanisme kejadian', 'options' => [0, 5, 10]],
                                    '2_b' => ['label' => 'Memperkenalkan diri dan tim', 'options' => [0, 5, 10]],
                                    '2_c' => ['label' => 'Meminta izin dan saksi', 'options' => [0, 5, 10]],
                                ]
                            ],
                            3 => [
                                'title' => '3. PENILAIAN KEAMANAN',
                                'max' => 10,
                                'items' => [
                                    '3_a' => ['label' => 'Menyimpulkan keadaan lokasi kejadian', 'options' => [0, 5, 10]],
                                ]
                            ],
                            4 => [
                                'title' => '4. PENILAIAN DINI',
                                'max' => 160,
                                'items' => [
                                    '4_a' => ['label' => 'Menyimpulkan kesan umum kasus medis', 'options' => [0, 30]],
                                    '4_b' => ['label' => 'Cek respon suara dan nyeri', 'options' => [0, 10, 20]],
                                    '4_c' => ['label' => 'Meminta bantuan Guru / UKS', 'options' => [0, 10]],
                                    '4_d' => ['label' => 'Menstabilkan korban ke posisi terlentang', 'options' => [0, 5, 10]],
                                    '4_e' => ['label' => 'Cek nafas (LDR 3-5 detik) & menyimpulkan', 'options' => [0, 15, 30]],
                                    '4_f' => ['label' => 'Cek nadi radialis (5-10 detik) & menyimpulkan', 'options' => [0, 15, 30]],
                                    '4_g' => ['label' => 'Kontrol perdarahan 5 bagian & menyimpulkan', 'options' => [0, 15, 30]],
                                ]
                            ],
                            5 => [
                                'title' => '5. PEMERIKSAAN TANDA VITAL',
                                'max' => 80,
                                'items' => [
                                    '5_a' => ['label' => 'Nadi 1 menit (diukur & diperiksa tepat)', 'options' => [5, 10, 20]],
                                    '5_b' => ['label' => 'Nafas 1 menit (diukur & diperiksa tepat)', 'options' => [5, 10, 20]],
                                    '5_c' => ['label' => 'Suhu (menyimpulkan hasil dari korban)', 'options' => [5, 10, 20]],
                                    '5_d' => ['label' => 'Kondisi, keadaan, dan warna kulit', 'options' => [5, 10, 20]],
                                ]
                            ],
                            6 => [
                                'title' => '6. PENANGANAN SAYAT (KASUS 1)',
                                'max' => 110,
                                'items' => [
                                    '6_a' => ['label' => 'Tepat menentukan posisi luka (kanan/kiri/atas/bawah)', 'options' => [0, 10]],
                                    '6_b' => ['label' => 'Bersihkan sekitar luka & antiseptik', 'options' => [10, 25, 50]],
                                    '6_c' => ['label' => 'Balut luka dengan tepat & istirahatkan', 'options' => [10, 25, 50]],
                                ]
                            ],
                            7 => [
                                'title' => '7. CEK FISIK (PLNB)',
                                'max' => 25,
                                'items' => [
                                    '7_a' => ['label' => 'Kepala', 'options' => [0, 3, 5]],
                                    '7_b' => ['label' => 'Leher', 'options' => [0, 3, 5]],
                                    '7_c' => ['label' => 'Badan termasuk perut & punggung', 'options' => [0, 3, 5]],
                                    '7_d' => ['label' => 'Alat gerak atas & GSS', 'options' => [0, 3, 5]],
                                    '7_e' => ['label' => 'Alat gerak bawah & GSS', 'options' => [0, 3, 5]],
                                ]
                            ],
                            8 => [
                                'title' => '8. RIWAYAT PENDERITA',
                                'max' => 10,
                                'items' => [
                                    '8_a' => ['label' => 'Wawancara KOMPAK', 'options' => [0, 5, 10]],
                                ]
                            ],
                            9 => [
                                'title' => '9. PELAPORAN & KERJASAMA',
                                'max' => 20,
                                'items' => [
                                    '9_a' => ['label' => 'Kartu pelaporan diisi tepat & lengkap', 'options' => [0, 5, 10]],
                                    '9_b' => ['label' => 'Kerjasama tim kompak & dinamis', 'options' => [0, 5, 10]],
                                ]
                            ],
                            10 => [
                                'title' => '10. SOAL PENGETAHUAN MULA',
                                'max' => 150,
                                'items' => [
                                    '10_a' => ['label' => '1. Pengertian Pertolongan Pertama adalah ? (Nilai Max: 50)', 'options' => [0, 25, 50], 'allow_manual' => true, 'max' => 50],
                                    '10_b' => ['label' => '2. Sebutkan jenis-jenis luka min 5 (Nilai Max: 100)', 'options' => [0, 50, 100], 'allow_manual' => true, 'max' => 100],
                                ]
                            ],
                        ];
                    } elseif ($catLevel === 'Wira') {
                        $ppSections = [
                            1 => [
                                'title' => '1. APD (ALAT PELINDUNG DIRI)',
                                'max' => 20,
                                'items' => [
                                    '1_a' => ['label' => 'Terpasang sarung tangan lateks', 'options' => [0, 5, 10]],
                                    '1_b' => ['label' => 'Terpasang masker', 'options' => [0, 5, 10]],
                                ]
                            ],
                            2 => [
                                'title' => '2. PENILAIAN KEADAAN',
                                'max' => 30,
                                'items' => [
                                    '2_a' => ['label' => 'Menjelaskan mekanisme kejadian', 'options' => [0, 5, 10]],
                                    '2_b' => ['label' => 'Memperkenalkan diri dan tim', 'options' => [0, 5, 10]],
                                    '2_c' => ['label' => 'Meminta izin dan saksi', 'options' => [0, 5, 10]],
                                ]
                            ],
                            3 => [
                                'title' => '3. PENILAIAN KEAMANAN',
                                'max' => 10,
                                'items' => [
                                    '3_a' => ['label' => 'Menyimpulkan keadaan lokasi kejadian', 'options' => [0, 5, 10]],
                                ]
                            ],
                            4 => [
                                'title' => '4. PENILAIAN DINI',
                                'max' => 175,
                                'items' => [
                                    '4_a' => ['label' => 'Menyimpulkan kesan umum kasus medis', 'options' => [0, 30]],
                                    '4_b' => ['label' => 'Cek respon suara dan nyeri', 'options' => [0, 10, 20]],
                                    '4_c' => ['label' => 'Meminta bantuan Guru / UKS', 'options' => [0, 10]],
                                    '4_d' => ['label' => 'Menstabilkan korban ke posisi terlentang', 'options' => [0, 5, 10]],
                                    '4_e' => ['label' => 'Buka jalan nafas (ADTD)', 'options' => [0, 10, 25]],
                                    '4_f' => ['label' => 'Cek nafas (LDR 3-5 detik) & menyimpulkan', 'options' => [0, 15, 25]],
                                    '4_g' => ['label' => 'Cek nadi radialis (5-10 detik) & menyimpulkan', 'options' => [0, 15, 30]],
                                    '4_h' => ['label' => 'Kontrol perdarahan 5 bagian & menyimpulkan', 'options' => [5, 15, 25]],
                                ]
                            ],
                            5 => [
                                'title' => '5. PEMERIKSAAN TANDA VITAL',
                                'max' => 100,
                                'items' => [
                                    '5_a' => ['label' => 'Nadi 1 menit (diukur & diperiksa tepat)', 'options' => [5, 10, 20]],
                                    '5_b' => ['label' => 'Nafas 1 menit (diukur & diperiksa tepat)', 'options' => [5, 10, 20]],
                                    '5_c' => ['label' => 'Suhu (menyimpulkan hasil dari korban)', 'options' => [5, 10, 20]],
                                    '5_d' => ['label' => 'Kondisi, keadaan, dan warna kulit', 'options' => [5, 10, 20]],
                                    '5_e' => ['label' => 'Menyimpulkan adanya gangguan medis (syok)', 'options' => [5, 10, 20]],
                                ]
                            ],
                            6 => [
                                'title' => '6. PENANGANAN SYOK (KASUS 1)',
                                'max' => 160,
                                'items' => [
                                    '6_a' => ['label' => 'Cek respon dan membuka jalan nafas', 'options' => [10, 25, 40]],
                                    '6_b' => ['label' => 'Tinggikan tungkai & longgarkan pakaian', 'options' => [10, 25, 40]],
                                    '6_c' => ['label' => 'Selimuti korban seluruh bagian tubuh', 'options' => [10, 25, 40]],
                                    '6_d' => ['label' => 'Memberi oksigen', 'options' => [10, 25, 40]],
                                ]
                            ],
                            7 => [
                                'title' => '7. PENANGANAN PATAH TULANG (KASUS 2)',
                                'max' => 130,
                                'items' => [
                                    '7_a' => ['label' => 'Tepat menentukan posisi luka (kanan, kiri, atas, bawah)', 'options' => [0, 10]],
                                    '7_b' => ['label' => 'Fiksasi manual (pertahankan posisi)', 'options' => [10, 25, 40]],
                                    '7_c' => ['label' => 'Mengukur bidai & masukkan mitela sesuai ketentuan', 'options' => [10, 25, 40]],
                                    '7_d' => ['label' => 'Pengikatan pada sendi yang banyak bergerak', 'options' => [10, 25, 40]],
                                ]
                            ],
                            8 => [
                                'title' => '8. CEK FISIK (PLNB)',
                                'max' => 25,
                                'items' => [
                                    '8_a' => ['label' => 'Kepala', 'options' => [0, 3, 5]],
                                    '8_b' => ['label' => 'Leher', 'options' => [0, 3, 5]],
                                    '8_c' => ['label' => 'Badan termasuk perut & punggung', 'options' => [0, 3, 5]],
                                    '8_d' => ['label' => 'Alat gerak atas & GSS', 'options' => [0, 3, 5]],
                                    '8_e' => ['label' => 'Alat gerak bawah & GSS', 'options' => [0, 3, 5]],
                                ]
                            ],
                            9 => [
                                'title' => '9. RIWAYAT PENDERITA',
                                'max' => 10,
                                'items' => [
                                    '9_a' => ['label' => 'Wawancara KOMPAK', 'options' => [0, 5, 10]],
                                ]
                            ],
                            10 => [
                                'title' => '10. PELAPORAN & KERJASAMA',
                                'max' => 20,
                                'items' => [
                                    '10_a' => ['label' => 'Kartu pelaporan diisi tepat & lengkap', 'options' => [0, 5, 10]],
                                    '10_b' => ['label' => 'Kerjasama tim kompak & dinamis', 'options' => [0, 5, 10]],
                                ]
                            ],
                            11 => [
                                'title' => '11. SOAL PENGETAHUAN WIRA',
                                'max' => 150,
                                'items' => [
                                    '11_a' => ['label' => '1. Pengertian Pertolongan Pertama adalah ? (Nilai Max: 35)', 'options' => [0, 20, 35], 'allow_manual' => true, 'max' => 35],
                                    '11_b' => ['label' => '2. Pengertian Syok adalah (Nilai Max: 40)', 'options' => [0, 20, 40], 'allow_manual' => true, 'max' => 40],
                                    '11_c' => ['label' => '3. Sebutkan gejala & tanda kedaruratan medis/ Penyakit mendadak (masing-masing 3) (Nilai Max: 75)', 'options' => [0, 40, 75], 'allow_manual' => true, 'max' => 75],
                                ]
                            ],
                        ];
                    } else { // Madya (Standar Kategori 164)
                        $ppSections = [
                            1 => [
                                'title' => '1. APD (ALAT PELINDUNG DIRI)',
                                'max' => 20,
                                'items' => [
                                    '1_a' => ['label' => 'Terpasang sarung tangan lateks', 'options' => [0, 5, 10]],
                                    '1_b' => ['label' => 'Terpasang masker', 'options' => [0, 5, 10]],
                                ]
                            ],
                            2 => [
                                'title' => '2. PENILAIAN KEADAAN',
                                'max' => 30,
                                'items' => [
                                    '2_a' => ['label' => 'Menjelaskan mekanisme kejadian', 'options' => [0, 5, 10]],
                                    '2_b' => ['label' => 'Memperkenalkan diri dan tim', 'options' => [0, 5, 10]],
                                    '2_c' => ['label' => 'Meminta izin dan saksi', 'options' => [0, 5, 10]],
                                ]
                            ],
                            3 => [
                                'title' => '3. PENILAIAN KEAMANAN',
                                'max' => 10,
                                'items' => [
                                    '3_a' => ['label' => 'Menyimpulkan keadaan lokasi kejadian', 'options' => [0, 5, 10]],
                                ]
                            ],
                            4 => [
                                'title' => '4. PENILAIAN DINI',
                                'max' => 185,
                                'items' => [
                                    '4_a' => ['label' => 'Menyimpulkan kesan umum kasus medis', 'options' => [0, 30]],
                                    '4_b' => ['label' => 'Cek respon suara dan nyeri', 'options' => [0, 10, 20]],
                                    '4_c' => ['label' => 'Meminta bantuan Guru / UKS', 'options' => [0, 10]],
                                    '4_d' => ['label' => 'Menstabilkan korban ke posisi terlentang', 'options' => [0, 5, 10]],
                                    '4_e' => ['label' => 'Buka jalan nafas (ADTD)', 'options' => [0, 10, 25]],
                                    '4_f' => ['label' => 'Cek nafas (LDR 3-5 detik) & menyimpulkan', 'options' => [0, 15, 30]],
                                    '4_g' => ['label' => 'Cek nadi karotis (5-10 detik) & menyimpulkan', 'options' => [0, 15, 30]],
                                    '4_h' => ['label' => 'Kontrol perdarahan 5 bagian & menyimpulkan', 'options' => [0, 15, 30]],
                                ]
                            ],
                            5 => [
                                'title' => '5. PEMERIKSAAN TANDA VITAL',
                                'max' => 100,
                                'items' => [
                                    '5_a' => ['label' => 'Nadi 1 menit (diukur & diperiksa tepat)', 'options' => [5, 10, 20]],
                                    '5_b' => ['label' => 'Nafas 1 menit (diukur & diperiksa tepat)', 'options' => [5, 10, 20]],
                                    '5_c' => ['label' => 'Suhu (menyimpulkan hasil dari korban)', 'options' => [5, 10, 20]],
                                    '5_d' => ['label' => 'Kondisi, keadaan, dan warna kulit', 'options' => [5, 10, 20]],
                                    '5_e' => ['label' => 'Menyimpulkan adanya gangguan medis (pingsan)', 'options' => [5, 10, 20]],
                                ]
                            ],
                            6 => [
                                'title' => '6. PENANGANAN PINGSAN (KASUS 1)',
                                'max' => 200,
                                'items' => [
                                    '6_a' => ['label' => 'Cek respon dan membuka jalan nafas', 'options' => [10, 25, 50]],
                                    '6_b' => ['label' => 'Tinggikan tungkai & longgarkan pakaian', 'options' => [10, 25, 50]],
                                    '6_c' => ['label' => 'Selimuti korban seluruh bagian tubuh', 'options' => [10, 25, 50]],
                                    '6_d' => ['label' => 'Memberi oksigen', 'options' => [10, 25, 50]],
                                ]
                            ],
                            7 => [
                                'title' => '7. PENANGANAN ROBEK (KASUS 2)',
                                'max' => 160,
                                'items' => [
                                    '7_a' => ['label' => 'Tepat menentukan posisi luka (kanan/kiri/atas/bawah)', 'options' => [0, 10]],
                                    '7_b' => ['label' => 'Kendalikan perdarahan (TET)', 'options' => [10, 25, 50]],
                                    '7_c' => ['label' => 'Bersihkan sekitar luka & antiseptik', 'options' => [10, 25, 50]],
                                    '7_d' => ['label' => 'Balut luka dengan tepat & istirahatkan', 'options' => [10, 25, 50]],
                                ]
                            ],
                            8 => [
                                'title' => '8. CEK FISIK (PLNB)',
                                'max' => 25,
                                'items' => [
                                    '8_a' => ['label' => 'Kepala', 'options' => [0, 3, 5]],
                                    '8_b' => ['label' => 'Leher', 'options' => [0, 3, 5]],
                                    '8_c' => ['label' => 'Badan termasuk perut & punggung', 'options' => [0, 3, 5]],
                                    '8_d' => ['label' => 'Alat gerak atas & GSS', 'options' => [0, 3, 5]],
                                    '8_e' => ['label' => 'Alat gerak bawah & GSS', 'options' => [0, 3, 5]],
                                ]
                            ],
                            9 => [
                                'title' => '9. RIWAYAT PENDERITA',
                                'max' => 10,
                                'items' => [
                                    '9_a' => ['label' => 'Wawancara KOMPAK', 'options' => [0, 5, 10]],
                                ]
                            ],
                            10 => [
                                'title' => '10. PELAPORAN & KERJASAMA',
                                'max' => 20,
                                'items' => [
                                    '10_a' => ['label' => 'Kartu pelaporan diisi tepat & lengkap', 'options' => [0, 5, 10]],
                                    '10_b' => ['label' => 'Kerjasama tim kompak & dinamis', 'options' => [0, 5, 10]],
                                ]
                            ],
                            11 => [
                                'title' => '11. SOAL PENGETAHUAN MADYA',
                                'max' => 150,
                                'items' => [
                                    '11_a' => ['label' => '1. Pengertian Pingsan adalah (Nilai Max: 50)', 'options' => [0, 25, 50], 'allow_manual' => true, 'max' => 50],
                                    '11_b' => ['label' => '2. Definisi luka, klasifikasi luka dan jenis-jenis luka min 5 (Nilai Max: 100)', 'options' => [0, 50, 100], 'allow_manual' => true, 'max' => 100],
                                ]
                            ],
                        ];
                    }

                    $scenarioBannerGrad = match ($catLevel) {
                        'Mula' => 'from-emerald-950/90 to-slate-900 border-emerald-600/30',
                        'Wira' => 'from-amber-950/90 to-slate-900 border-amber-600/30',
                        default => 'from-blue-950/90 to-slate-900 border-blue-600/30',
                    };
                    $scenarioIconBox = match ($catLevel) {
                        'Mula' => 'bg-emerald-600/30 border-emerald-500/40 text-emerald-400',
                        'Wira' => 'bg-amber-500/25 border-amber-400/40 text-amber-400',
                        default => 'bg-blue-600/30 border-blue-500/40 text-blue-400',
                    };
                    $scenarioTitleText = match ($catLevel) {
                        'Mula' => 'text-emerald-300',
                        'Wira' => 'text-amber-300',
                        default => 'text-blue-300',
                    };
                    $scenarioPill = match ($catLevel) {
                        'Mula' => 'bg-emerald-600/30 border-emerald-400/40 text-white',
                        'Wira' => 'bg-amber-500/30 border-amber-400/40 text-amber-200',
                        default => 'bg-blue-600/30 border-blue-400/40 text-white',
                    };
                @endphp

                <!-- Banner Skenario Kasus Korban Lapangan -->
                <div class="bg-gradient-to-r {{ $scenarioBannerGrad }} rounded-2xl p-2.5 border flex items-center justify-between shadow-xs">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl {{ $scenarioIconBox }} border flex items-center justify-center text-sm shrink-0">
                            <i class="fa-solid fa-kit-medical"></i>
                        </div>
                        <div>
                            <span class="text-[8.5px] font-black uppercase {{ $scenarioTitleText }} block tracking-wider">KORBAN 1 • SKENARIO KASUS LAPANGAN:</span>
                            <div class="text-xs font-black text-white flex items-center gap-1.5 mt-0.5">
                                <span class="px-2 py-0.5 rounded {{ $scenarioPill }} border text-[10px]">{{ $scenarioTitle }}</span>
                            </div>
                        </div>
                    </div>
                    <span class="text-[8px] font-bold text-slate-400 bg-slate-900 px-2 py-1 rounded-lg border border-slate-800 shrink-0">
                        Kasus 1
                    </span>
                </div>

                <!-- Stopwatch & Input Koreksi Waktu (Mobile PP) -->
                <div class="bg-slate-900 rounded-2xl p-3 border border-slate-800 space-y-2.5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-black uppercase text-slate-300 flex items-center gap-1.5">
                            <i class="fa-solid fa-stopwatch text-sky-400"></i> TIMER TINDAKAN PRAKTIK
                        </span>
                        <span class="text-[8.5px] font-mono text-slate-400 bg-slate-950 px-2 py-0.5 rounded border border-slate-800">
                            {{ $targetTimeLabel }}
                        </span>
                    </div>
                    
                    <div class="flex items-center justify-between bg-black/60 rounded-xl p-2.5 border border-slate-800">
                        <div>
                            <div id="stopwatch-display" class="text-2xl font-black font-mono-num text-emerald-400 tracking-wider">
                                {{ sprintf('%02d:%02d', $recordedMinutes, $recordedSeconds) }}
                            </div>
                            <div class="text-[8px] text-slate-400 mt-0.5 font-bold">Waktu Pelaksanaan Lapangan</div>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" onclick="toggleStopwatch()" class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs active:scale-95 transition flex items-center gap-1 shadow">
                                <i id="icon-timer-btn" class="fa-solid fa-play text-[9px]"></i>
                                <span id="label-timer-btn">Mulai</span>
                            </button>
                            <button type="button" onclick="resetStopwatch()" class="p-1.5 px-2.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs border border-slate-700 active:scale-95 transition" title="Reset">
                                <i class="fa-solid fa-rotate-right"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Koreksi Waktu Manual Fleksibel -->
                    <div class="bg-slate-950/70 rounded-xl p-2 border border-slate-800/80 flex items-center justify-between gap-2">
                        <span class="text-[9.5px] font-bold text-slate-400 shrink-0">Koreksi Manual:</span>
                        <div class="flex items-center gap-1.5">
                            <div class="flex items-center gap-1">
                                <input type="number" id="input-minutes-box" value="{{ $recordedMinutes }}" min="0" max="180" oninput="syncManualTime()" class="w-12 bg-black/60 border border-slate-700 rounded-lg py-1 text-center font-mono font-bold text-xs text-white">
                                <span class="text-[9px] text-slate-500">m</span>
                            </div>
                            <span class="text-slate-600">:</span>
                            <div class="flex items-center gap-1">
                                <input type="number" id="input-seconds-box" value="{{ $recordedSeconds }}" min="0" max="59" oninput="syncManualTime()" class="w-12 bg-black/60 border border-slate-700 rounded-lg py-1 text-center font-mono font-bold text-xs text-white">
                                <span class="text-[9px] text-slate-500">s</span>
                            </div>
                        </div>
                    </div>
                </div>

                @php
                    $activeBtnClass = match ($catLevel) {
                        'Mula' => 'bg-emerald-600 text-white shadow-md shadow-emerald-500/30 border border-emerald-400',
                        'Wira' => 'bg-amber-500 text-slate-950 shadow-md shadow-amber-500/30 border border-amber-400 font-black',
                        default => 'bg-blue-600 text-white shadow-md shadow-blue-500/30 border border-blue-400',
                    };
                    $subtotalPillColor = match ($catLevel) {
                        'Mula' => 'text-emerald-400 bg-emerald-950/70 border-emerald-800/40',
                        'Wira' => 'text-amber-400 bg-amber-950/70 border-amber-800/40',
                        default => 'text-sky-400 bg-blue-950/70 border-blue-800/40',
                    };
                    $subtotalTextColor = match ($catLevel) {
                        'Mula' => 'text-emerald-400',
                        'Wira' => 'text-amber-400',
                        default => 'text-sky-400',
                    };
                @endphp

                <!-- DAFTAR BAGIAN PENILAIAN RESMI PERTOLONGAN PERTAMA (TOUCH-FRIENDLY PILLS) -->
                <div class="space-y-3">
                    @foreach ($ppSections as $secNum => $sec)
                        @php
                            $secSubtotal = intval($existingSubtotals[$secNum] ?? 0);
                        @endphp
                        <input type="hidden" name="subtotals[{{ $secNum }}]" id="subtotal-input-{{ $secNum }}" value="{{ $secSubtotal }}">
                        
                        <div class="bg-slate-900 rounded-2xl p-3 border border-slate-800 space-y-2.5 shadow-sm">
                            <div class="flex items-center justify-between border-b border-slate-800/80 pb-2">
                                <span class="text-[11px] font-black text-slate-100 uppercase tracking-wide">
                                    {{ $sec['title'] }}
                                </span>
                                <span class="text-[9.5px] font-mono-num font-bold {{ $subtotalPillColor }} px-2 py-0.5 rounded-lg border">
                                    Subtotal: <span id="subtotal-display-{{ $secNum }}">{{ $secSubtotal }}</span> / {{ $sec['max'] }}
                                </span>
                            </div>

                            @foreach ($sec['items'] as $itemKey => $item)
                                @php
                                    $itemOptions = in_array(0, $item['options'], true)
                                        ? $item['options']
                                        : array_merge([0], $item['options']);
                                    $currVal = isset($existingRubric[$itemKey]) ? intval($existingRubric[$itemKey]) : null;
                                    $optGridCols = match (count($itemOptions)) {
                                        2 => 'grid-cols-2',
                                        3 => 'grid-cols-3',
                                        4 => 'grid-cols-4',
                                        5 => 'grid-cols-5',
                                        default => 'grid-cols-4',
                                    };
                                @endphp
                                <input type="hidden" name="rubric[{{ $itemKey }}]" id="rubric_{{ $itemKey }}" value="{{ $currVal !== null ? $currVal : $itemOptions[0] }}" class="rubric-pp-item" data-section="{{ $secNum }}">
                                
                                <div class="p-2.5 rounded-xl bg-slate-950/60 border border-slate-800/80">
                                    <div class="flex items-center justify-between text-[10.5px] mb-2">
                                        <span class="text-slate-200 font-semibold leading-snug">&bull; {{ $item['label'] }}</span>
                                        <span id="display_{{ $itemKey }}" class="font-mono-num font-black text-xs {{ $subtotalTextColor }} shrink-0 ml-2">
                                            {{ $currVal !== null ? $currVal : $itemOptions[0] }}
                                        </span>
                                    </div>
                                    <div class="grid {{ $optGridCols }} gap-1.5">
                                        @foreach ($itemOptions as $opt)
                                            @php
                                                $isSelected = ($currVal !== null) ? ($currVal == $opt) : ($loop->first);
                                            @endphp
                                            <button type="button" onclick="setPpScore('{{ $itemKey }}', {{ $opt }}, {{ $secNum }}, this)" data-val="{{ $opt }}" class="btn-pp-{{ $itemKey }} py-2.5 rounded-xl font-mono text-xs font-bold transition flex items-center justify-center gap-1 active:scale-95 {{ $isSelected ? $activeBtnClass : 'bg-slate-800 text-slate-400 border border-slate-700/80' }}">
                                                {{ $opt }}
                                            </button>
                                        @endforeach
                                    </div>
                                    @if(!empty($item['allow_manual']))
                                        @php
                                            $currAnswer = $existingRubric[$itemKey . '_answer'] ?? '';
                                        @endphp
                                        <div class="mt-2 space-y-2 bg-black/40 border border-slate-800 rounded-xl p-2.5">
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-400 mb-1">Jawaban yang tepat:</label>
                                                <textarea name="rubric[{{ $itemKey }}_answer]" rows="2" placeholder="Tuliskan catatan / jawaban tepat peserta..." class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-xs text-white focus:border-emerald-400 focus:outline-none">{{ $currAnswer }}</textarea>
                                            </div>
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-[10px] font-bold text-slate-400">Nilai (Max: {{ $item['max'] }}):</span>
                                                <div class="flex items-center gap-1.5">
                                                    <input type="number" id="manual_pp_{{ $itemKey }}" min="0" max="{{ $item['max'] }}" value="{{ $currVal !== null ? $currVal : $itemOptions[0] }}"
                                                        oninput="onManualPpInput('{{ $itemKey }}', this.value, {{ $item['max'] }}, {{ $secNum }})"
                                                        class="w-16 bg-slate-900 border border-slate-600 rounded-lg py-1 text-center font-mono font-black text-xs text-white focus:border-emerald-400 focus:outline-none">
                                                    <span class="text-[10px] font-mono text-slate-400">/ {{ $item['max'] }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>

            @elseif ($isFavorite)
                <!-- ========================================================================= -->
                <!-- 5. PMR FAVORITE (ENGAGEMENT MEDIA SOSIAL: LIKES x1 & STIKER x2)           -->
                <!-- ========================================================================= -->
                @php
                    $existingLikes = (int) old('rubric.likes', $existingRubric['likes'] ?? 0);
                    $existingStickers = (int) old('rubric.stickers', $existingRubric['stickers'] ?? 0);
                    $existingFavTotal = ($existingLikes * 1) + ($existingStickers * 2);
                @endphp

                <!-- Banner Formula PMR Favorit (Sesuai Konsep Desktop) -->
                <div class="bg-gradient-to-r from-rose-950/80 via-purple-950/70 to-pink-950/80 rounded-2xl p-3 border border-rose-500/40 space-y-1.5 shadow-sm">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-2.5 py-0.5 rounded-lg font-black text-[9.5px] bg-rose-600 text-white uppercase tracking-wider">
                            <i class="fa-solid fa-heart mr-1"></i> Formula PMR Favorit
                        </span>
                        <span class="text-[9.5px] font-bold text-purple-300">Bilangan Bulat</span>
                    </div>
                    <div class="text-xs font-black text-white leading-snug">
                        Total Poin = (Jumlah Like &times; 1) + (Jumlah Stiker &times; 2)
                    </div>
                    <div class="text-[10px] text-slate-300 font-medium">
                        <i class="fa-solid fa-circle-check text-purple-400 mr-1"></i>
                        Bobot Stiker: <strong class="text-purple-300">2 Poin</strong> &bull; Like: <strong class="text-rose-300">1 Poin</strong>
                    </div>
                </div>

                <!-- Card 1: Jumlah Likes (x1 Poin) -->
                <div class="bg-slate-900 rounded-2xl p-3.5 border border-rose-500/30 space-y-2.5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <label for="input-fav-likes" class="text-xs font-black text-rose-300 uppercase tracking-wide flex items-center gap-1.5">
                                <i class="fa-solid fa-heart text-rose-500"></i> Jumlah Likes (&times;1)
                            </label>
                            <span class="text-[10px] text-slate-400 font-semibold">1 Like = 1 Poin</span>
                        </div>
                        <span id="fav-likes-points-badge" class="px-2.5 py-1 rounded-xl bg-rose-950/80 border border-rose-500/40 font-mono font-black text-xs text-rose-300">
                            {{ $existingLikes }} Poin
                        </span>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" onclick="adjustFavoriteField('likes', -1)" class="w-12 h-12 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 font-black text-slate-100 text-2xl flex items-center justify-center active:scale-95 transition">−</button>
                        <input type="number" min="0" step="1" inputmode="numeric" name="rubric[likes]" id="input-fav-likes"
                            value="{{ $existingLikes }}"
                            oninput="recalculateFavorite()"
                            class="flex-1 bg-black/50 border border-rose-500/40 rounded-xl py-2.5 px-3 text-center font-mono font-black text-2xl text-white focus:outline-none focus:border-rose-400 shadow-inner">
                        <button type="button" onclick="adjustFavoriteField('likes', 1)" class="w-12 h-12 rounded-xl bg-rose-600 hover:bg-rose-500 font-black text-white text-2xl flex items-center justify-center active:scale-95 transition">+</button>
                    </div>

                    <div class="grid grid-cols-4 gap-1.5 pt-0.5">
                        <button type="button" onclick="adjustFavoriteField('likes', 5)" class="py-1.5 rounded-lg bg-slate-800/90 hover:bg-rose-950/70 border border-slate-700/80 text-[10px] font-mono font-bold text-rose-300 active:scale-95 transition">+5</button>
                        <button type="button" onclick="adjustFavoriteField('likes', 10)" class="py-1.5 rounded-lg bg-slate-800/90 hover:bg-rose-950/70 border border-slate-700/80 text-[10px] font-mono font-bold text-rose-300 active:scale-95 transition">+10</button>
                        <button type="button" onclick="adjustFavoriteField('likes', 50)" class="py-1.5 rounded-lg bg-slate-800/90 hover:bg-rose-950/70 border border-slate-700/80 text-[10px] font-mono font-bold text-rose-300 active:scale-95 transition">+50</button>
                        <button type="button" onclick="adjustFavoriteField('likes', 100)" class="py-1.5 rounded-lg bg-slate-800/90 hover:bg-rose-950/70 border border-slate-700/80 text-[10px] font-mono font-bold text-rose-300 active:scale-95 transition">+100</button>
                    </div>
                </div>

                <!-- Card 2: Jumlah Stiker (x2 Poin) -->
                <div class="bg-slate-900 rounded-2xl p-3.5 border border-purple-500/30 space-y-2.5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <label for="input-fav-stickers" class="text-xs font-black text-purple-300 uppercase tracking-wide flex items-center gap-1.5">
                                <i class="fa-solid fa-star text-purple-400"></i> Jumlah Stiker (&times;2)
                            </label>
                            <span class="text-[10px] text-purple-300/80 font-bold">1 Stiker = 2 Poin</span>
                        </div>
                        <span id="fav-stickers-points-badge" class="px-2.5 py-1 rounded-xl bg-purple-950/80 border border-purple-500/40 font-mono font-black text-xs text-purple-300">
                            {{ $existingStickers * 2 }} Poin
                        </span>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" onclick="adjustFavoriteField('stickers', -1)" class="w-12 h-12 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 font-black text-slate-100 text-2xl flex items-center justify-center active:scale-95 transition">−</button>
                        <input type="number" min="0" step="1" inputmode="numeric" name="rubric[stickers]" id="input-fav-stickers"
                            value="{{ $existingStickers }}"
                            oninput="recalculateFavorite()"
                            class="flex-1 bg-black/50 border border-purple-500/40 rounded-xl py-2.5 px-3 text-center font-mono font-black text-2xl text-white focus:outline-none focus:border-purple-400 shadow-inner">
                        <button type="button" onclick="adjustFavoriteField('stickers', 1)" class="w-12 h-12 rounded-xl bg-purple-600 hover:bg-purple-500 font-black text-white text-2xl flex items-center justify-center active:scale-95 transition">+</button>
                    </div>

                    <div class="grid grid-cols-4 gap-1.5 pt-0.5">
                        <button type="button" onclick="adjustFavoriteField('stickers', 5)" class="py-1.5 rounded-lg bg-slate-800/90 hover:bg-purple-950/70 border border-slate-700/80 text-[10px] font-mono font-bold text-purple-300 active:scale-95 transition">+5</button>
                        <button type="button" onclick="adjustFavoriteField('stickers', 10)" class="py-1.5 rounded-lg bg-slate-800/90 hover:bg-purple-950/70 border border-slate-700/80 text-[10px] font-mono font-bold text-purple-300 active:scale-95 transition">+10</button>
                        <button type="button" onclick="adjustFavoriteField('stickers', 50)" class="py-1.5 rounded-lg bg-slate-800/90 hover:bg-purple-950/70 border border-slate-700/80 text-[10px] font-mono font-bold text-purple-300 active:scale-95 transition">+50</button>
                        <button type="button" onclick="adjustFavoriteField('stickers', 100)" class="py-1.5 rounded-lg bg-slate-800/90 hover:bg-purple-950/70 border border-slate-700/80 text-[10px] font-mono font-bold text-purple-300 active:scale-95 transition">+100</button>
                    </div>
                </div>

                <!-- Ringkasan Kalkulasi Poin PMR Favorite -->
                <div class="bg-slate-900/90 rounded-2xl p-3 border border-slate-800">
                    <div class="grid grid-cols-3 gap-2 text-center">
                        <div class="bg-slate-950/80 rounded-xl p-2 border border-rose-500/20">
                            <div class="text-[9px] font-bold text-slate-400 uppercase">Likes &times; 1</div>
                            <div id="fav-summary-likes" class="text-sm font-mono font-black text-rose-400 mt-0.5">{{ $existingLikes }}</div>
                        </div>
                        <div class="bg-slate-950/80 rounded-xl p-2 border border-purple-500/20">
                            <div class="text-[9px] font-bold text-slate-400 uppercase">Stiker &times; 2</div>
                            <div id="fav-summary-stickers" class="text-sm font-mono font-black text-purple-400 mt-0.5">{{ $existingStickers * 2 }}</div>
                        </div>
                        <div class="bg-gradient-to-br from-rose-950/70 to-purple-950/70 rounded-xl p-2 border border-rose-500/40">
                            <div class="text-[9px] font-bold text-rose-200 uppercase">Total Poin</div>
                            <div id="fav-summary-total" class="text-sm font-mono font-black text-white mt-0.5">{{ $existingFavTotal }}</div>
                        </div>
                    </div>
                </div>

            @elseif ($isLKCT)
                <!-- ========================================================================= -->
                <!-- 5B. LKCT (KETANGKASAN CUCI TANGAN - 5 KRITERIA RESMI JUKNIS HLM. 6-7)     -->
                <!-- ========================================================================= -->
                @php
                    $lkctCriteria = [
                        ['key' => 'criteria_1', 'label' => '1. Urutan Langkah Cuci Tangan yang Benar', 'max' => 35, 'val' => old('rubric.criteria_1', $existingRubric['criteria_1'] ?? ($existingDetails['criteria_1'] ?? 0))],
                        ['key' => 'criteria_2', 'label' => '2. Kreatifitas Koreografi', 'max' => 20, 'val' => old('rubric.criteria_2', $existingRubric['criteria_2'] ?? ($existingDetails['criteria_2'] ?? 0))],
                        ['key' => 'criteria_3', 'label' => '3. Kekompakan', 'max' => 15, 'val' => old('rubric.criteria_3', $existingRubric['criteria_3'] ?? ($existingDetails['criteria_3'] ?? 0))],
                        ['key' => 'criteria_4', 'label' => '4. Ekspresi Wajah', 'max' => 10, 'val' => old('rubric.criteria_4', $existingRubric['criteria_4'] ?? ($existingDetails['criteria_4'] ?? 0))],
                        ['key' => 'criteria_5', 'label' => '5. Kesesuaian & Kerapihan Kostum', 'max' => 20, 'val' => old('rubric.criteria_5', $existingRubric['criteria_5'] ?? ($existingDetails['criteria_5'] ?? 0))],
                    ];
                @endphp
                <div class="bg-slate-900 rounded-2xl p-3.5 border border-cyan-500/30 space-y-3">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-2">
                        <div>
                            <span class="px-2 py-0.5 rounded bg-cyan-500/20 text-cyan-300 font-black text-[10px] uppercase tracking-wider">LKCT • 5 Kriteria Resmi</span>
                            <p class="text-[10px] text-slate-400 mt-1">Total Maksimal 100 Poin &bull; Batas Waktu Tampil 03:00 Menit</p>
                        </div>
                    </div>
                    @foreach($lkctCriteria as $lc)
                        <div class="bg-slate-950/70 rounded-xl p-2.5 border border-slate-800">
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-[11px] font-extrabold text-slate-200">{{ $lc['label'] }}</label>
                                <span class="text-[10px] font-mono font-bold text-cyan-400">Maks {{ $lc['max'] }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" onclick="adjustLkctField('{{ $lc['key'] }}', -1, {{ $lc['max'] }})" class="w-10 h-10 rounded-lg bg-slate-800 hover:bg-slate-700 font-black text-slate-200 text-lg flex items-center justify-center active:scale-95 transition">−</button>
                                <input type="number" step="0.5" min="0" max="{{ $lc['max'] }}" name="rubric[{{ $lc['key'] }}]" id="input-lkct-{{ $lc['key'] }}"
                                    value="{{ $lc['val'] }}" oninput="recalculateLkct()"
                                    class="rubric-lkct-item flex-1 bg-black/50 border border-slate-700 rounded-lg py-2 text-center font-mono font-black text-lg text-white focus:outline-none focus:border-cyan-500">
                                <button type="button" onclick="adjustLkctField('{{ $lc['key'] }}', 1, {{ $lc['max'] }})" class="w-10 h-10 rounded-lg bg-cyan-600 hover:bg-cyan-500 font-black text-white text-lg flex items-center justify-center active:scale-95 transition">+</button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="bg-slate-900 rounded-2xl p-3.5 border border-slate-800">
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-xs font-black text-slate-200 uppercase tracking-wide">
                            Waktu Tampil (Batas 03:00)
                        </label>
                        <span class="text-[10px] text-cyan-400 font-mono font-bold">mm:ss</span>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-slate-400 font-bold">Menit:</span>
                            <input type="number" name="manual_minutes" id="input-minutes-box" value="{{ old('manual_minutes', $recordedMinutes) }}" min="0" max="30" step="1" oninput="document.getElementById('input-minutes').value = this.value" class="w-full bg-black/40 border border-slate-700 rounded-xl py-2 text-center font-mono font-black text-lg text-white">
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-slate-400 font-bold">Detik:</span>
                            <input type="number" name="manual_seconds" id="input-seconds-box" value="{{ old('manual_seconds', $recordedSeconds) }}" min="0" max="59" step="1" oninput="document.getElementById('input-seconds').value = this.value" class="w-full bg-black/40 border border-slate-700 rounded-xl py-2 text-center font-mono font-black text-lg text-white">
                        </div>
                    </div>
                </div>

            @else
                <!-- ========================================================================= -->
                <!-- 6. FALLBACK UMUM (TOUCH STEPPER & WAKTU) -->
                <!-- ========================================================================= -->
                <div class="bg-slate-900 rounded-2xl p-3.5 border border-slate-800">
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-xs font-black text-slate-200 uppercase tracking-wide">
                            Nilai / Poin
                        </label>
                        <span class="text-[10px] text-slate-400 font-bold">Maks. 100</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="adjustGeneralScore(-1)" class="w-12 h-12 rounded-xl bg-slate-800 hover:bg-slate-700 font-black text-slate-200 text-2xl flex items-center justify-center active:scale-95 transition">-</button>
                        <input type="number" step="0.1" name="fallback_score" id="input-general-score"
                            value="{{ old('fallback_score', old('final_score', $activeScore ? $activeScore->final_score : '0')) }}"
                            oninput="updateGeneralScore(this.value)"
                            class="flex-1 bg-black/40 border border-slate-700 rounded-xl py-2.5 px-3 text-center font-mono font-black text-2xl text-white focus:outline-none focus:border-blue-500 shadow-inner">
                        <button type="button" onclick="adjustGeneralScore(1)" class="w-12 h-12 rounded-xl bg-slate-800 hover:bg-slate-700 font-black text-slate-200 text-2xl flex items-center justify-center active:scale-95 transition">+</button>
                    </div>
                </div>

                <div class="bg-slate-900 rounded-2xl p-3.5 border border-slate-800">
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-xs font-black text-slate-200 uppercase tracking-wide">
                            Waktu Pelaksanaan / Tempuh
                        </label>
                        <span class="text-[10px] text-slate-400 font-mono font-bold">mm:ss</span>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-slate-400 font-bold">Menit:</span>
                            <input type="number" name="manual_minutes" id="input-minutes-box" value="{{ old('manual_minutes', $recordedMinutes) }}" min="0" max="180" step="1" oninput="document.getElementById('input-minutes').value = this.value" class="w-full bg-black/40 border border-slate-700 rounded-xl py-2 text-center font-mono font-black text-lg text-white">
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-slate-400 font-bold">Detik:</span>
                            <input type="number" name="manual_seconds" id="input-seconds-box" value="{{ old('manual_seconds', $recordedSeconds) }}" min="0" max="59" step="1" oninput="document.getElementById('input-seconds').value = this.value" class="w-full bg-black/40 border border-slate-700 rounded-xl py-2 text-center font-mono font-black text-lg text-white">
                        </div>
                    </div>
                </div>
            @endif

            <!-- Catatan Juri Singkat -->
            <div class="bg-slate-900 rounded-xl p-2.5 border border-slate-800">
                <label class="text-[10px] font-bold text-slate-400 block mb-1">Catatan / Evaluasi Dewan Juri (Opsional):</label>
                <input type="text" name="notes" value="{{ old('notes', $activeScore?->notes) }}" placeholder="Contoh: Sangat percaya diri, gerakan tanggap & kompak..." class="w-full text-xs p-2.5 bg-black/40 border border-slate-800 rounded-xl text-slate-200 placeholder-slate-600 focus:outline-none focus:border-blue-500">
            </div>

            <!-- ================= FORM ACTION BAR ================= -->
            <div class="w-full mt-2 mb-2 p-3 bg-slate-900/95 border border-slate-800 rounded-xl shadow-2xl flex items-center justify-between">
                <div>
                    <div id="bottom-bar-subtitle" class="text-[8.5px] text-slate-400 font-bold uppercase tracking-wider">TOTAL SKOR AKHIR</div>
                    <div class="flex items-baseline gap-1">
                        <span id="bottom-bar-score" class="text-xl font-black font-mono text-white leading-tight">0</span>
                        <span id="bottom-bar-max" class="text-[10px] text-slate-400 font-normal">/ 100</span>
                    </div>
                </div>
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white font-black text-xs flex items-center gap-2 shadow-lg active:scale-95 transition disabled:opacity-50 disabled:cursor-not-allowed">
                    <span>SIMPAN & LANJUT</span>
                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </button>
            </div>
        </form>
    @else
        <div class="p-8 text-center text-slate-500 text-sm">
            Tidak ada regu yang dapat dinilai pada cabang lomba ini.
        </div>
    @endif

</div>

@include('jury.partials.camera-modal-and-scripts', ['cameraTeam' => $activeTeam])
@endsection

@push('scripts')
<script>
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const TEAM_ID = {{ $activeTeam ? $activeTeam->id : 'null' }};
    const UPLOAD_URL = '{{ route("jury.upload-photo") }}';
    const DELETE_URL_BASE = '{{ url("/juri/foto") }}';
    const CAT_LEVEL = '{{ $catLevel }}';
    const LKTR_MAX_SECONDS = {{ \App\Http\Controllers\Admin\CompetitionScoreController::getLktrMaxSeconds($category->level ?? 'Madya', $category->gender_category) }};
    const IS_LKTR = {{ $isLKTR ? 'true' : 'false' }};
    const IS_PRS = {{ $isPRS ? 'true' : 'false' }};
    const IS_MEWARNAI = {{ $isMewarnai ? 'true' : 'false' }};
    const IS_OLIM = {{ $isOlim ? 'true' : 'false' }};
    const IS_PP = {{ $isPP ? 'true' : 'false' }};
    const IS_LKCT = {{ $isLKCT ? 'true' : 'false' }};
    const IS_FAVORITE = {{ $isFavorite ? 'true' : 'false' }};

    // ================= KALKULASI & INTERAKSI SKOR LIVE =================

    // 1. LKTR (KETANGKASAN TANDU)
    function handleLktrDirectInput(key, maxVal, rawVal) {
        let val = (rawVal || '').toString().trim();
        let numVal = val === '' ? null : parseInt(val, 10);
        if (numVal !== null) {
            if (numVal > maxVal) numVal = maxVal;
            if (numVal < 0) numVal = 0;
            const box = document.getElementById('input_box_' + key);
            if (box && box.value != numVal) box.value = numVal;
        }
        const hiddenEl = document.getElementById('rubric_' + key);
        if (hiddenEl) hiddenEl.value = numVal !== null ? numVal : '';
        highlightLktrPill(key, numVal, maxVal);
        recalculateLktr();
    }

    function setLktrRubricPill(key, targetVal, maxVal) {
        const box = document.getElementById('input_box_' + key);
        if (box) box.value = targetVal;
        const hiddenEl = document.getElementById('rubric_' + key);
        if (hiddenEl) hiddenEl.value = targetVal;
        highlightLktrPill(key, targetVal, maxVal);
        recalculateLktr();
    }

    function stepLktrValue(key, delta, maxVal) {
        const box = document.getElementById('input_box_' + key);
        let curr = parseInt(box && box.value !== '' ? box.value : 0, 10) || 0;
        let nextVal = curr + delta;
        if (nextVal < 0) nextVal = 0;
        if (nextVal > maxVal) nextVal = maxVal;
        if (box) box.value = nextVal;
        const hiddenEl = document.getElementById('rubric_' + key);
        if (hiddenEl) hiddenEl.value = nextVal;
        highlightLktrPill(key, nextVal, maxVal);
        recalculateLktr();
    }

    function highlightLktrPill(key, val, maxVal) {
        document.querySelectorAll('.btn-pill-' + key).forEach(btn => {
            btn.classList.remove('pill-active-theme', 'text-white');
            btn.classList.add('border-slate-800', 'bg-slate-900', 'text-slate-400');
        });
        if (val === null || val === undefined || isNaN(val)) return;

        let activeIdx = -1;
        if (maxVal === 43) {
            if (val <= 14) activeIdx = 0;
            else if (val <= 28) activeIdx = 1;
            else activeIdx = 2;
        } else if (maxVal === 133) {
            if (val <= 44) activeIdx = 0;
            else if (val <= 88) activeIdx = 1;
            else activeIdx = 2;
        }
        if (activeIdx >= 0) {
            const activeBtn = document.getElementById(`btn_pill_${key}_${activeIdx}`);
            if (activeBtn) {
                activeBtn.classList.remove('border-slate-800', 'bg-slate-900', 'text-slate-400');
                activeBtn.classList.add('pill-active-theme', 'text-white');
            }
        }
    }

    function stepManualTime(inputId, delta) {
        const input = document.getElementById(inputId);
        if (!input) return;
        const min = parseInt(input.min || '0', 10);
        const max = parseInt(input.max || '59', 10);
        const current = parseInt(input.value, 10) || 0;
        const next = Math.max(min, Math.min(max, current + delta));
        input.value = String(next).padStart(2, '0');
        handleManualTimeChange();
    }

    function handleManualTimeChange() {
        const m = parseInt(document.getElementById('input-minutes-box').value, 10) || 0;
        const s = parseInt(document.getElementById('input-seconds-box').value, 10) || 0;
        stopwatchSeconds = (m * 60) + s;
        updateStopwatchUI();
    }

    function calculateLktrTimeScore(seconds) {
        if (seconds <= 0 || seconds > LKTR_MAX_SECONDS) return 0;
        if (LKTR_MAX_SECONDS === 600) {
            const score = 300 - Math.round(seconds * 0.5);
            return Math.max(0, Math.min(300, score));
        }
        if (LKTR_MAX_SECONDS === 300) {
            return Math.max(0, Math.min(300, 300 - seconds));
        }
        if (LKTR_MAX_SECONDS === 330) {
            if (seconds <= 300) {
                const score = 300 - Math.round(seconds * (250 / 300));
                return Math.max(51, Math.min(300, score));
            }
            const diff = seconds - 300;
            const score = 51 - Math.round(diff * (51 / 30));
            return Math.max(0, Math.min(51, score));
        }
        if (seconds <= 300) {
            const score = 300 - Math.round(seconds * (250 / 300));
            return Math.max(51, Math.min(300, score));
        }
        const diff = seconds - 300;
        const score = 51 - Math.round(diff * (51 / 60));
        return Math.max(0, Math.min(51, score));
    }

    function getLktrTierInfo(seconds) {
        if (seconds <= 0) return { label: 'Belum Diisi' };
        if (LKTR_MAX_SECONDS === 600) {
            if (seconds <= 60) return { label: '0-1 Menit (271-300 Pts)' };
            if (seconds <= 120) return { label: '1.1-2 Menit (241-270 Pts)' };
            if (seconds <= 180) return { label: '2.1-3 Menit (211-240 Pts)' };
            if (seconds <= 240) return { label: '3.1-4 Menit (181-210 Pts)' };
            if (seconds <= 300) return { label: '4.1-5 Menit (151-180 Pts)' };
            if (seconds <= 360) return { label: '5.1-6 Menit (121-150 Pts)' };
            if (seconds <= 420) return { label: '6.1-7 Menit (91-120 Pts)' };
            if (seconds <= 480) return { label: '7.1-8 Menit (61-90 Pts)' };
            if (seconds <= 540) return { label: '8.1-9 Menit (31-60 Pts)' };
            if (seconds <= 600) return { label: '9.1-10 Menit (0-30 Pts)' };
            return { label: '> 10:00 Menit (0 Poin)' };
        }
        if (LKTR_MAX_SECONDS === 300) {
            if (seconds <= 60) return { label: '0-1 Menit (241-300 Pts)' };
            if (seconds <= 120) return { label: '1.1-2 Menit (181-240 Pts)' };
            if (seconds <= 180) return { label: '2.1-3 Menit (121-180 Pts)' };
            if (seconds <= 240) return { label: '3.1-4 Menit (61-120 Pts)' };
            if (seconds <= 300) return { label: '4.1-5 Menit (0-60 Pts)' };
            return { label: '> 05:00 Menit (0 Poin)' };
        }
        if (LKTR_MAX_SECONDS === 330) {
            if (seconds <= 60) return { label: '0-1 Menit (251-300 Pts)' };
            if (seconds <= 120) return { label: '1.1-2 Menit (201-250 Pts)' };
            if (seconds <= 180) return { label: '2.1-3 Menit (151-200 Pts)' };
            if (seconds <= 240) return { label: '3.1-4 Menit (101-150 Pts)' };
            if (seconds <= 300) return { label: '4.1-5 Menit (51-100 Pts)' };
            if (seconds <= 330) return { label: '5.1-5:30 Menit (0-51 Pts)' };
            return { label: '> 05:30 Menit (0 Poin)' };
        }
        if (seconds <= 60) return { label: '0-1 Menit (251-300 Pts)' };
        if (seconds <= 120) return { label: '1.1-2 Menit (201-250 Pts)' };
        if (seconds <= 180) return { label: '2.1-3 Menit (151-200 Pts)' };
        if (seconds <= 240) return { label: '3.1-4 Menit (101-150 Pts)' };
        if (seconds <= 300) return { label: '4.1-5 Menit (51-100 Pts)' };
        if (seconds <= 360) return { label: '5.1-6 Menit (0-51 Pts)' };
        return { label: '> 06:00 Menit (0 Poin)' };
    }

    function recalculateLktr() {
        let subKetepatan = 0;
        document.querySelectorAll('.rubric-lktr-ketepatan').forEach(el => {
            subKetepatan += parseFloat(el.value) || 0;
        });
        const subKetEl = document.getElementById('subtotal-ketepatan');
        if (subKetEl) subKetEl.innerText = subKetepatan;

        let subKekuatan = 0;
        document.querySelectorAll('.rubric-lktr-kekuatan').forEach(el => {
            subKekuatan += parseFloat(el.value) || 0;
        });
        const subKekEl = document.getElementById('subtotal-kekuatan');
        if (subKekEl) subKekEl.innerText = subKekuatan;

        const mins = parseInt(document.getElementById('input-minutes').value) || 0;
        const secs = parseInt(document.getElementById('input-seconds').value) || 0;
        const totalSeconds = (mins * 60) + secs;
        const timeScore = calculateLktrTimeScore(totalSeconds);
        const tierInfo = getLktrTierInfo(totalSeconds);

        const timePtsEl = document.getElementById('display-time-points');
        if (timePtsEl) timePtsEl.innerText = '+' + timeScore + ' Pts';

        const tierEl = document.getElementById('time-tier-label');
        if (tierEl) tierEl.innerText = tierInfo.label;

        const technicalScore = subKetepatan + subKekuatan;
        const grandTotal = technicalScore + timeScore;

        const inSubKet = document.getElementById('input-subtotal-ketepatan');
        if (inSubKet) inSubKet.value = subKetepatan;
        const inSubKek = document.getElementById('input-subtotal-kekuatan');
        if (inSubKek) inSubKek.value = subKekuatan;
        const inSubTek = document.getElementById('input-subtotal-teknis');
        if (inSubTek) inSubTek.value = technicalScore;
        const inSubWak = document.getElementById('input-subtotal-waktu');
        if (inSubWak) inSubWak.value = timeScore;

        document.getElementById('input-final-score').value = grandTotal;
        document.getElementById('bottom-bar-subtitle').innerText = `TEKNIS: ${technicalScore} + WAKTU: ${timeScore}`;
        document.getElementById('bottom-bar-score').innerText = grandTotal;
        document.getElementById('bottom-bar-max').innerText = '/ 1000 POIN';
    }

    // 2. PRS
    function setPrsScore(key, val, max, btn) {
        document.getElementById('rubric_' + key).value = val;
        const displayEl = document.getElementById('display_' + key);
        if (displayEl) {
            displayEl.innerText = val + ' / ' + max;
        }
        document.querySelectorAll('.btn-prs-' + key).forEach(b => {
            b.className = 'btn-prs-' + key + ' py-2 rounded-xl text-xs transition active:scale-95 bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700/60 font-bold';
        });
        if (CAT_LEVEL === 'Wira') {
            btn.className = 'btn-prs-' + key + ' py-2 rounded-xl text-xs transition active:scale-95 bg-gradient-to-r from-amber-500 to-yellow-500 text-slate-950 font-black shadow-md shadow-amber-500/40 border border-amber-300';
        } else {
            btn.className = 'btn-prs-' + key + ' py-2 rounded-xl text-xs transition active:scale-95 bg-gradient-to-r from-blue-600 to-sky-600 text-white font-black shadow-md shadow-blue-600/40 border border-blue-400';
        }
        recalculatePrs();
    }

    function recalculatePrs() {
        let total = 0;
        let filledCount = 0;
        document.querySelectorAll('.rubric-prs-item').forEach(el => {
            const v = parseFloat(el.value) || 0;
            if (v > 0) {
                total += v;
                filledCount++;
            }
        });
        document.getElementById('input-final-score').value = total;
        document.getElementById('bottom-bar-subtitle').innerText = 'TOTAL SKOR PRS (' + filledCount + '/11 ITEM)';
        document.getElementById('bottom-bar-score').innerText = total;
        document.getElementById('bottom-bar-max').innerText = '/ 1000 POIN';
    }

    // PRS TIMER & STOPWATCH
    let timerIntervalPrs = null;
    let stopwatchSecondsPrs = (parseInt('{{ $recordedMinutes }}') * 60) + parseInt('{{ $recordedSeconds }}') || 0;

    function updateStopwatchUIPrs() {
        const m = Math.floor(stopwatchSecondsPrs / 60);
        const s = stopwatchSecondsPrs % 60;
        const formatted = (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
        const displayEl = document.getElementById('stopwatch-display-prs');
        if (displayEl) displayEl.innerText = formatted;

        const mBox = document.getElementById('input-minutes-prs');
        const sBox = document.getElementById('input-seconds-prs');
        if (mBox && document.activeElement !== mBox) mBox.value = (m < 10 ? '0' : '') + m;
        if (sBox && document.activeElement !== sBox) sBox.value = (s < 10 ? '0' : '') + s;

        const hidM = document.getElementById('input-minutes');
        const hidS = document.getElementById('input-seconds');
        if (hidM) hidM.value = m;
        if (hidS) hidS.value = s;
    }

    function toggleStopwatchPrs() {
        const btnLabel = document.getElementById('label-timer-btn-prs');
        const icon = document.getElementById('icon-timer-btn-prs');
        if (timerIntervalPrs) {
            clearInterval(timerIntervalPrs);
            timerIntervalPrs = null;
            if (btnLabel) btnLabel.innerText = 'Lanjut';
            if (icon) icon.className = 'fa-solid fa-play text-[10px]';
        } else {
            timerIntervalPrs = setInterval(() => {
                stopwatchSecondsPrs++;
                updateStopwatchUIPrs();
            }, 1000);
            if (btnLabel) btnLabel.innerText = 'Pause';
            if (icon) icon.className = 'fa-solid fa-pause text-[10px]';
        }
    }

    function resetStopwatchPrs() {
        if (timerIntervalPrs) {
            clearInterval(timerIntervalPrs);
            timerIntervalPrs = null;
        }
        stopwatchSecondsPrs = 0;
        updateStopwatchUIPrs();
        const btnLabel = document.getElementById('label-timer-btn-prs');
        const icon = document.getElementById('icon-timer-btn-prs');
        if (btnLabel) btnLabel.innerText = 'Mulai';
        if (icon) icon.className = 'fa-solid fa-play text-[10px]';
    }

    function handlePrsManualTimeChange() {
        const m = parseInt(document.getElementById('input-minutes-prs')?.value) || 0;
        const s = parseInt(document.getElementById('input-seconds-prs')?.value) || 0;
        stopwatchSecondsPrs = (m * 60) + s;
        const displayEl = document.getElementById('stopwatch-display-prs');
        if (displayEl) {
            displayEl.innerText = (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
        }
        const hidM = document.getElementById('input-minutes');
        const hidS = document.getElementById('input-seconds');
        if (hidM) hidM.value = m;
        if (hidS) hidS.value = s;
    }

    // 3. MEWARNAI
    function recalculateMewarnai() {
        let total = 0;
        document.querySelectorAll('.rubric-mewarnai-item').forEach(el => {
            total += parseFloat(el.value) || 0;
        });
        document.getElementById('input-final-score').value = total.toFixed(1);
        document.getElementById('bottom-bar-subtitle').innerText = 'TOTAL SKOR MEWARNAI';
        document.getElementById('bottom-bar-score').innerText = total.toFixed(1);
        document.getElementById('bottom-bar-max').innerText = '/ 100';
    }

    // 4. PP
    function setPpScore(key, val, secNum, btn) {
        const inputEl = document.getElementById('rubric_' + key);
        if (inputEl) inputEl.value = val;
        const displayEl = document.getElementById('display_' + key);
        if (displayEl) displayEl.innerText = val;
        const manualEl = document.getElementById('manual_pp_' + key);
        if (manualEl && String(manualEl.value) !== String(val)) manualEl.value = val;

        const parent = btn ? btn.parentElement : null;
        if (parent) {
            const activeClass = (CAT_LEVEL === 'Mula')
                ? 'bg-emerald-600 text-white shadow-md shadow-emerald-500/30 border border-emerald-400'
                : ((CAT_LEVEL === 'Wira')
                    ? 'bg-amber-500 text-slate-950 shadow-md shadow-amber-500/30 border border-amber-400 font-black'
                    : 'bg-blue-600 text-white shadow-md shadow-blue-500/30 border border-blue-400');

            parent.querySelectorAll('.btn-pp-' + key).forEach(b => {
                b.className = 'btn-pp-' + key + ' py-2.5 rounded-xl font-mono text-xs font-bold transition flex items-center justify-center gap-1 active:scale-95 bg-slate-800 text-slate-400 border border-slate-700/80';
            });
            btn.className = 'btn-pp-' + key + ' py-2.5 rounded-xl font-mono text-xs font-bold transition flex items-center justify-center gap-1 active:scale-95 ' + activeClass;
        }

        recalculateSectionPp(secNum);
        recalculatePp();
    }

    function onManualPpInput(key, rawVal, maxVal, secNum) {
        let num = parseInt(rawVal, 10);
        if (isNaN(num) || num < 0) num = 0;
        if (num > maxVal) num = maxVal;

        const inputEl = document.getElementById('rubric_' + key);
        if (inputEl) inputEl.value = num;
        const displayEl = document.getElementById('display_' + key);
        if (displayEl) displayEl.innerText = num;

        const activeClass = (CAT_LEVEL === 'Mula')
            ? 'bg-emerald-600 text-white shadow-md shadow-emerald-500/30 border border-emerald-400'
            : ((CAT_LEVEL === 'Wira')
                ? 'bg-amber-500 text-slate-950 shadow-md shadow-amber-500/30 border border-amber-400 font-black'
                : 'bg-blue-600 text-white shadow-md shadow-blue-500/30 border border-blue-400');

        document.querySelectorAll('.btn-pp-' + key).forEach(b => {
            const isMatch = parseInt(b.dataset.val, 10) === num;
            b.className = 'btn-pp-' + key + ' py-2.5 rounded-xl font-mono text-xs font-bold transition flex items-center justify-center gap-1 active:scale-95 ' + (isMatch ? activeClass : 'bg-slate-800 text-slate-400 border border-slate-700/80');
        });

        recalculateSectionPp(secNum);
        recalculatePp();
    }

    function recalculateSectionPp(secNum) {
        let secTotal = 0;
        document.querySelectorAll(`.rubric-pp-item[data-section="${secNum}"]`).forEach(el => {
            secTotal += parseFloat(el.value) || 0;
        });
        const subDisplay = document.getElementById(`subtotal-display-${secNum}`);
        if (subDisplay) subDisplay.innerText = secTotal;
        const subInput = document.getElementById(`subtotal-input-${secNum}`);
        if (subInput) subInput.value = secTotal;
    }

    function recalculatePp() {
        let total = 0;
        document.querySelectorAll('.rubric-pp-item').forEach(el => {
            total += parseFloat(el.value) || 0;
        });
        const maxScore = (CAT_LEVEL === 'Mula') ? 615 : ((CAT_LEVEL === 'Wira') ? 830 : 910);
        document.getElementById('input-final-score').value = total;
        document.getElementById('bottom-bar-subtitle').innerText = 'TOTAL SKOR PP (' + CAT_LEVEL.toUpperCase() + ')';
        document.getElementById('bottom-bar-score').innerText = total;
        document.getElementById('bottom-bar-max').innerText = '/ ' + maxScore;
    }

    // 5. OLIMPIADE
    function adjustMobileOlim(field, delta) {
        const input = document.getElementById('mobile-olim-' + field);
        if (!input) return;
        let cur = parseInt(input.value) || 0;
        const minAllowed = field === 'kosong' ? 0 : -999;
        input.value = Math.max(minAllowed, Math.min(999, cur + delta));
        recalculateMobileOlim();
    }

    function recalculateMobileOlim() {
        const bInput = document.getElementById('mobile-olim-benar');
        const sInput = document.getElementById('mobile-olim-salah');
        const kInput = document.getElementById('mobile-olim-kosong');
        const manualInput = document.getElementById('mobile-olim-manual-score');
        const b = parseInt(bInput ? bInput.value : 0) || 0;
        const s = parseInt(sInput ? sInput.value : 0) || 0;
        const k = parseInt(kInput ? kInput.value : 0) || 0;

        // Aturan Resmi Juknis Olimpiade: Benar (+1), Salah (-1), Kosong (0)
        let totalScore = b - s;
        if (manualInput && manualInput.value.trim() !== '' && manualInput.value.trim() !== '-') {
            const parsedManual = parseFloat(manualInput.value);
            if (!Number.isNaN(parsedManual)) {
                totalScore = parsedManual;
            }
        }

        document.getElementById('input-final-score').value = totalScore;
        const sub = document.getElementById('bottom-bar-subtitle');
        if (sub) sub.innerText = `BENAR: ${b} • SALAH: ${s} • KOSONG: ${k}`;
        const scEl = document.getElementById('bottom-bar-score');
        if (scEl) {
            scEl.innerText = totalScore;
            scEl.classList.toggle('text-rose-400', totalScore < 0);
        }
        const maxEl = document.getElementById('bottom-bar-max');
        if (maxEl) maxEl.innerText = 'POIN';
    }

    function syncManualTime() {
        const mBox = document.getElementById('input-minutes-box');
        const sBox = document.getElementById('input-seconds-box');
        const m = mBox ? parseInt(mBox.value) || 0 : 0;
        const s = sBox ? parseInt(sBox.value) || 0 : 0;
        stopwatchSeconds = (m * 60) + s;
        updateStopwatchUI();
    }

    // 5. FALLBACK
    function adjustGeneralScore(amount) {
        const input = document.getElementById('input-general-score');
        let val = parseFloat(input.value) || 0;
        val = Math.max(0, Math.min(100, val + amount));
        input.value = val.toFixed(1);
        updateGeneralScore(val);
    }

    function updateGeneralScore(val) {
        document.getElementById('input-final-score').value = val;
        document.getElementById('bottom-bar-score').innerText = parseFloat(val || 0).toFixed(1);
    }

    function syncScoringFormBeforeSubmit() {
        if (IS_LKTR) {
            handleManualTimeChange();
            recalculateLktr();
        } else if (IS_PRS) {
            handlePrsManualTimeChange();
            recalculatePrs();
        } else if (IS_MEWARNAI) {
            syncManualTime();
            recalculateMewarnai();
        } else if (IS_PP) {
            syncManualTime();
            document.querySelectorAll('[id^="subtotal-input-"]').forEach(input => {
                recalculateSectionPp(input.id.replace('subtotal-input-', ''));
            });
            recalculatePp();
        } else if (IS_OLIM) {
            syncManualTime();
            recalculateMobileOlim();
        } else if (IS_FAVORITE) {
            recalculateFavorite();
        } else {
            const generalScore = document.getElementById('input-general-score');
            if (generalScore) updateGeneralScore(generalScore.value);

            const minutes = document.getElementById('input-minutes-box');
            const seconds = document.getElementById('input-seconds-box');
            if (minutes) document.getElementById('input-minutes').value = minutes.value;
            if (seconds) document.getElementById('input-seconds').value = seconds.value;
        }
    }

    async function submitScoringForm(event) {
        event.preventDefault();

        const form = event.currentTarget;
        const submitButton = form.querySelector('button[type="submit"]');
        const submitLabel = submitButton ? submitButton.querySelector('span') : null;
        const feedback = document.getElementById('score-save-feedback');

        try {
            syncScoringFormBeforeSubmit();

            if (typeof fetch !== 'function') {
                form.submit();
                return;
            }

            if (submitButton) submitButton.disabled = true;
            if (submitLabel) submitLabel.innerText = 'MENYIMPAN...';
            if (feedback) {
                feedback.hidden = true;
                feedback.innerText = '';
            }

            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(form),
            });

            if (response.redirected) {
                window.location.assign(response.url);
                return;
            }

            let result;
            try {
                result = await response.json();
            } catch {
                throw new Error(`Server mengirim respons yang tidak dapat dibaca (HTTP ${response.status}).`);
            }

            if (!response.ok || !result.success) {
                const validationMessages = Object.values(result.errors || {}).flat();
                throw new Error(validationMessages.join(' ') || result.message || `Gagal menyimpan nilai (HTTP ${response.status}).`);
            }

            if (result.next_url) {
                window.location.assign(result.next_url);
                return;
            }

            window.location.reload();
        } catch (error) {
            if (feedback) {
                feedback.innerText = error instanceof Error ? error.message : 'Terjadi kesalahan saat menyimpan nilai.';
                feedback.hidden = false;
            }

            if (submitButton) submitButton.disabled = false;
            if (submitLabel) submitLabel.innerText = 'SIMPAN & LANJUT';
        }
    }

    // ================= STOPWATCH TIMER =================
    let timerInterval = null;
    let stopwatchSeconds = (parseInt('{{ $recordedMinutes }}') * 60) + parseInt('{{ $recordedSeconds }}') || 0;

    function formatTime(s) {
        const m = Math.floor(s / 60);
        const remS = s % 60;
        return (m < 10 ? '0' : '') + m + ':' + (remS < 10 ? '0' : '') + remS;
    }

    function updateStopwatchUI() {
        const el = document.getElementById('stopwatch-display');
        if (el) el.innerText = formatTime(stopwatchSeconds);
        const m = Math.floor(stopwatchSeconds / 60);
        const s = stopwatchSeconds % 60;
        document.getElementById('input-minutes').value = m;
        document.getElementById('input-seconds').value = s;
        const mBox = document.getElementById('input-minutes-box');
        if (mBox && document.activeElement !== mBox) mBox.value = String(m);
        const sBox = document.getElementById('input-seconds-box');
        if (sBox && document.activeElement !== sBox) sBox.value = String(s);
        if (IS_LKTR) recalculateLktr();
    }

    function toggleStopwatch() {
        const btnLabel = document.getElementById('label-timer-btn');
        const icon = document.getElementById('icon-timer-btn');
        if (timerInterval) {
            clearInterval(timerInterval);
            timerInterval = null;
            if (btnLabel) btnLabel.innerText = 'Resume';
            if (icon) icon.className = 'fa-solid fa-play';
        } else {
            timerInterval = setInterval(() => {
                stopwatchSeconds++;
                updateStopwatchUI();
            }, 1000);
            if (btnLabel) btnLabel.innerText = 'Pause';
            if (icon) icon.className = 'fa-solid fa-pause';
        }
    }

    function resetStopwatch() {
        if (timerInterval) {
            clearInterval(timerInterval);
            timerInterval = null;
        }
        stopwatchSeconds = 0;
        updateStopwatchUI();
        const btnLabel = document.getElementById('label-timer-btn');
        const icon = document.getElementById('icon-timer-btn');
        if (btnLabel) btnLabel.innerText = 'Start';
        if (icon) icon.className = 'fa-solid fa-play';
    }

    // Inisialisasi perhitungan saat halaman dimuat
    document.addEventListener('DOMContentLoaded', () => {
        const scoringForm = document.getElementById('scoring-form');
        if (scoringForm) {
            scoringForm.addEventListener('submit', submitScoringForm);
        }

        if (IS_LKTR) recalculateLktr();
        else if (IS_PRS) {
            recalculatePrs();
            updateStopwatchUIPrs();
        }
        else if (IS_MEWARNAI) recalculateMewarnai();
        else if (IS_PP) {
            document.querySelectorAll('[id^="subtotal-input-"]').forEach(subInp => {
                const secNum = subInp.id.replace('subtotal-input-', '');
                recalculateSectionPp(secNum);
            });
            recalculatePp();
        }
        else if (IS_LKCT) {
            recalculateLkct();
        }
        else if (IS_FAVORITE) {
            recalculateFavorite();
        }
        else {
            const gen = document.getElementById('input-general-score');
            if (gen) updateGeneralScore(gen.value);
        }
    });

    // 5B. LKCT (KETANGKASAN CUCI TANGAN - 5 KRITERIA RESMI JUKNIS)
    function adjustLkctField(key, delta, maxVal) {
        const el = document.getElementById('input-lkct-' + key);
        if (!el) return;
        const curr = parseFloat(el.value || '0') || 0;
        const next = Math.max(0, Math.min(maxVal, curr + delta));
        el.value = next;
        recalculateLkct();
    }

    function recalculateLkct() {
        let total = 0;
        document.querySelectorAll('.rubric-lkct-item').forEach(el => {
            const maxVal = parseFloat(el.getAttribute('max') || '100');
            let val = parseFloat(el.value || '0') || 0;
            if (val < 0) val = 0;
            if (val > maxVal) {
                val = maxVal;
                el.value = val;
            }
            total += val;
        });
        total = Math.round(total * 100) / 100;
        const liveScore = document.getElementById('live-total-score');
        const hiddenScore = document.getElementById('input-final-score');
        const barSub = document.getElementById('bottom-bar-subtitle');
        if (liveScore) liveScore.innerText = total;
        if (hiddenScore) hiddenScore.value = total;
        if (barSub) barSub.innerText = 'TOTAL SKOR LKCT (MAKS 100)';
    }

    // 5. PMR FAVORITE (ENGAGEMENT MEDIA SOSIAL: LIKES x1 + STIKER x2)
    function adjustFavoriteField(field, delta) {
        const el = document.getElementById(field === 'likes' ? 'input-fav-likes' : 'input-fav-stickers');
        if (!el) return;
        const curr = parseInt(el.value || '0', 10) || 0;
        const next = Math.max(0, curr + delta);
        el.value = next;
        recalculateFavorite();
    }

    function recalculateFavorite() {
        const likesEl = document.getElementById('input-fav-likes');
        const stickersEl = document.getElementById('input-fav-stickers');
        const likes = Math.max(0, parseInt(likesEl?.value || '0', 10) || 0);
        const stickers = Math.max(0, parseInt(stickersEl?.value || '0', 10) || 0);
        const likesPts = likes * 1;
        const stickersPts = stickers * 2;
        const total = likesPts + stickersPts;

        const likesBadge = document.getElementById('fav-likes-points-badge');
        const stickersBadge = document.getElementById('fav-stickers-points-badge');
        const sumLikes = document.getElementById('fav-summary-likes');
        const sumStickers = document.getElementById('fav-summary-stickers');
        const sumTotal = document.getElementById('fav-summary-total');

        if (likesBadge) likesBadge.innerText = likesPts + ' Poin';
        if (stickersBadge) stickersBadge.innerText = stickersPts + ' Poin';
        if (sumLikes) sumLikes.innerText = likesPts;
        if (sumStickers) sumStickers.innerText = stickersPts;
        if (sumTotal) sumTotal.innerText = total;

        const finalInput = document.getElementById('input-final-score');
        const barScore = document.getElementById('bottom-bar-score');
        const barMax = document.getElementById('bottom-bar-max');
        const barSub = document.getElementById('bottom-bar-subtitle');

        if (finalInput) finalInput.value = total;
        if (barScore) barScore.innerText = total;
        if (barMax) barMax.innerText = 'POIN';
        if (barSub) barSub.innerText = 'TOTAL POIN PMR FAVORIT';
    }

    function goToTeamPage(targetPage) {
        const container = document.getElementById('carousel-teams-box');
        if (!container) return;

        const totalPages = parseInt(container.dataset.totalPages || '1', 10);
        const page = Math.max(1, Math.min(totalPages, targetPage));
        container.dataset.currentPage = String(page);

        container.querySelectorAll('.team-page-grid').forEach(grid => {
            const gridPage = parseInt(grid.dataset.teamPage || '1', 10);
            grid.classList.toggle('hidden', gridPage !== page);
        });

        container.querySelectorAll('[data-team-page-btn]').forEach(btn => {
            const btnPage = parseInt(btn.dataset.teamPageBtn || '1', 10);
            const activeClasses = (btn.dataset.activeClass || '').split(' ').filter(Boolean);
            const inactiveClasses = (btn.dataset.inactiveClass || '').split(' ').filter(Boolean);
            btn.classList.remove(...activeClasses, ...inactiveClasses);
            if (btnPage === page) {
                btn.classList.add(...activeClasses);
            } else {
                btn.classList.add(...inactiveClasses);
            }
        });

        const prevBtn = document.getElementById('team-page-prev');
        const nextBtn = document.getElementById('team-page-next');
        if (prevBtn) prevBtn.disabled = page <= 1;
        if (nextBtn) nextBtn.disabled = page >= totalPages;

        const indicator = document.getElementById('team-page-indicator');
        if (indicator) {
            indicator.textContent = 'Hal ' + page + ' / ' + totalPages;
        }
    }

    function changeTeamPage(delta) {
        const container = document.getElementById('carousel-teams-box');
        if (!container) return;
        const currentPage = parseInt(container.dataset.currentPage || '1', 10);
        goToTeamPage(currentPage + delta);
    }

    document.addEventListener('DOMContentLoaded', function() {
        if (IS_OLIM) {
            recalculateMobileOlim();
        }
        const teamBox = document.getElementById('carousel-teams-box');
        if (teamBox && parseInt(teamBox.dataset.totalPages || '1', 10) > 1) {
            goToTeamPage(parseInt(teamBox.dataset.currentPage || '1', 10));
        }
    });
</script>
@endpush
