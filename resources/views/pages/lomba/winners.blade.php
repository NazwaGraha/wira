@extends('layouts.app')

@section('title', 'Pengumuman Resmi Juara — ' . ($event?->title ?? 'Sua Bhakti Berkarya IV'))

@section('content')
<div class="min-h-screen bg-white pb-28 sm:pb-24">

    <!-- ================= 1. DARK COMMAND CENTER HERO (MATCHING MOCKUP OPSI C) ================= -->
    <section class="relative overflow-hidden bg-[#0B1120] text-white pt-24 sm:pt-28 pb-10 lg:pb-14">
        <!-- Ambient Left Crimson Glow & Right Gold Spotlight Glow -->
        <div class="pointer-events-none absolute -top-10 -left-24 w-[420px] h-[420px] rounded-full bg-red-700/35 blur-3xl"></div>
        <div class="pointer-events-none absolute top-1/2 left-1/4 -translate-y-1/2 w-[300px] h-[240px] rounded-full bg-red-600/20 blur-3xl"></div>
        <div class="pointer-events-none absolute top-4 right-8 lg:right-24 w-[380px] h-[380px] rounded-full bg-amber-400/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-16 right-1/4 w-[360px] h-[220px] rounded-full bg-amber-500/15 blur-3xl"></div>

        <!-- Subtle Top Command Bar (Desktop & Tablet) -->
        <div class="relative border-b border-white/10 pb-4 mb-6 lg:mb-10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 text-center sm:text-left">
                    <span class="w-2 h-2 rounded-full bg-red-500 animate-ping shrink-0"></span>
                    <span class="text-[11px] sm:text-xs font-extrabold uppercase tracking-widest text-slate-300">
                        PMR Wira SMAN 1 Ciawi &bull; {{ $completedCategoriesCount }}/{{ $totalCategoriesCount }} Cabang Selesai
                    </span>
                </div>

                <!-- White Segmented Pill Switcher (Mula | Madya | Wira) -->
                <div class="inline-flex items-center bg-white p-1 rounded-xl shadow-lg shadow-black/25">
                    @foreach(['Mula' => 'Mula', 'Madya' => 'Madya', 'Wira' => 'Wira'] as $lvlKey => $lvlLabel)
                        <a href="{{ route('lomba.winners', ['level' => $lvlKey]) }}"
                            class="px-4 sm:px-5 py-1.5 rounded-lg text-xs font-extrabold transition {{ $level === $lvlKey ? 'bg-red-600 text-white shadow-sm' : 'text-slate-700 hover:text-slate-950 hover:bg-slate-100' }}">
                            {{ $lvlLabel }}
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <!-- ================= DESKTOP 2-COLUMN SPLIT HERO (LG+) ================= -->
            <div class="hidden lg:grid lg:grid-cols-12 gap-8 items-center">
                <!-- Left Column: Bold Headline + Action Buttons -->
                <div class="lg:col-span-6 space-y-5">
                    <div class="space-y-2">
                        <h1 class="text-4xl xl:text-[42px] font-black uppercase tracking-tight leading-[1.12] text-white">
                            PENGUMUMAN RESMI JUARA<br>
                            <span class="text-white">{{ strtoupper($event?->title ?? 'SUA BHAKTI BERKARYA IV') }}</span>
                        </h1>
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-slate-300/90 pt-1">
                            REKAP JUARA &mdash; PMR WIRA SMAN 1 CIAWI &bull; TINGKAT PMR {{ strtoupper($level) }}
                        </p>
                    </div>

                    <!-- Twin Crisp White Action Buttons (Exact Mockup Opsi C) -->
                    <div class="flex flex-wrap items-center gap-3.5 pt-2">
                        <button type="button" id="btn-projector-mode"
                            class="px-5 py-3 rounded-xl bg-white hover:bg-red-50 text-red-700 font-extrabold text-sm shadow-[0_0_24px_rgba(220,38,38,0.45)] border-2 border-red-400/70 transition flex items-center gap-2.5 cursor-pointer">
                            <i id="icon-projector-mode" class="fa-solid fa-display text-red-600"></i>
                            <span id="label-projector-mode">Mode Proyektor</span>
                        </button>

                        <button type="button" id="btn-focus-search-desktop"
                            class="px-5 py-3 rounded-xl bg-white hover:bg-slate-100 text-slate-900 font-extrabold text-sm shadow-lg transition flex items-center gap-2.5 cursor-pointer">
                            <i class="fa-solid fa-magnifying-glass text-slate-600"></i>
                            <span>Cari Sekolahku</span>
                        </button>

                        <a href="{{ route('lomba.scoreboard', ['level' => $level]) }}"
                            class="px-4 py-3 rounded-xl bg-white/10 hover:bg-white/20 text-slate-200 border border-white/15 font-bold text-xs transition flex items-center gap-2">
                            <i class="fa-solid fa-table-list text-amber-400"></i>
                            <span>Papan Nilai Detail</span>
                        </a>
                    </div>

                    <!-- Desktop Inline Search Input (Expands/Focuses smoothly) -->
                    <div class="max-w-md pt-1">
                        <div class="relative">
                            <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                            <input type="text" id="winners-school-search-desktop" placeholder="Ketik nama sekolah atau regu untuk mencari..." autocomplete="off"
                                class="w-full pl-10 pr-10 py-2.5 rounded-xl bg-white/95 text-slate-900 placeholder-slate-400 text-xs font-bold border-2 border-transparent focus:border-amber-400 focus:bg-white focus:outline-none shadow-lg transition">
                            <button type="button" id="winners-search-clear-desktop" aria-label="Hapus pencarian"
                                class="hidden absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 text-xs font-black cursor-pointer">
                                ✕
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Right Column: 3-Stepped Metallic Championship Podium (Gold Center, Silver Left, Bronze Right) -->
                <div class="lg:col-span-6">
                    <div class="grid grid-cols-3 gap-2.5 items-end max-w-xl ml-auto pt-4">

                        <!-- STEP 2: JUARA UMUM 2 (SILVER - LEFT) -->
                        <div class="flex flex-col items-center">
                            <div class="mb-2.5 relative">
                                <div class="w-12 h-12 rounded-full bg-gradient-to-b from-slate-100 via-slate-300 to-slate-500 border-2 border-white/80 shadow-[0_0_24px_rgba(203,213,225,0.45)] flex items-center justify-center">
                                    <i class="fa-solid fa-medal text-slate-700 text-xl"></i>
                                </div>
                            </div>
                            <div class="w-full min-h-[146px] rounded-t-xl border-t-4 border-slate-200 bg-gradient-to-b from-slate-400/50 via-slate-600/40 to-slate-900/90 px-3 py-4 text-center flex flex-col justify-between shadow-xl">
                                <div>
                                    <div class="text-[10px] font-black uppercase tracking-wider text-slate-200">JUARA UMUM 2</div>
                                    <div class="text-xs font-black text-white uppercase leading-snug mt-1.5 line-clamp-2">
                                        {{ $podium[2]['school_name'] ?? 'Menunggu Hasil' }}
                                    </div>
                                </div>
                                <div class="mt-2 pt-2 border-t border-white/10">
                                    <span class="text-sm font-black font-mono text-slate-100">
                                        {{ isset($podium[2]) ? $podium[2]['total_points'] . ' Poin' : '—' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- STEP 1: JUARA UMUM 1 (GOLD - CENTER, TALLEST) -->
                        <div class="flex flex-col items-center">
                            <div class="mb-2.5 relative">
                                <div class="pointer-events-none absolute -inset-4 rounded-full bg-amber-400/35 blur-xl"></div>
                                <div class="relative w-16 h-16 rounded-full bg-gradient-to-b from-yellow-200 via-amber-400 to-amber-600 border-2 border-yellow-100 shadow-[0_0_32px_rgba(251,191,36,0.7)] flex items-center justify-center">
                                    <i class="fa-solid fa-trophy text-amber-950 text-2xl"></i>
                                </div>
                            </div>
                            <div class="w-full min-h-[186px] rounded-t-xl border-t-4 border-amber-300 bg-gradient-to-b from-amber-400/55 via-amber-600/35 to-slate-950/95 px-3 py-5 text-center flex flex-col justify-between shadow-2xl shadow-amber-500/20">
                                <div>
                                    <div class="text-[11px] font-black uppercase tracking-wider text-amber-200">JUARA UMUM 1</div>
                                    <div class="text-sm font-black text-white uppercase leading-snug mt-2 line-clamp-2">
                                        {{ $podium[1]['school_name'] ?? 'Menunggu Hasil' }}
                                    </div>
                                </div>
                                <div class="mt-3 pt-2 border-t border-amber-300/20">
                                    <span class="text-base font-black font-mono text-amber-300">
                                        {{ isset($podium[1]) ? $podium[1]['total_points'] . ' Poin' : '—' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- STEP 3: JUARA UMUM 3 (BRONZE - RIGHT) -->
                        <div class="flex flex-col items-center">
                            <div class="mb-2.5 relative">
                                <div class="w-12 h-12 rounded-full bg-gradient-to-b from-orange-200 via-amber-600 to-orange-800 border-2 border-orange-200/80 shadow-[0_0_22px_rgba(234,88,12,0.45)] flex items-center justify-center">
                                    <i class="fa-solid fa-award text-orange-950 text-xl"></i>
                                </div>
                            </div>
                            <div class="w-full min-h-[126px] rounded-t-xl border-t-4 border-orange-300/90 bg-gradient-to-b from-orange-500/45 via-orange-800/35 to-slate-900/90 px-3 py-3.5 text-center flex flex-col justify-between shadow-xl">
                                <div>
                                    <div class="text-[10px] font-black uppercase tracking-wider text-orange-200">JUARA UMUM 3</div>
                                    <div class="text-xs font-black text-white uppercase leading-snug mt-1.5 line-clamp-2">
                                        {{ $podium[3]['school_name'] ?? 'Menunggu Hasil' }}
                                    </div>
                                </div>
                                <div class="mt-2 pt-2 border-t border-white/10">
                                    <span class="text-sm font-black font-mono text-orange-100">
                                        {{ isset($podium[3]) ? $podium[3]['total_points'] . ' Poin' : '—' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            <!-- ================= MOBILE COMPACT COMMAND HERO (< LG, MATCHING MOCKUP PHONE) ================= -->
            <div class="lg:hidden text-center space-y-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-black uppercase tracking-wide text-white">
                        PENGUMUMAN JUARA
                    </h1>
                    <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-slate-300 mt-1">
                        {{ strtoupper($event?->title ?? 'SUA BHAKTI BERKARYA IV') }} &bull; PMR {{ strtoupper($level) }}
                    </p>
                </div>

                <!-- 3 Compact Stacked Glowing Podium Strips (Exact Mockup Phone) -->
                <div class="space-y-2.5 max-w-md mx-auto text-left">
                    @php
                        $mobilePodiumRows = [
                            ['rank' => 1, 'data' => $podium[1] ?? null, 'box' => 'border-amber-400/60 bg-amber-500/15', 'badge' => 'bg-gradient-to-b from-yellow-300 to-amber-500 text-amber-950'],
                            ['rank' => 2, 'data' => $podium[2] ?? null, 'box' => 'border-slate-300/45 bg-slate-400/15', 'badge' => 'bg-gradient-to-b from-slate-200 to-slate-400 text-slate-900'],
                            ['rank' => 3, 'data' => $podium[3] ?? null, 'box' => 'border-orange-400/50 bg-orange-500/15', 'badge' => 'bg-gradient-to-b from-orange-300 to-orange-600 text-white'],
                        ];
                    @endphp
                    @foreach($mobilePodiumRows as $mRow)
                        <div class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl border {{ $mRow['box'] }} backdrop-blur-sm">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-7 h-7 rounded-full {{ $mRow['badge'] }} font-black text-xs flex items-center justify-center shrink-0 shadow">
                                    {{ $mRow['rank'] }}
                                </span>
                                <span class="text-xs sm:text-sm font-extrabold text-white truncate">
                                    {{ $mRow['data']['school_name'] ?? 'Menunggu hasil Juara Umum ' . $mRow['rank'] }}
                                </span>
                            </div>
                            <span class="text-xs font-mono font-black text-slate-200 shrink-0">
                                {{ isset($mRow['data']) ? $mRow['data']['total_points'] . ' Poin' : '—' }}
                            </span>
                        </div>
                    @endforeach
                </div>

                <!-- Prominent White Glowing Mobile Search CTA ("Cek Perolehan Sekolahku") -->
                <div class="max-w-md mx-auto pt-1">
                    <div class="relative">
                        <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-red-600 text-xs"></i>
                        <input type="text" id="winners-school-search-mobile" placeholder="Cek Perolehan Sekolahku..." autocomplete="off"
                            class="w-full pl-10 pr-10 py-3 rounded-xl bg-white text-slate-900 placeholder-red-700/80 text-xs sm:text-sm font-extrabold border-2 border-red-400/70 shadow-[0_0_22px_rgba(220,38,38,0.45)] focus:border-amber-400 focus:outline-none">
                        <button type="button" id="winners-search-clear-mobile" aria-label="Hapus pencarian"
                            class="hidden absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 text-xs font-black cursor-pointer">
                            ✕
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- ================= 2. CRISP WHITE LOWER SECTION: 3-COLUMN CATEGORY CARDS ================= -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 sm:pt-8 space-y-6">

        <!-- Compact Category Filter Pills -->
        <div class="flex items-center gap-2 overflow-x-auto pb-1">
            <button type="button" data-category-filter="all"
                class="category-filter-btn px-3.5 py-1.5 rounded-full text-xs font-extrabold whitespace-nowrap transition cursor-pointer shrink-0 bg-red-600 text-white shadow-sm">
                Semua Cabang ({{ count($categoryResults) }})
            </button>
            @foreach($categoryResults as $catRes)
                <button type="button" data-category-filter="{{ $catRes['id'] }}"
                    class="category-filter-btn px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition cursor-pointer shrink-0 bg-slate-100 text-slate-700 hover:bg-slate-200">
                    {{ $catRes['name'] }}@if($catRes['gender'] !== 'Umum') ({{ $catRes['gender'] }})@endif
                </button>
            @endforeach
        </div>

        <!-- Empty Search Notice -->
        <div id="winners-empty-search" class="hidden bg-slate-50 rounded-2xl p-8 border border-slate-200 text-center text-slate-500 text-sm">
            Tidak ditemukan hasil pemenang yang cocok dengan pencarian sekolah tersebut pada tingkat PMR {{ $level }}.
        </div>

        <!-- 3-Column Crisp White Winner Cards (Exact Mockup Opsi C) -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse($categoryResults as $catRes)
                @php
                    $searchableNames = strtolower(
                        $catRes['name'] . ' ' .
                        collect($catRes['winners'])->pluck('school_name')->merge(collect($catRes['winners'])->pluck('team_name'))->implode(' ')
                    );
                @endphp
                <div class="winner-category-card bg-white rounded-2xl border border-slate-200/90 shadow-sm hover:shadow-md transition overflow-hidden flex flex-col"
                    data-category-id="{{ $catRes['id'] }}"
                    data-search-text="{{ $searchableNames }}">

                    <!-- Card Title Header -->
                    <div class="px-5 pt-4 pb-3 flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h3 class="font-extrabold text-base text-slate-900 leading-snug">
                                {{ $catRes['name'] }}
                                @if($catRes['gender'] !== 'Umum')
                                    <span class="text-xs font-bold text-slate-500">({{ $catRes['gender'] }})</span>
                                @endif
                            </h3>
                        </div>
                        <a href="{{ route('lomba.scoreboard', ['level' => $level, 'category_id' => $catRes['id']]) }}"
                            class="text-[11px] font-bold text-red-600 hover:text-red-800 whitespace-nowrap shrink-0 mt-0.5">
                            Detail &rarr;
                        </a>
                    </div>

                    <!-- Mini Table Header (Rank | Sekolah | Nilai / Poin) -->
                    <div class="px-5 py-2 bg-slate-50 border-y border-slate-100 flex items-center justify-between text-[11px] font-bold text-slate-400">
                        <div class="flex items-center gap-3">
                            <span class="w-8">Rank</span>
                            <span>Sekolah / Regu</span>
                        </div>
                        <span>Nilai</span>
                    </div>

                    <!-- Compact Winner Rows -->
                    <div class="divide-y divide-slate-100 flex-1">
                        @forelse($catRes['winners'] as $win)
                            @php
                                $badgeStyle = match ($win['rank']) {
                                    1 => 'bg-gradient-to-b from-yellow-300 to-amber-500 text-amber-950 shadow-sm',
                                    2 => 'bg-gradient-to-b from-slate-200 to-slate-400 text-slate-900 shadow-sm',
                                    3 => 'bg-gradient-to-b from-orange-300 to-orange-600 text-white shadow-sm',
                                    4 => 'bg-blue-100 text-blue-800 border border-blue-200',
                                    5 => 'bg-cyan-100 text-cyan-800 border border-cyan-200',
                                    default => 'bg-slate-100 text-slate-600',
                                };
                            @endphp
                            <div class="winner-row px-5 py-3 flex items-center justify-between gap-2 transition hover:bg-slate-50/70"
                                data-search-text="{{ strtolower($win['school_name'] . ' ' . $win['team_name']) }}">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="shrink-0 inline-flex items-center justify-center {{ $win['rank'] <= 3 ? 'w-6 h-6 rounded-full text-[11px]' : 'px-1.5 py-0.5 rounded-full text-[9px]' }} font-black {{ $badgeStyle }}">
                                        {{ $win['rank'] <= 3 ? $win['rank'] : 'H' . ($win['rank'] - 3) }}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="text-xs sm:text-[13px] font-bold text-slate-800 truncate">{{ $win['team_name'] }}</div>
                                        @if($catRes['is_lct'] && !empty($win['round_name']))
                                            <div class="text-[10px] text-slate-400">{{ $win['round_name'] }} &bull; +{{ $win['points'] }} Poin</div>
                                        @else
                                            <div class="text-[10px] text-slate-400">No. {{ $win['order_number'] }} &bull; +{{ $win['points'] }} Poin</div>
                                        @endif
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="text-xs sm:text-[13px] font-mono font-extrabold text-slate-900">
                                        {{ number_format((float) $win['final_score'], 2) }}
                                    </span>
                                </div>
                            </div>
                        @empty
                            <div class="px-5 py-6 text-center text-xs text-slate-400 italic">
                                Belum ada hasil penilaian resmi.
                            </div>
                        @endforelse
                    </div>
                </div>
            @empty
                <div class="col-span-full bg-slate-50 rounded-2xl p-10 border border-slate-200 text-center text-slate-500 text-sm">
                    Belum ada cabang lomba aktif pada tingkat PMR {{ $level }}.
                </div>
            @endforelse
        </div>

        <!-- Tabel Klasemen Lengkap Juara Umum -->
        @if($overallStandings->isNotEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mt-8">
                <div class="px-5 py-4 bg-[#0B1120] text-white flex items-center justify-between gap-3">
                    <div>
                        <h3 class="font-extrabold text-sm sm:text-base flex items-center gap-2">
                            <i class="fa-solid fa-trophy text-amber-400"></i>
                            <span>Klasemen Lengkap Juara Umum &mdash; PMR {{ $level }}</span>
                        </h3>
                        <p class="text-[11px] text-slate-300 mt-0.5">Diurutkan berdasarkan Total Poin tertinggi, lalu jumlah Emas, Perak, dan Perunggu.</p>
                    </div>
                    <span class="px-3 py-1 rounded-lg bg-white/10 text-xs font-bold text-amber-300 shrink-0">
                        {{ $overallStandings->count() }} Kontingen
                    </span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-slate-600 text-[11px] font-extrabold uppercase border-b border-slate-200">
                            <tr>
                                <th class="px-5 py-3 w-16 text-center">Rank</th>
                                <th class="px-5 py-3">Nama Sekolah / Kontingen</th>
                                <th class="px-4 py-3 text-center">🥇</th>
                                <th class="px-4 py-3 text-center">🥈</th>
                                <th class="px-4 py-3 text-center">🥉</th>
                                <th class="px-5 py-3 text-right">Total Poin</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($overallStandings as $row)
                                <tr class="overall-standing-row hover:bg-slate-50 transition {{ $row['overall_rank'] === 1 ? 'bg-amber-50/60 font-bold' : '' }}"
                                    data-search-text="{{ strtolower($row['school_name']) }}">
                                    <td class="px-5 py-3 text-center font-black">
                                        @if($row['overall_rank'] <= 3)
                                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-full text-xs {{ $row['overall_rank'] === 1 ? 'bg-gradient-to-b from-yellow-300 to-amber-500 text-amber-950' : ($row['overall_rank'] === 2 ? 'bg-gradient-to-b from-slate-200 to-slate-400 text-slate-900' : 'bg-gradient-to-b from-orange-300 to-orange-600 text-white') }}">
                                                {{ $row['overall_rank'] }}
                                            </span>
                                        @else
                                            <span class="text-slate-500">{{ $row['overall_rank'] }}</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 font-extrabold text-slate-900">{{ $row['school_name'] }}</td>
                                    <td class="px-4 py-3 text-center font-mono font-bold text-amber-700">{{ $row['gold'] }}</td>
                                    <td class="px-4 py-3 text-center font-mono font-bold text-slate-600">{{ $row['silver'] }}</td>
                                    <td class="px-4 py-3 text-center font-mono font-bold text-orange-700">{{ $row['bronze'] }}</td>
                                    <td class="px-5 py-3 text-right font-mono font-black text-sm sm:text-base text-red-600">{{ $row['total_points'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </section>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var selectedCategory = 'all';
    var currentQuery = '';
    var searchDesktop = document.getElementById('winners-school-search-desktop');
    var searchMobile = document.getElementById('winners-school-search-mobile');
    var clearDesktop = document.getElementById('winners-search-clear-desktop');
    var clearMobile = document.getElementById('winners-search-clear-mobile');
    var focusSearchBtn = document.getElementById('btn-focus-search-desktop');
    var emptyNotice = document.getElementById('winners-empty-search');
    var filterBtns = document.querySelectorAll('.category-filter-btn');
    var categoryCards = document.querySelectorAll('.winner-category-card');
    var winnerRows = document.querySelectorAll('.winner-row');
    var standingRows = document.querySelectorAll('.overall-standing-row');

    function syncInputs(val) {
        currentQuery = (val || '').trim().toLowerCase();
        if (searchDesktop && searchDesktop.value !== val) {
            searchDesktop.value = val;
        }
        if (searchMobile && searchMobile.value !== val) {
            searchMobile.value = val;
        }
        if (clearDesktop) {
            clearDesktop.classList.toggle('hidden', currentQuery.length === 0);
        }
        if (clearMobile) {
            clearMobile.classList.toggle('hidden', currentQuery.length === 0);
        }
    }

    function applyFilters() {
        var visibleCards = 0;
        for (var i = 0; i < categoryCards.length; i++) {
            var card = categoryCards[i];
            var catId = card.getAttribute('data-category-id');
            var text = card.getAttribute('data-search-text') || '';
            var matchCat = (selectedCategory === 'all' || selectedCategory === catId);
            var matchSearch = (currentQuery === '' || text.indexOf(currentQuery) !== -1);

            if (matchCat && matchSearch) {
                card.classList.remove('hidden');
                visibleCards++;
            } else {
                card.classList.add('hidden');
            }
        }

        for (var r = 0; r < winnerRows.length; r++) {
            var row = winnerRows[r];
            var rowText = row.getAttribute('data-search-text') || '';
            if (currentQuery !== '' && rowText.indexOf(currentQuery) !== -1) {
                row.classList.add('bg-amber-100/80', 'ring-1', 'ring-inset', 'ring-amber-400');
            } else {
                row.classList.remove('bg-amber-100/80', 'ring-1', 'ring-inset', 'ring-amber-400');
            }
        }

        for (var s = 0; s < standingRows.length; s++) {
            var stRow = standingRows[s];
            var stText = stRow.getAttribute('data-search-text') || '';
            if (currentQuery === '' || stText.indexOf(currentQuery) !== -1) {
                stRow.classList.remove('hidden');
            } else {
                stRow.classList.add('hidden');
            }
        }

        if (emptyNotice) {
            emptyNotice.classList.toggle('hidden', !(categoryCards.length > 0 && visibleCards === 0));
        }
    }

    function handleSearchInput(e) {
        syncInputs(e.target.value);
        applyFilters();
    }

    if (searchDesktop) {
        searchDesktop.addEventListener('input', handleSearchInput);
    }
    if (searchMobile) {
        searchMobile.addEventListener('input', handleSearchInput);
    }
    if (clearDesktop) {
        clearDesktop.addEventListener('click', function () {
            syncInputs('');
            applyFilters();
            if (searchDesktop) {
                searchDesktop.focus();
            }
        });
    }
    if (clearMobile) {
        clearMobile.addEventListener('click', function () {
            syncInputs('');
            applyFilters();
            if (searchMobile) {
                searchMobile.focus();
            }
        });
    }
    if (focusSearchBtn && searchDesktop) {
        focusSearchBtn.addEventListener('click', function () {
            searchDesktop.focus();
            searchDesktop.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    }

    for (var b = 0; b < filterBtns.length; b++) {
        filterBtns[b].addEventListener('click', function () {
            selectedCategory = this.getAttribute('data-category-filter') || 'all';
            for (var k = 0; k < filterBtns.length; k++) {
                var btn = filterBtns[k];
                var btnVal = btn.getAttribute('data-category-filter');
                btn.classList.remove('bg-red-600', 'bg-slate-900', 'text-white', 'shadow-sm', 'bg-slate-100', 'text-slate-700', 'hover:bg-slate-200');
                if (btnVal === selectedCategory) {
                    btn.classList.add(selectedCategory === 'all' ? 'bg-red-600' : 'bg-slate-900', 'text-white', 'shadow-sm');
                } else {
                    btn.classList.add('bg-slate-100', 'text-slate-700', 'hover:bg-slate-200');
                }
            }
            applyFilters();
        });
    }

    var projectorBtn = document.getElementById('btn-projector-mode');
    var projectorIcon = document.getElementById('icon-projector-mode');
    var projectorLabel = document.getElementById('label-projector-mode');

    function updateProjectorUi() {
        var isFull = !!(document.fullscreenElement || document.webkitFullscreenElement);
        if (projectorIcon) {
            projectorIcon.className = isFull ? 'fa-solid fa-compress text-red-600' : 'fa-solid fa-display text-red-600';
        }
        if (projectorLabel) {
            projectorLabel.textContent = isFull ? 'Keluar Proyektor' : 'Mode Proyektor';
        }
    }

    if (projectorBtn) {
        projectorBtn.addEventListener('click', function () {
            var isFull = !!(document.fullscreenElement || document.webkitFullscreenElement);
            var root = document.documentElement;
            if (!isFull) {
                if (root.requestFullscreen) {
                    root.requestFullscreen().catch(function () {});
                } else if (root.webkitRequestFullscreen) {
                    root.webkitRequestFullscreen();
                }
            } else {
                if (document.exitFullscreen) {
                    document.exitFullscreen().catch(function () {});
                } else if (document.webkitExitFullscreen) {
                    document.webkitExitFullscreen();
                }
            }
        });
        document.addEventListener('fullscreenchange', updateProjectorUi);
        document.addEventListener('webkitfullscreenchange', updateProjectorUi);
    }
})();
</script>
@endpush
