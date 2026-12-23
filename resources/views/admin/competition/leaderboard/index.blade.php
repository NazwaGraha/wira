@extends('layouts.admin')

@section('title', 'Rekap Juara Umum - PMR ' . $level)
@section('page_title', 'Rekapitulasi Poin & Klasemen Juara Umum')

@section('top_actions')
    <a href="{{ route('admin.competition-leaderboard.winner-decree', array_filter(['event_id' => $event?->id])) }}" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2.5 rounded-xl font-extrabold text-xs transition flex items-center gap-2 shadow-sm">
        <i class="fa-solid fa-file-signature"></i> SK Pemenang Lomba
    </a>
    <a href="{{ route('admin.competition-leaderboard.export-excel', array_merge(request()->query(), ['level' => $level])) }}" class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2.5 rounded-xl font-bold text-xs transition flex items-center gap-2 shadow-sm">
        <i class="fa-solid fa-file-excel"></i> Export Excel
    </a>
    <a href="{{ route('lomba.scoreboard', ['level' => $level]) }}" target="_blank" class="bg-slate-900 hover:bg-slate-800 text-white px-4 py-2.5 rounded-xl font-bold text-xs transition flex items-center gap-2 shadow-sm">
        <i class="fa-solid fa-tv"></i> Tampilkan di Proyektor
    </a>
@endsection

@section('content')
@php
    $levelConfigs = [
        'Mula' => [
            'label' => 'PMR MULA (SD)',
            'icon' => 'fa-child-reaching',
            'dot' => 'bg-emerald-500',
            'active_card' => 'bg-emerald-600 text-white border-emerald-700 shadow-md shadow-emerald-600/25',
            'active_sub' => 'text-emerald-100',
            'active_pill' => 'bg-slate-900 text-emerald-300',
            'hover' => 'hover:border-emerald-300 hover:bg-emerald-50/50',
        ],
        'Madya' => [
            'label' => 'PMR MADYA (SMP)',
            'icon' => 'fa-user-group',
            'dot' => 'bg-blue-600',
            'active_card' => 'bg-blue-600 text-white border-blue-700 shadow-md shadow-blue-600/25',
            'active_sub' => 'text-blue-100',
            'active_pill' => 'bg-slate-900 text-sky-300',
            'hover' => 'hover:border-blue-300 hover:bg-blue-50/50',
        ],
        'Wira' => [
            'label' => 'PMR WIRA (SMA)',
            'icon' => 'fa-graduation-cap',
            'dot' => 'bg-amber-500',
            'active_card' => 'bg-amber-400 text-slate-950 border-amber-500 shadow-md shadow-amber-400/25',
            'active_sub' => 'text-slate-800',
            'active_pill' => 'bg-slate-900 text-yellow-400',
            'hover' => 'hover:border-amber-300 hover:bg-amber-50/50',
        ],
    ];
    $levelStats = $levelStats ?? [];
    $totalCategories = $categories->count();
@endphp

