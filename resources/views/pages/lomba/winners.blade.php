@extends('layouts.app')

@section('title', 'Pengumuman Pemenang & Rekap Juara — ' . ($event?->title ?? 'Sua Bhakti Berkarya IV'))

@section('content')
<div class="min-h-screen bg-slate-100 pb-28 sm:pb-24">

    <!-- ================= 1. DARK COMMAND CENTER HERO & PODIUM JUARA UMUM ================= -->
    <section class="relative overflow-hidden bg-slate-950 text-white pt-28 pb-16 sm:pt-32 sm:pb-20 border-b border-red-900/40">
        <!-- Ambient Crimson & Gold Glow -->
        <div class="pointer-events-none absolute -top-24 left-1/2 -translate-x-1/2 w-[560px] h-[280px] rounded-full bg-red-600/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 right-10 w-[340px] h-[220px] rounded-full bg-amber-500/15 blur-3xl"></div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Top Badge & Actions -->
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-8">
                <div class="space-y-3">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-red-600/20 border border-red-500/40 text-red-300 text-[11px] font-black uppercase tracking-widest">
                        <span class="w-2 h-2 rounded-full bg-red-500 animate-ping"></span>
                        <span>Pengumuman Resmi Juara &bull; {{ $event?->title ?? 'Sua Bhakti Berkarya IV' }}</span>
                    </div>
                    <h1 class="text-3xl sm:text-5xl font-black tracking-tight text-white leading-tight">
                        Pengumuman Pemenang <span class="text-amber-400">&amp; Rekap Juara</span>
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-300 max-w-2xl">
                        PMR Wira SMAN 1 Ciawi Kabupaten Bogor &bull;
                        <strong class="text-white">{{ $completedCategoriesCount }} dari {{ $totalCategoriesCount }}</strong> cabang lomba tingkat <strong class="text-amber-300">PMR {{ $level }}</strong> telah memiliki hasil resmi.
                    </p>
                </div>

                <!-- Action CTAs (Desktop & Mobile) -->
                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <button type="button" id="btn-projector-mode"
                        class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white border border-white/20 font-bold text-xs transition flex items-center gap-2 cursor-pointer">
                        <i id="icon-projector-mode" class="fa-solid fa-display"></i>
                        <span id="label-projector-mode">Mode Proyektor</span>
                    </button>
                    <a href="{{ route('lomba.scoreboard', ['level' => $level]) }}"
                        class="px-4 py-2.5 rounded-xl bg-white text-slate-950 hover:bg-slate-100 font-black text-xs shadow-lg transition flex items-center gap-2">
                        <i class="fa-solid fa-table-list text-red-600"></i>
                        <span>Papan Nilai Detail</span>
                    </a>
                </div>
            </div>

            <!-- Level Switcher Tabs (Mula / Madya / Wira) -->
            <div class="flex flex-wrap items-center justify-between gap-4 mb-8">
                <div class="inline-flex p-1.5 rounded-2xl bg-slate-900/90 border border-slate-800 gap-1.5 w-full sm:w-auto">
                    @foreach(['Mula' => 'PMR Mula (SD)', 'Madya' => 'PMR Madya (SMP)', 'Wira' => 'PMR Wira (SMA)'] as $lvlKey => $lvlLabel)
                        <a href="{{ route('lomba.winners', ['level' => $lvlKey]) }}"
                            class="flex-1 sm:flex-none text-center px-4 py-2.5 rounded-xl text-xs font-black transition {{ $level === $lvlKey ? 'bg-red-600 text-white shadow-lg shadow-red-600/30' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
                            {{ $lvlLabel }}
                        </a>
                    @endforeach
                </div>

                <!-- Instant School Search (Mobile-First CTA) -->
                <div class="relative w-full sm:w-80">
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                    <input type="text" id="winners-school-search" placeholder="Cari perolehan sekolahmu..." autocomplete="off"
                        class="w-full pl-9 pr-9 py-2.5 rounded-xl bg-white text-slate-900 placeholder-slate-400 text-xs font-bold border-2 border-transparent focus:border-amber-400 focus:outline-none shadow-lg">
                    <button type="button" id="winners-search-clear" aria-label="Hapus pencarian"
                        class="hidden absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 text-xs font-bold cursor-pointer">
                        ✕
                    </button>
                </div>
            </div>

            <!-- ================= PODIUM JUARA UMUM 1, 2, 3 ================= -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-5 items-end">
                @php
                    $podiumOrder = [
                        ['rank' => 2, 'data' => $podium[2] ?? null, 'orderClass' => 'order-2 lg:order-1', 'ring' => 'border-blue-400/50 bg-slate-900/90', 'badge' => 'bg-blue-600 text-white', 'title' => 'JUARA UMUM 2', 'scoreColor' => 'text-blue-300', 'icon' => 'fa-medal text-blue-400'],
                        ['rank' => 1, 'data' => $podium[1] ?? null, 'orderClass' => 'order-1 lg:order-2 lg:-mt-4', 'ring' => 'border-amber-400/80 bg-gradient-to-b from-slate-900 via-slate-900 to-amber-950/40 ring-2 ring-amber-400/30 shadow-2xl shadow-amber-500/15', 'badge' => 'bg-amber-400 text-slate-950', 'title' => 'JUARA UMUM 1', 'scoreColor' => 'text-amber-300', 'icon' => 'fa-crown text-amber-400'],
                        ['rank' => 3, 'data' => $podium[3] ?? null, 'orderClass' => 'order-3 lg:order-3', 'ring' => 'border-emerald-400/50 bg-slate-900/90', 'badge' => 'bg-emerald-600 text-white', 'title' => 'JUARA UMUM 3', 'scoreColor' => 'text-emerald-300', 'icon' => 'fa-award text-emerald-400'],
                    ];
                @endphp

                @foreach($podiumOrder as $slot)
                    <div class="{{ $slot['orderClass'] }} rounded-3xl p-5 sm:p-6 border {{ $slot['ring'] }} transition">
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider {{ $slot['badge'] }} {{ $slot['rank'] === 1 ? 'animate-pulse' : '' }}">
                                {{ $slot['title'] }}
                            </span>
                            <i class="fa-solid {{ $slot['icon'] }} text-2xl"></i>
                        </div>

                        @if($slot['data'])
                            <h2 class="text-lg sm:text-xl font-black text-white leading-snug">
                                {{ $slot['data']['school_name'] }}
                            </h2>
                            <div class="mt-3 flex items-baseline justify-between gap-2 border-t border-white/10 pt-3">
                                <div>
                                    <span class="text-[10px] uppercase tracking-wider text-slate-400 font-bold block">Total Poin</span>
                                    <span class="text-2xl sm:text-3xl font-mono font-black {{ $slot['scoreColor'] }}">
                                        {{ $slot['data']['total_points'] }} <span class="text-xs font-bold text-slate-400">pts</span>
                                    </span>
                                </div>
                                <div class="flex items-center gap-1.5 text-[10px] font-bold">
                                    <span class="px-2 py-1 rounded-lg bg-amber-400/20 text-amber-300 border border-amber-400/30" title="Juara 1">
                                        🥇 {{ $slot['data']['gold'] }}
                                    </span>
                                    <span class="px-2 py-1 rounded-lg bg-blue-400/20 text-blue-300 border border-blue-400/30" title="Juara 2">
                                        🥈 {{ $slot['data']['silver'] }}
                                    </span>
                                    <span class="px-2 py-1 rounded-lg bg-emerald-400/20 text-emerald-300 border border-emerald-400/30" title="Juara 3">
                                        🥉 {{ $slot['data']['bronze'] }}
                                    </span>
                                </div>
                            </div>
                        @else
                            <div class="py-4 text-xs text-slate-400 italic">
                                Menunggu rekapitulasi penilaian cabang lomba PMR {{ $level }}...
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- ================= 2. KONTEN REKAP PEMENANG PER CABANG (KARTU PUTIH KONTRAS TINGGI) ================= -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 relative z-10 space-y-6">

        <!-- Filter Cabang Lomba (Horizontal Scroll di Mobile) -->
        <div class="bg-white rounded-2xl p-3 sm:p-4 shadow-md border border-slate-200 flex items-center gap-2 overflow-x-auto">
            <button type="button" data-category-filter="all"
                class="category-filter-btn px-3.5 py-2 rounded-xl text-xs font-extrabold whitespace-nowrap transition cursor-pointer shrink-0 bg-red-600 text-white shadow-sm">
                Semua Cabang ({{ count($categoryResults) }})
            </button>
            @foreach($categoryResults as $catRes)
                <button type="button" data-category-filter="{{ $catRes['id'] }}"
                    class="category-filter-btn px-3.5 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition cursor-pointer shrink-0 bg-slate-100 text-slate-700 hover:bg-slate-200">
                    {{ $catRes['name'] }}@if($catRes['gender'] !== 'Umum') ({{ $catRes['gender'] }})@endif
                </button>
            @endforeach
        </div>

        <!-- Empty Search Notice -->
        <div id="winners-empty-search" class="hidden bg-white rounded-3xl p-8 border border-slate-200 text-center text-slate-500 text-sm">
            Tidak ditemukan hasil pemenang yang cocok dengan pencarian sekolah tersebut pada tingkat PMR {{ $level }}.
        </div>

        <!-- Grid Kartu Pemenang Per Cabang Lomba -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            @forelse($categoryResults as $catRes)
                @php
                    $searchableNames = strtolower(
                        $catRes['name'] . ' ' .
                        collect($catRes['winners'])->pluck('school_name')->merge(collect($catRes['winners'])->pluck('team_name'))->implode(' ')
                    );
                @endphp
                <div class="winner-category-card bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden flex flex-col"
                    data-category-id="{{ $catRes['id'] }}"
                    data-search-text="{{ $searchableNames }}">

                    <!-- Header Cabang -->
                    <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="font-black text-base text-slate-900 truncate">{{ $catRes['name'] }}</h3>
                                @if($catRes['gender'] !== 'Umum')
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase {{ $catRes['gender'] === 'Putra' ? 'bg-blue-100 text-blue-800' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $catRes['gender'] }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                Tingkat PMR {{ $level }} &bull; Poin Juara 1–3: <strong class="text-slate-700">{{ $catRes['point_label'] }}</strong>
                            </p>
                        </div>
                        <a href="{{ route('lomba.scoreboard', ['level' => $level, 'category_id' => $catRes['id']]) }}"
                            class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 hover:border-red-300 text-[11px] font-bold text-slate-700 hover:text-red-600 transition shrink-0">
                            Detail &rarr;
                        </a>
                    </div>

                    <!-- Daftar Pemenang Juara 1–3 & Harapan 1–2 -->
                    <div class="divide-y divide-slate-100 flex-1">
                        @forelse($catRes['winners'] as $win)
                            @php
                                $badgeStyle = match ($win['rank']) {
                                    1 => 'bg-yellow-400 text-slate-950 ring-2 ring-yellow-300/80 animate-pulse',
                                    2 => 'bg-blue-600 text-white ring-2 ring-blue-300/80 animate-pulse',
                                    3 => 'bg-emerald-600 text-white ring-2 ring-emerald-300/80 animate-pulse',
                                    4 => 'bg-blue-100 text-blue-800 border border-blue-200',
                                    5 => 'bg-cyan-100 text-cyan-800 border border-cyan-200',
                                    default => 'bg-slate-100 text-slate-700',
                                };
                                $rowBg = match ($win['rank']) {
                                    1 => 'bg-yellow-50/50',
                                    2 => 'bg-blue-50/40',
                                    3 => 'bg-emerald-50/40',
                                    default => 'bg-white',
                                };
                            @endphp
                            <div class="winner-row px-5 py-3.5 flex items-center justify-between gap-3 transition {{ $rowBg }}"
                                data-search-text="{{ strtolower($win['school_name'] . ' ' . $win['team_name']) }}">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="shrink-0 inline-flex items-center justify-center {{ $win['rank'] <= 3 ? 'w-8 h-8 rounded-full text-xs' : 'px-2.5 py-1 rounded-full text-[10px]' }} font-black {{ $badgeStyle }}">
                                        {{ $win['rank'] <= 3 ? $win['rank'] : $win['award_label'] }}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="font-extrabold text-sm text-slate-900 truncate">{{ $win['team_name'] }}</div>
                                        <div class="text-[11px] text-slate-500 flex items-center gap-2 flex-wrap">
                                            <span>No. Urut: <strong class="font-mono text-slate-700">{{ $win['order_number'] }}</strong></span>
                                            @if($catRes['is_lct'] && !empty($win['round_name']))
                                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-bold">{{ $win['round_name'] }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <div class="text-sm font-mono font-black text-slate-900">{{ number_format((float) $win['final_score'], 2) }}</div>
                                    <div class="text-[10px] font-bold text-red-600">+{{ $win['points'] }} Poin</div>
                                </div>
                            </div>
                        @empty
                            <div class="px-5 py-8 text-center text-xs text-slate-400 italic">
                                Belum ada hasil penilaian resmi untuk cabang ini.
                            </div>
                        @endforelse
                    </div>
                </div>
            @empty
                <div class="col-span-full bg-white rounded-3xl p-10 border border-slate-200 text-center text-slate-500 text-sm">
                    Belum ada cabang lomba aktif pada tingkat PMR {{ $level }}.
                </div>
            @endforelse
        </div>

        <!-- Tabel Klasemen Lengkap Juara Umum -->
        @if($overallStandings->isNotEmpty())
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 bg-slate-900 text-white flex items-center justify-between gap-3">
                    <div>
                        <h3 class="font-black text-base flex items-center gap-2">
                            <i class="fa-solid fa-trophy text-amber-400"></i>
                            <span>Klasemen Lengkap Juara Umum — PMR {{ $level }}</span>
                        </h3>
                        <p class="text-[11px] text-slate-300 mt-0.5">Urutan berdasarkan Total Poin tertinggi, lalu jumlah Emas, Perak, dan Perunggu.</p>
                    </div>
                    <span class="px-3 py-1 rounded-lg bg-white/10 text-xs font-bold text-amber-300 shrink-0">
                        {{ $overallStandings->count() }} Kontingen
                    </span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead class="bg-slate-100 text-slate-700 text-[11px] font-black uppercase border-b border-slate-200">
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
                                <tr class="overall-standing-row hover:bg-slate-50 transition {{ $row['overall_rank'] === 1 ? 'bg-yellow-50/70 font-bold' : ($row['overall_rank'] === 2 ? 'bg-blue-50/50' : ($row['overall_rank'] === 3 ? 'bg-emerald-50/50' : '')) }}"
                                    data-search-text="{{ strtolower($row['school_name']) }}">
                                    <td class="px-5 py-3.5 text-center font-black">
                                        @if($row['overall_rank'] <= 3)
                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full text-xs {{ $row['overall_rank'] === 1 ? 'bg-yellow-400 text-slate-950' : ($row['overall_rank'] === 2 ? 'bg-blue-600 text-white' : 'bg-emerald-600 text-white') }}">
                                                {{ $row['overall_rank'] }}
                                            </span>
                                        @else
                                            <span class="text-slate-500">{{ $row['overall_rank'] }}</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 font-extrabold text-slate-900">{{ $row['school_name'] }}</td>
                                    <td class="px-4 py-3.5 text-center font-mono font-bold text-amber-700">{{ $row['gold'] }}</td>
                                    <td class="px-4 py-3.5 text-center font-mono font-bold text-blue-700">{{ $row['silver'] }}</td>
                                    <td class="px-4 py-3.5 text-center font-mono font-bold text-emerald-700">{{ $row['bronze'] }}</td>
                                    <td class="px-5 py-3.5 text-right font-mono font-black text-base text-red-600">{{ $row['total_points'] }}</td>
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
    var searchInput = document.getElementById('winners-school-search');
    var clearBtn = document.getElementById('winners-search-clear');
    var emptyNotice = document.getElementById('winners-empty-search');
    var filterBtns = document.querySelectorAll('.category-filter-btn');
    var categoryCards = document.querySelectorAll('.winner-category-card');
    var winnerRows = document.querySelectorAll('.winner-row');
    var standingRows = document.querySelectorAll('.overall-standing-row');

    function applyFilters() {
        var query = searchInput ? searchInput.value.trim().toLowerCase() : '';
        if (clearBtn) {
            if (query.length > 0) {
                clearBtn.classList.remove('hidden');
            } else {
                clearBtn.classList.add('hidden');
            }
        }

        var visibleCards = 0;
        for (var i = 0; i < categoryCards.length; i++) {
            var card = categoryCards[i];
            var catId = card.getAttribute('data-category-id');
            var text = card.getAttribute('data-search-text') || '';
            var matchCat = (selectedCategory === 'all' || selectedCategory === catId);
            var matchSearch = (query === '' || text.indexOf(query) !== -1);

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
            if (query !== '' && rowText.indexOf(query) !== -1) {
                row.classList.add('ring-2', 'ring-inset', 'ring-amber-400', 'bg-amber-100/80');
            } else {
                row.classList.remove('ring-2', 'ring-inset', 'ring-amber-400', 'bg-amber-100/80');
            }
        }

        for (var s = 0; s < standingRows.length; s++) {
            var stRow = standingRows[s];
            var stText = stRow.getAttribute('data-search-text') || '';
            if (query === '' || stText.indexOf(query) !== -1) {
                stRow.classList.remove('hidden');
            } else {
                stRow.classList.add('hidden');
            }
        }

        if (emptyNotice) {
            if (categoryCards.length > 0 && visibleCards === 0) {
                emptyNotice.classList.remove('hidden');
            } else {
                emptyNotice.classList.add('hidden');
            }
        }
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

    if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
    }

    if (clearBtn && searchInput) {
        clearBtn.addEventListener('click', function () {
            searchInput.value = '';
            applyFilters();
            searchInput.focus();
        });
    }

    var projectorBtn = document.getElementById('btn-projector-mode');
    var projectorIcon = document.getElementById('icon-projector-mode');
    var projectorLabel = document.getElementById('label-projector-mode');

    function updateProjectorUi() {
        var isFull = !!(document.fullscreenElement || document.webkitFullscreenElement);
        if (projectorIcon) {
            projectorIcon.className = isFull ? 'fa-solid fa-compress' : 'fa-solid fa-display';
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
