@extends('layouts.app')

@section('title', 'Live Klasemen & Juara Umum - ' . ($event->title ?? ''))

@section('content')
<div class="bg-slate-900 text-white pt-32 pb-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row justify-between items-center gap-6">
            <div>
                <div class="inline-flex items-center gap-2 bg-red-500/20 text-red-400 border border-red-500/30 px-3.5 py-1 rounded-full text-xs font-bold uppercase tracking-wider mb-2">
                    <span class="w-2 h-2 rounded-full bg-red-400 animate-ping"></span> Live Real-time Leaderboard
                </div>
                <h1 class="text-3xl sm:text-4xl font-black">Papan Skor & Klasemen Juara</h1>
                <p class="text-slate-400 text-sm mt-1">Hasil penilaian resmi dewan juri {{ $event->title ?? 'SUA BHAKTI BERKARYA III' }}</p>
                <div class="mt-3">
                    <a href="{{ route('lomba.winners', ['level' => $level]) }}"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-black text-xs shadow-lg transition">
                        <i class="fa-solid fa-trophy"></i>
                        <span>Lihat Pengumuman Pemenang Resmi &rarr;</span>
                    </a>
                </div>
            </div>

            <!-- Level Selector Tabs -->
            <div class="bg-slate-800 p-1.5 rounded-2xl border border-slate-700 flex w-full sm:w-auto gap-1.5">
                <a href="{{ route('lomba.scoreboard', ['level' => 'Mula']) }}" class="flex-1 sm:flex-initial text-center px-3.5 sm:px-5 py-2.5 rounded-xl font-extrabold text-xs transition {{ $level == 'Mula' ? 'bg-emerald-600 text-white shadow-lg shadow-emerald-950/40' : 'text-slate-400 hover:text-white hover:bg-slate-700/50' }}">
                    🟢 Mula (SD)
                </a>
                <a href="{{ route('lomba.scoreboard', ['level' => 'Madya']) }}" class="flex-1 sm:flex-initial text-center px-3.5 sm:px-5 py-2.5 rounded-xl font-extrabold text-xs transition {{ $level == 'Madya' ? 'bg-blue-600 text-white shadow-lg shadow-blue-950/40' : 'text-slate-400 hover:text-white hover:bg-slate-700/50' }}">
                    🔵 Madya (SMP)
                </a>
                <a href="{{ route('lomba.scoreboard', ['level' => 'Wira']) }}" class="flex-1 sm:flex-initial text-center px-3.5 sm:px-5 py-2.5 rounded-xl font-extrabold text-xs transition {{ $level == 'Wira' ? 'bg-amber-400 text-slate-950 font-black shadow-lg shadow-amber-950/40' : 'text-slate-400 hover:text-white hover:bg-slate-700/50' }}">
                    🟡 Wira (SMA)
                </a>
            </div>
        </div>
    </div>
</div>