<div class="space-y-5">

    <!-- Event Selector & History Bar -->
    @include('admin.competition.partials.event-selector')

    <!-- Level Tabs + Compact Jury Status Strip -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-3 items-stretch">
        <div class="xl:col-span-7 grid grid-cols-1 sm:grid-cols-3 gap-2.5">
            @foreach($levelConfigs as $lvlKey => $cfg)
                @php
                    $isCurrent = $level === $lvlKey;
                    $catCount = $levelStats[$lvlKey]['categories'] ?? 0;
                    $schCount = $levelStats[$lvlKey]['schools'] ?? 0;
                @endphp
                <a href="{{ route('admin.competition-leaderboard.index', array_merge(request()->query(), ['level' => $lvlKey])) }}"
                    class="rounded-2xl px-4 py-3 border-2 transition flex items-center justify-between gap-2 {{ $isCurrent ? $cfg['active_card'] : 'bg-white text-slate-800 border-slate-200 ' . $cfg['hover'] }}">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 font-black text-xs tracking-wide truncate">
                            @if(! $isCurrent)
                                <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $cfg['dot'] }}"></span>
                            @else
                                <i class="fa-solid {{ $cfg['icon'] }} text-xs shrink-0"></i>
                            @endif
                            <span class="truncate">{{ $cfg['label'] }}</span>
                        </div>
                        <div class="text-[11px] font-semibold mt-0.5 {{ $isCurrent ? $cfg['active_sub'] : 'text-slate-500' }}">
                            {{ $catCount }} Cabang &bull; {{ $schCount }} Sekolah
                        </div>
                    </div>
                    @if($isCurrent)
                        <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider shrink-0 {{ $cfg['active_pill'] }}">
                            AKTIF
                        </span>
                    @endif
                </a>
            @endforeach
        </div>

        <div class="xl:col-span-5 flex items-stretch">
            @if ($pendingJuryScores > 0)
                <div role="status" class="w-full rounded-2xl border border-amber-300 bg-amber-50 px-4 py-2.5 flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-amber-100 border border-amber-300 text-amber-700 flex items-center justify-center shrink-0 font-black">
                        <i class="fa-solid fa-clock text-sm"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-extrabold text-amber-900 leading-snug">
                            <strong>{{ $pendingJuryScores }} nilai</strong> masih menunggu juri lain yang ditugaskan (tanda titik kuning).
                        </div>
                        <div class="text-[11px] text-slate-600 leading-snug mt-0.5">
                            Peringkat &amp; total poin dihitung sementara secara real-time dan otomatis diperbarui saat semua juri selesai.
                        </div>
                    </div>
                </div>
            @else
                <div class="w-full rounded-2xl border border-emerald-200 bg-emerald-50/70 px-4 py-2.5 flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-emerald-100 border border-emerald-300 text-emerald-700 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-circle-check text-sm"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-extrabold text-emerald-900 leading-snug">
                            Seluruh Nilai Juri Terverifikasi Lengkap
                        </div>
                        <div class="text-[11px] text-emerald-700/80 leading-snug mt-0.5">
                            Peringkat dan akumulasi total poin PMR {{ $level }} siap diekspor atau ditampilkan ke proyektor.
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Juara Umum Summary Podium Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @foreach($standings->take(3) as $st)
            @php
                $isFirst = $st['rank'] == 1;
                $isSecond = $st['rank'] == 2;
                $cardClasses = $isFirst
                    ? 'border-yellow-400 bg-yellow-50/60 shadow-md shadow-yellow-500/10'
                    : ($isSecond
                        ? 'border-blue-400 bg-blue-50/50 shadow-sm'
                        : 'border-emerald-400 bg-emerald-50/50 shadow-sm');
                $badgeClasses = $isFirst
                    ? 'bg-yellow-400 text-slate-950 ring-2 ring-yellow-300/80'
                    : ($isSecond
                        ? 'bg-blue-600 text-white ring-2 ring-blue-300/80'
                        : 'bg-emerald-600 text-white ring-2 ring-emerald-300/80');
                $participated = $st['participated_count'] ?? count($st['category_scores'] ?? []);
            @endphp
            <div class="rounded-2xl p-5 border-2 relative overflow-hidden flex flex-col justify-between {{ $cardClasses }}">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-black text-[11px] uppercase tracking-wider px-3 py-1 rounded-full animate-pulse {{ $badgeClasses }}">
                        Juara Umum {{ $st['rank'] }}
                    </span>
                    <span class="inline-flex items-center justify-center w-10 h-10 rounded-full font-black text-sm shadow-sm border-2 border-white {{ $badgeClasses }}">
                        #{{ $st['rank'] }}
                    </span>
                </div>

                <div class="my-3.5">
                    <h3 class="text-base sm:text-lg font-black text-slate-900 uppercase leading-tight truncate" title="{{ $st['school_name'] }}">
                        {{ $st['school_name'] }}
                    </h3>
                    <div class="text-xs text-slate-600 mt-1 font-medium">
                        Kontingen PMR {{ $level }} &bull; Ikut <strong class="text-slate-800">{{ $participated }}</strong> dari {{ $totalCategories }} Cabang
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-200/80 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 text-[11px] font-bold text-slate-700">
                        <span class="px-2 py-0.5 rounded-md bg-yellow-100 text-yellow-900 border border-yellow-300/80">Emas: {{ $st['gold_count'] }}</span>
                        <span class="px-2 py-0.5 rounded-md bg-blue-100 text-blue-900 border border-blue-200">Perak: {{ $st['silver_count'] }}</span>
                        <span class="px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-900 border border-emerald-200">Perunggu: {{ $st['bronze_count'] }}</span>
                    </div>
                    <div class="text-2xl font-black text-red-600 font-mono leading-none shrink-0">
                        {{ $st['total_points'] }} <span class="text-xs font-bold text-red-500">pts</span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Matrix Standings Table Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <!-- Table Toolbar -->
        <div class="p-5 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h3 class="font-black text-base text-slate-900">
                    Tabel Rekapitulasi Poin Juara Umum &mdash; PMR {{ $level }}
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Setiap sel menampilkan <strong>Poin Juara</strong> di atas &amp; skor ringkas di bawah. Tanda <strong>&mdash;</strong> berarti sekolah tidak mengikuti cabang tersebut.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <!-- Search School Input -->
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs absolute left-3 top-1/2 -translate-y-1/2"></i>
                    <input type="text" id="leaderboard-school-search" oninput="filterLeaderboardSchools()" placeholder="Cari nama sekolah..."
                        class="w-48 sm:w-56 pl-8 pr-3 py-2 bg-slate-50 border border-slate-300 rounded-xl text-xs font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-slate-500 transition">
                </div>

                <!-- Mode Switch: Ringkas vs Detail Regu -->
                <div class="inline-flex p-1 rounded-xl bg-slate-100 border border-slate-200">
                    <button type="button" id="btn-mode-compact" onclick="setLeaderboardMode('compact')"
                        class="px-3 py-1.5 rounded-lg text-xs font-extrabold transition bg-slate-900 text-white shadow-xs">
                        Ringkas
                    </button>
                    <button type="button" id="btn-mode-detail" onclick="setLeaderboardMode('detail')"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition text-slate-600 hover:text-slate-900">
                        Detail Regu
                    </button>
                </div>

                <a href="{{ route('admin.competition-leaderboard.export-excel', array_merge(request()->query(), ['level' => $level])) }}"
                    class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-3.5 py-2 rounded-xl transition flex items-center gap-1.5 shadow-xs">
                    <i class="fa-solid fa-file-excel"></i> Export Excel
                </a>
            </div>
        </div>

        <!-- Scrollable Matrix Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700 border-collapse" id="leaderboard-matrix-table">
                <thead>
                    <tr class="bg-slate-900 text-white uppercase font-black text-[11px] tracking-wider">
                        <th class="py-3.5 px-3 w-16 text-center sticky left-0 z-20 bg-slate-900 border-r border-slate-800">
                            Rank
                        </th>
                        <th class="py-3.5 px-4 min-w-[210px] sticky left-16 z-20 bg-slate-900 border-r border-slate-800 shadow-[2px_0_6px_-2px_rgba(0,0,0,0.25)]">
                            Nama Sekolah / Kontingen
                        </th>
                        @foreach($categories as $cat)
                            @php
                                $shortCode = str_replace(
                                    ['-MULA-', '-MADYA-', '-WIRA-', '-MULA', '-MADYA', '-WIRA'],
                                    [' ', ' ', ' ', '', '', ''],
                                    strtoupper((string) ($cat->code ?? $cat->name))
                                );
                                $shortCode = trim(preg_replace('/\s+/', ' ', $shortCode)) ?: strtoupper((string) $cat->name);
                                $tierShort = match ($cat->point_tier) {
                                    'tier_1' => '12-4 pt',
                                    'tier_2' => '10-2 pt',
                                    'tier_3' => '0 pt (Fav)',
                                    'tier_4' => '0 pt',
                                    default => '12-4 pt',
                                };
                            @endphp
                            <th class="py-3 px-2.5 text-center border-r border-slate-800 min-w-[112px]" title="{{ $cat->code }} — {{ $cat->display_name }}">
                                <div class="font-black text-white leading-tight whitespace-nowrap">{{ $shortCode }}</div>
                                <span class="sr-only">{{ $cat->code }}</span>
                                <div class="text-[9.5px] font-semibold normal-case text-slate-400 mt-0.5">{{ $tierShort }}</div>
                            </th>
                        @endforeach
                        <th class="py-3.5 px-3 text-center border-r border-slate-800 w-24 whitespace-nowrap">
                            Medali
                        </th>
                        <th class="py-3.5 px-3 text-center sticky right-0 z-20 bg-slate-800 text-yellow-400 w-28 whitespace-nowrap border-l border-slate-700 shadow-[-2px_0_6px_-2px_rgba(0,0,0,0.25)]">
                            Total Poin
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/80">
                    @forelse($standings as $st)
                        @php
                            $rowBg = match (true) {
                                $st['rank'] == 1 => 'bg-yellow-50/70',
                                $st['rank'] == 2 => 'bg-blue-50/60',
                                $st['rank'] == 3 => 'bg-emerald-50/60',
                                default => $loop->odd ? 'bg-white' : 'bg-slate-50/50',
                            };
                            $stickyBg = match (true) {
                                $st['rank'] == 1 => 'bg-yellow-50',
                                $st['rank'] == 2 => 'bg-blue-50',
                                $st['rank'] == 3 => 'bg-emerald-50',
                                default => $loop->odd ? 'bg-white' : 'bg-slate-50',
                            };
                            $participated = $st['participated_count'] ?? count($st['category_scores'] ?? []);
                        @endphp
                        <tr class="leaderboard-school-row hover:bg-slate-100/70 transition {{ $rowBg }} {{ $st['rank'] <= 3 ? 'font-bold' : '' }}"
                            data-school="{{ strtolower($st['school_name']) }}">
                            <!-- Rank -->
                            <td class="py-3 px-2 text-center sticky left-0 z-10 border-r border-slate-200/70 {{ $stickyBg }}">
                                @if($st['rank'] == 1)
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-yellow-400 text-slate-950 font-black text-xs ring-2 ring-yellow-300/80 shadow-xs animate-pulse" title="Juara Umum 1">1</span>
                                @elseif($st['rank'] == 2)
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-blue-600 text-white font-black text-xs ring-2 ring-blue-300/80 shadow-xs animate-pulse" title="Juara Umum 2">2</span>
                                @elseif($st['rank'] == 3)
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-emerald-600 text-white font-black text-xs ring-2 ring-emerald-300/80 shadow-xs animate-pulse" title="Juara Umum 3">3</span>
                                @elseif($st['rank'] == 4)
                                    <span class="inline-flex items-center justify-center px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 font-black text-[10px] border border-blue-200 whitespace-nowrap animate-pulse" title="Harapan 1">Harapan 1</span>
                                @elseif($st['rank'] == 5)
                                    <span class="inline-flex items-center justify-center px-2 py-0.5 rounded-full bg-cyan-100 text-cyan-800 font-black text-[10px] border border-cyan-200 whitespace-nowrap animate-pulse" title="Harapan 2">Harapan 2</span>
                                @else
                                    <span class="font-bold text-slate-500">{{ $st['rank'] }}</span>
                                @endif
                            </td>

                            <!-- School Name -->
                            <td class="py-3 px-4 sticky left-16 z-10 border-r border-slate-200/70 shadow-[2px_0_6px_-2px_rgba(0,0,0,0.06)] {{ $stickyBg }}">
                                <div class="font-extrabold text-slate-900 uppercase leading-snug">{{ $st['school_name'] }}</div>
                                <div class="text-[10px] font-medium text-slate-500 mt-0.5">
                                    Ikut {{ $participated }} Cabang
                                </div>
                            </td>

                            <!-- Dynamic Category Cells -->
                            @foreach($categories as $cat)
                                @php
                                    $categoryScores = $st['category_scores'][$cat->id] ?? [];
                                    $pts = $st['categories'][$cat->id] ?? 0;
                                    $hasScores = count($categoryScores) > 0;
                                    $topScoreItem = $hasScores ? $categoryScores[0] : null;
                                    $hasPendingInCell = collect($categoryScores)->contains(fn ($item) => ! empty($item['jury_pending']));
                                    $pendingTooltip = $hasPendingInCell && $topScoreItem
                                        ? 'Menunggu juri (' . $topScoreItem['jury_submission_count'] . '/' . $topScoreItem['jury_assigned_count'] . ')'
                                        : '';
                                @endphp
                                <td class="py-2.5 px-2 text-center border-r border-slate-200/60 align-middle relative">
                                    @if(! $hasScores && $pts === 0)
                                        <span class="text-slate-300 font-bold text-sm select-none">&mdash;</span>
                                    @else
                                        @if($hasPendingInCell)
                                            <span class="lb-compact-view absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-amber-500 ring-2 ring-amber-200" title="{{ $pendingTooltip }}"></span>
                                        @endif

                                        <!-- MODE 1: RINGKAS (DEFAULT) -->
                                        <div class="lb-compact-view flex flex-col items-center justify-center gap-1">
                                            @if($pts > 0)
                                                @php
                                                    $ptBadgeClass = $pts >= 12
                                                        ? 'bg-yellow-100 text-slate-900 border-yellow-400'
                                                        : ($pts >= 10
                                                            ? 'bg-red-50 text-red-700 border-red-200'
                                                            : 'bg-emerald-50 text-emerald-700 border-emerald-300');
                                                @endphp
                                                <span class="inline-block font-mono font-black text-[11px] px-2 py-0.5 rounded-lg border whitespace-nowrap {{ $ptBadgeClass }}">
                                                    +{{ $pts }} pt
                                                </span>
                                                @if($topScoreItem)
                                                    <div class="text-[10px] font-mono text-slate-600 leading-tight whitespace-nowrap">
                                                        {{ number_format((float) $topScoreItem['final_score'], 0) }}
                                                        <span class="text-slate-400">&middot;</span>
                                                        <span class="font-sans">{{ $topScoreItem['short_regu'] ?? 'Regu' }}</span>
                                                        @if(count($categoryScores) > 1)
                                                            <span class="text-[9px] font-bold text-slate-400">(+{{ count($categoryScores) - 1 }})</span>
                                                        @endif
                                                    </div>
                                                @endif
                                            @elseif($topScoreItem)
                                                <div class="font-mono font-bold text-slate-700 text-xs leading-tight">
                                                    {{ number_format((float) $topScoreItem['final_score'], 2) }}
                                                </div>
                                                <div class="text-[10px] text-slate-400 leading-tight whitespace-nowrap">
                                                    {{ $topScoreItem['short_regu'] ?? 'Regu' }}
                                                    @if(count($categoryScores) > 1)
                                                        (+{{ count($categoryScores) - 1 }})
                                                    @endif
                                                </div>
                                            @endif
                                        </div>

                                        <!-- MODE 2: DETAIL REGU -->
                                        <div class="lb-detail-view hidden space-y-1.5 text-left">
                                            @foreach ($categoryScores as $categoryScore)
                                                <div class="rounded-lg bg-white/90 border border-slate-200/80 px-2 py-1.5 text-center">
                                                    <div class="font-mono font-black text-slate-800 text-xs">{{ number_format((float) $categoryScore['final_score'], 2) }}</div>
                                                    <div class="text-[9.5px] text-slate-500 leading-tight">{{ $categoryScore['team_name'] }} &middot; {{ $categoryScore['round_name'] }}</div>
                                                    @if ($categoryScore['jury_pending'])
                                                        <div class="text-[9px] font-bold text-amber-700 mt-0.5">Menunggu juri ({{ $categoryScore['jury_submission_count'] }}/{{ $categoryScore['jury_assigned_count'] }})</div>
                                                    @elseif ($categoryScore['rank'] !== null)
                                                        <div class="text-[9px] font-bold text-emerald-700 mt-0.5">Peringkat #{{ $categoryScore['rank'] }}</div>
                                                    @endif
                                                </div>
                                            @endforeach
                                            @if($pts > 0)
                                                <div class="text-center">
                                                    <span class="inline-block bg-red-50 text-red-700 font-black text-[10px] px-2 py-0.5 rounded border border-red-200">+{{ $pts }} poin</span>
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            @endforeach

                            <!-- Medali Summary -->
                            <td class="py-3 px-2.5 text-center font-mono text-[11px] font-bold text-slate-700 border-r border-slate-200/70 whitespace-nowrap">
                                <span class="text-amber-600" title="Emas">{{ $st['gold_count'] }}E</span>
                                <span class="text-slate-400 mx-0.5">&middot;</span>
                                <span class="text-blue-600" title="Perak">{{ $st['silver_count'] }}P</span>
                                <span class="text-slate-400 mx-0.5">&middot;</span>
                                <span class="text-emerald-600" title="Perunggu">{{ $st['bronze_count'] }}G</span>
                            </td>

                            <!-- Total Points -->
                            <td class="py-3 px-3 text-center sticky right-0 z-10 border-l border-slate-300 shadow-[-2px_0_6px_-2px_rgba(0,0,0,0.06)] {{ $stickyBg }}">
                                <span class="inline-flex items-center justify-center min-w-[54px] px-2.5 py-1 rounded-xl bg-white border font-mono font-black text-sm {{ $st['total_points'] > 0 ? 'border-red-200 text-red-600 shadow-2xs' : 'border-slate-200 text-slate-400' }}">
                                    {{ $st['total_points'] }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 4 + $categories->count() }}" class="text-center py-12 text-slate-400">
                                Belum ada data sekolah yang terdaftar atau dinilai pada tingkatan ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Legend & Ketentuan Poin Footer -->
        <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 font-medium">
                <span><strong class="text-slate-800">[+12 pt]</strong> = Poin Juara Cabang</span>
                <span><strong class="text-slate-800">&mdash;</strong> = Tidak mengikuti cabang</span>
                <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-amber-500 inline-block"></span> = Menunggu juri ke-2 (nilai sementara)</span>
                <span><strong class="text-slate-800">Medali:</strong> E = Emas, P = Perak, G = Perunggu</span>
            </div>
            <button type="button" onclick="document.getElementById('ketentuan-poin-box').classList.toggle('hidden')"
                class="text-xs font-extrabold text-slate-700 hover:text-slate-950 underline underline-offset-2">
                Lihat Ketentuan Poin Juara Umum
            </button>
        </div>

        <div id="ketentuan-poin-box" class="hidden px-5 py-4 bg-white border-t border-slate-200 text-xs text-slate-600 space-y-1.5">
            <div class="font-bold text-slate-800 mb-1">Ketentuan Poin Juara Umum:</div>
            <div>&bull; <strong>LPP, LCT, Lomba Pendidikan Remaja Sebaya, dan Olimpiade Kepalangmerahan:</strong> Juara 1 = 12 Poin, Juara 2 = 10 Poin, Juara 3 = 8 Poin, Juara Harapan 1 = 6 Poin, Juara Harapan 2 = 4 Poin</div>
            <div>&bull; <strong>LKTR, LKCT, dan Lomba Mewarnai:</strong> Juara 1 = 10 Poin, Juara 2 = 8 Poin, Juara 3 = 6 Poin, Juara Harapan 1 = 4 Poin, Juara Harapan 2 = 2 Poin</div>
            <div>&bull; <strong>Tier 3:</strong> Juara 1 = 3 Poin, Juara 2 = 2 Poin, Juara 3 = 1 Poin</div>
            <div>&bull; <strong>Tier 4 (Non-Juara Umum / Eksibisi):</strong> 0 Poin</div>
        </div>
    </div>