<div class="bg-slate-50 py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
        
        <!-- SECTION 1: JUARA UMUM PODIUM & STANDINGS -->
        <div class="bg-white rounded-3xl p-6 sm:p-10 shadow-sm border border-slate-200">
            <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-4 mb-8 pb-6 border-b border-slate-100">
                <div>
                    @php
                        $levelBadge = match($level) {
                            'Mula' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                            'Madya' => 'bg-blue-100 text-blue-800 border-blue-300',
                            default => 'bg-amber-100 text-amber-900 border-amber-300',
                        };
                    @endphp
                    <span class="border {{ $levelBadge }} text-xs font-black px-3 py-1 rounded-full uppercase tracking-wider">Peringkat Tertinggi</span>
                    <h2 class="text-2xl font-black text-slate-900 mt-2 flex items-center gap-2 flex-wrap">
                        <span>Klasemen Juara Umum &mdash;</span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-0.5 rounded-xl text-base font-black {{ $levelBadge }} border">
                            PMR {{ $level }}
                        </span>
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">Akumulasi seluruh perolehan poin dari setiap cabang mata lomba yang dimenangkan.</p>
                </div>
            </div>

            <!-- Top 3 Podium (If available) -->
            @if($overallStandings->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
                    @foreach($overallStandings->take(3) as $st)
                        <div class="rounded-2xl p-6 border-2 relative overflow-hidden flex flex-col justify-between {{ $st['overall_rank'] == 1 ? 'bg-yellow-50/80 border-yellow-400 text-slate-950 shadow-md' : ($st['overall_rank'] == 2 ? 'bg-blue-50/70 border-blue-400 text-slate-900 shadow-sm' : 'bg-emerald-50/70 border-emerald-400 text-slate-900 shadow-sm') }}">
                            <div class="flex items-center justify-between">
                                <span class="font-black text-xs uppercase tracking-wider px-3 py-1 rounded-full animate-pulse {{ $st['overall_rank'] == 1 ? 'bg-yellow-400 text-slate-950 ring-2 ring-yellow-300/80' : ($st['overall_rank'] == 2 ? 'bg-blue-600 text-white ring-2 ring-blue-300/80' : 'bg-emerald-600 text-white ring-2 ring-emerald-300/80') }}">
                                    Juara {{ $st['overall_rank'] }}
                                </span>
                                <div class="text-3xl">
                                    {{ $st['overall_rank'] == 1 ? '🥇' : ($st['overall_rank'] == 2 ? '🥈' : '🥉') }}
                                </div>
                            </div>
                            
                            <div class="my-4">
                                <h3 class="text-lg font-black uppercase leading-tight">{{ $st['school_name'] }}</h3>
                                <div class="text-xs text-slate-500 mt-1">Total Kemenangan: {{ count($st['details']) }} Cabang</div>
                            </div>

                            <div class="pt-4 border-t border-slate-200/60 flex justify-between items-center">
                                <span class="text-xs font-bold text-slate-500 uppercase">Total Poin:</span>
                                <span class="text-2xl font-black text-red-600 font-mono">{{ $st['total_points'] }} <span class="text-xs font-normal">pts</span></span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- Full Standings Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-700 text-xs font-bold uppercase border-y border-slate-200">
                        <tr>
                            <th class="px-6 py-4 w-20 text-center">Peringkat</th>
                            <th class="px-6 py-4">Nama Sekolah / Kontingen</th>
                            <th class="px-6 py-4">Rincian Perolehan Poin Cabang</th>
                            <th class="px-6 py-4 text-right w-36">Total Poin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($overallStandings as $st)
                            <tr class="hover:bg-slate-50/80 transition {{ $st['overall_rank'] == 1 ? 'font-bold bg-yellow-50/70' : ($st['overall_rank'] == 2 ? 'font-bold bg-blue-50/60' : ($st['overall_rank'] == 3 ? 'font-bold bg-emerald-50/50' : '')) }}">
                                <td class="px-6 py-4 text-center">
                                    @if($st['overall_rank'] == 1)
                                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-yellow-400 text-slate-950 font-black ring-2 ring-yellow-300/80 shadow-sm animate-pulse" title="Juara Umum 1">1</span>
                                    @elseif($st['overall_rank'] == 2)
                                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-blue-600 text-white font-black ring-2 ring-blue-300/80 shadow-sm animate-pulse" title="Juara Umum 2">2</span>
                                    @elseif($st['overall_rank'] == 3)
                                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-emerald-600 text-white font-black ring-2 ring-emerald-300/80 shadow-sm animate-pulse" title="Juara Umum 3">3</span>
                                    @elseif($st['overall_rank'] == 4)
                                        <span class="inline-flex items-center justify-center px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 font-black text-[11px] border border-blue-200 animate-pulse" title="Harapan 1">Harapan 1</span>
                                    @elseif($st['overall_rank'] == 5)
                                        <span class="inline-flex items-center justify-center px-2 py-0.5 rounded-full bg-cyan-100 text-cyan-800 font-black text-[11px] border border-cyan-200 animate-pulse" title="Harapan 2">Harapan 2</span>
                                    @else
                                        <span class="text-slate-400 font-bold">{{ $st['overall_rank'] }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-extrabold text-slate-900 text-base uppercase">{{ $st['school_name'] }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex flex-wrap gap-1.5">
                                        @forelse($st['details'] as $catName => $pts)
                                            <span class="bg-slate-100 border border-slate-200 text-slate-700 text-[11px] font-semibold px-2 py-0.5 rounded-lg">
                                                {{ $catName }}: <strong class="text-red-600">+{{ $pts }}</strong>
                                            </span>
                                        @empty
                                            <span class="text-xs text-slate-400 italic">Belum ada poin</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <span class="text-lg font-black text-red-600 font-mono">{{ $st['total_points'] }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-10 text-slate-400 text-sm">
                                    Belum ada hasil pertandingan yang selesai dinilai.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>


        <!-- SECTION 2: PER-CATEGORY LEADERBOARD -->
        <div class="bg-white rounded-3xl p-6 sm:p-10 shadow-sm border border-slate-200">
            <div class="flex flex-col md:flex-row justify-between md:items-center gap-4 mb-6 pb-6 border-b border-slate-100">
                <div>
                    <span class="bg-red-100 text-red-900 text-xs font-black px-3 py-1 rounded-full uppercase tracking-wider">Penilaian Per Cabang</span>
                    <h2 class="text-2xl font-black text-slate-900 mt-2">Papan Nilai Cabang Lomba</h2>
                </div>

                <!-- Select Category Dropdown / Tabs -->
                <div class="flex flex-wrap gap-2">
                    @foreach($categories as $cat)
                        <a href="{{ route('lomba.scoreboard', ['level' => $level, 'category_id' => $cat->id]) }}" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $selectedCategory && $selectedCategory->id == $cat->id ? 'bg-red-600 text-white shadow' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            {{ $cat->name }} ({{ $cat->gender_category }})
                        </a>
                    @endforeach
                </div>
            </div>

            @if($selectedCategory)
                <div class="bg-slate-50 p-4 rounded-2xl mb-6 flex items-center justify-between">
                    <div>
                        <h3 class="font-black text-slate-800 text-lg">{{ $selectedCategory->display_name }}</h3>
                        <p class="text-xs text-slate-500">
                            Tipe Penilaian: <strong>{{ ucwords(str_replace('_', ' ', $selectedCategory->scoring_type)) }}</strong> &bull; Aturan Poin Juara: <strong>{{ $selectedCategory->getPointTierLabel() }}</strong>
                        </p>
                    </div>
                    <div class="text-right">
                        <span class="bg-slate-200 text-slate-700 text-xs font-bold px-3 py-1 rounded-lg">
                            {{ $scores->count() }} Peserta Dinilai
                        </span>
                    </div>
                </div>

                @if(!empty($isLctCategory))
                    @php
                        $currentRoundTab = $activeRound ?? 'resmi';
                        $lctTabs = [
                            'resmi' => 'Klasemen Resmi Juara',
                            'Penyisihan' => 'Tahap 1: Penyisihan',
                            'Semifinal' => 'Tahap 2: Semifinal',
                            'Final' => 'Tahap 3: Final',
                        ];
                    @endphp
                    <div class="px-6 py-3 bg-slate-50/70 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5">
                            @foreach($lctTabs as $roundKey => $roundLabel)
                                <a href="{{ route('lomba.scoreboard', ['level' => $level, 'category_id' => $selectedCategory->id, 'round' => $roundKey]) }}"
                                    class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ $currentRoundTab === $roundKey ? 'bg-slate-900 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-100' }}">
                                    {{ $roundLabel }}
                                </a>
                            @endforeach
                        </div>
                        <span class="text-[11px] text-slate-500 font-medium">
                            @if($currentRoundTab === 'resmi')
                                Juara 1–3 dari Babak Final &bull; Harapan 1–2 dari Nilai Tertinggi Semifinal (Non-Finalis)
                            @elseif($currentRoundTab === 'Penyisihan')
                                Top 9 terbaik Penyisihan lolos ke Tahap 2 (Semifinal)
                            @elseif($currentRoundTab === 'Semifinal')
                                Pemenang tiap Termin lolos ke Final &bull; Non-Finalis tertinggi meraih Harapan 1 &amp; 2
                            @else
                                Perebutan Juara 1, Juara 2, dan Juara 3
                            @endif
                        </span>
                    </div>
                @endif

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-100 text-slate-700 text-xs font-bold uppercase border-y border-slate-200">
                            <tr>
                                <th class="px-6 py-3.5 w-20 text-center">Peringkat</th>
                                <th class="px-6 py-3.5">No. Urut & Nama Regu</th>
                                <th class="px-6 py-3.5">Rincian Komponen Nilai</th>
                                <th class="px-6 py-3.5 text-center">Waktu Tempuh</th>
                                <th class="px-6 py-3.5 text-right w-36">Nilai Akhir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($scores as $sc)
                                @php
                                    $displayRank = $sc->official_rank ?? $sc->rank;
                                    $showChampionBadges = empty($isLctCategory) || ($activeRound ?? 'resmi') === 'resmi' || ($activeRound ?? '') === 'Final';
                                @endphp
                                <tr class="hover:bg-slate-50 transition {{ $sc->is_disqualified ? 'bg-slate-900 text-slate-400' : ($showChampionBadges && $displayRank == 1 ? 'bg-yellow-50/70 text-slate-900 font-bold' : ($showChampionBadges && $displayRank == 2 ? 'bg-blue-50/60' : ($showChampionBadges && $displayRank == 3 ? 'bg-emerald-50/50' : ''))) }}">
                                    <td class="px-6 py-4 text-center">
                                        @if($sc->is_disqualified)
                                            <span class="bg-red-900 text-red-200 text-[10px] font-black px-2 py-0.5 rounded">DISKUALIFIKASI</span>
                                        @elseif($showChampionBadges && $displayRank == 1)
                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-yellow-400 text-slate-950 font-black text-xs ring-2 ring-yellow-300/80 shadow-sm animate-pulse" title="Juara 1">1</span>
                                        @elseif($showChampionBadges && $displayRank == 2)
                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-blue-600 text-white font-black text-xs ring-2 ring-blue-300/80 shadow-sm animate-pulse" title="Juara 2">2</span>
                                        @elseif($showChampionBadges && $displayRank == 3)
                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-emerald-600 text-white font-black text-xs ring-2 ring-emerald-300/80 shadow-sm animate-pulse" title="Juara 3">3</span>
                                        @elseif($showChampionBadges && $displayRank == 4)
                                            <span class="inline-flex items-center justify-center px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 font-black text-[11px] border border-blue-200 animate-pulse" title="Juara Harapan 1">Harapan 1</span>
                                        @elseif($showChampionBadges && $displayRank == 5)
                                            <span class="inline-flex items-center justify-center px-2 py-0.5 rounded-full bg-cyan-100 text-cyan-800 font-black text-[11px] border border-cyan-200 animate-pulse" title="Juara Harapan 2">Harapan 2</span>
                                        @else
                                            <span class="text-slate-500 font-bold text-xs">{{ $displayRank ?: '-' }}</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="font-extrabold text-base flex flex-wrap items-center gap-2">
                                            <span>{{ $sc->team?->team_name ?? '-' }}</span>
                                            @if(!empty($isLctCategory) && !empty($sc->round_name))
                                                @php
                                                    $rLower = strtolower($sc->round_name);
                                                    $rBadgeClass = str_contains($rLower, 'semi')
                                                        ? 'bg-purple-100 text-purple-800 border-purple-200'
                                                        : (str_contains($rLower, 'final')
                                                            ? 'bg-amber-100 text-amber-900 border-amber-200'
                                                            : 'bg-slate-100 text-slate-700 border-slate-200');
                                                    $terminNum = $sc->score_details['termin'] ?? null;
                                                @endphp
                                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full border {{ $rBadgeClass }}">
                                                    {{ $sc->round_name }}@if($terminNum) &bull; Termin {{ $terminNum }}@endif
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-xs text-slate-400">No. Urut: {{ $sc->team?->order_number ?: '-' }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-xs">
                                        @if(!empty($sc->score_details))
                                            @if(isset($sc->score_details['technical_score']) && isset($sc->score_details['time_score']))
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <span class="bg-slate-100 text-slate-700 px-2 py-0.5 rounded font-semibold"><strong class="text-slate-900">{{ $sc->score_details['technical_score'] }}</strong></span>
                                                    @if(($sc->score_details['time_penalty'] ?? 0) == 0)
                                                        <span class="bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.5 rounded font-bold">Poin Waktu: +{{ $sc->score_details['time_score'] }}</span>
                                                    @else
                                                        <span class="bg-rose-50 text-rose-700 border border-rose-200 px-2 py-0.5 rounded font-bold">Poin Waktu: +{{ $sc->score_details['time_score'] }} (Denda -{{ $sc->score_details['time_penalty'] }})</span>
                                                    @endif
                                                </div>
                                            @elseif(isset($sc->score_details['written_score']) && isset($sc->score_details['practical_score']))
                                                <span>Tertulis: <strong>{{ $sc->score_details['written_score'] }}</strong> &bull; Praktik: <strong>{{ $sc->score_details['practical_score'] }}</strong></span>
                                            @elseif(isset($sc->score_details['practical_score']))
                                                <span><strong>{{ $sc->score_details['practical_score'] }}</strong></span>
                                            @elseif(isset($sc->score_details['written_score']))
                                                <span><strong>{{ $sc->score_details['written_score'] }}</strong></span>
                                            @elseif(isset($sc->score_details['criteria_1']))
                                                <span>K1: <strong>{{ $sc->score_details['criteria_1'] }}</strong> &bull; K2: <strong>{{ $sc->score_details['criteria_2'] ?? 0 }}</strong> @if(isset($sc->score_details['criteria_3'])) &bull; K3: <strong>{{ $sc->score_details['criteria_3'] }}</strong> @endif @if(isset($sc->score_details['criteria_4'])) &bull; K4: <strong>{{ $sc->score_details['criteria_4'] }}</strong> @endif @if(isset($sc->score_details['criteria_5'])) &bull; K5: <strong>{{ $sc->score_details['criteria_5'] }}</strong> @endif</span>
                                            @elseif(isset($sc->score_details['likes']))
                                                <span>Likes: <strong>{{ $sc->score_details['likes'] }}</strong> &bull; Stiker: <strong>{{ $sc->score_details['stickers'] }}</strong> ({{ intval($sc->score_details['stickers'] ?? 0) * 2 }} Poin)</span>
                                            @else
                                                @php
                                                    $pureScore = $sc->score_details['score'] ?? $sc->final_score;
                                                @endphp
                                                <span><strong class="text-slate-800">{{ number_format((float) $pureScore, 2) }}</strong></span>
                                            @endif
                                        @elseif($sc->final_score !== null)
                                            <span><strong class="text-slate-800">{{ number_format((float) $sc->final_score, 2) }}</strong></span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-center font-mono text-xs">
                                        @php
                                            $displayTime = $sc->time_recorded
                                                ?: ($sc->score_details['practical_time']
                                                ?? ($sc->score_details['written_time']
                                                ?? ($sc->score_details['waktu_tempuh'] ?? null)));
                                        @endphp
                                        {{ $displayTime ?: '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <span class="text-lg font-black font-mono {{ $sc->is_disqualified ? 'text-red-400' : 'text-slate-900' }}">{{ $sc->final_score }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-8 text-slate-400 text-xs">
                                        Belum ada nilai yang diinputkan untuk mata lomba ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif

        </div>

    </div>
</div>
@endsection