</div>

<script>
function setLeaderboardMode(mode) {
    const isCompact = mode === 'compact';
    document.querySelectorAll('.lb-compact-view').forEach(el => el.classList.toggle('hidden', !isCompact));
    document.querySelectorAll('.lb-detail-view').forEach(el => el.classList.toggle('hidden', isCompact));

    const btnCompact = document.getElementById('btn-mode-compact');
    const btnDetail = document.getElementById('btn-mode-detail');
    if (btnCompact && btnDetail) {
        btnCompact.className = isCompact
            ? 'px-3 py-1.5 rounded-lg text-xs font-extrabold transition bg-slate-900 text-white shadow-xs'
            : 'px-3 py-1.5 rounded-lg text-xs font-bold transition text-slate-600 hover:text-slate-900';
        btnDetail.className = !isCompact
            ? 'px-3 py-1.5 rounded-lg text-xs font-extrabold transition bg-slate-900 text-white shadow-xs'
            : 'px-3 py-1.5 rounded-lg text-xs font-bold transition text-slate-600 hover:text-slate-900';
    }
}

function filterLeaderboardSchools() {
    const query = (document.getElementById('leaderboard-school-search')?.value || '').trim().toLowerCase();
    document.querySelectorAll('.leaderboard-school-row').forEach(row => {
        const school = row.dataset.school || '';
        row.classList.toggle('hidden', query !== '' && !school.includes(query));
    });
}
</script>
@endsection
