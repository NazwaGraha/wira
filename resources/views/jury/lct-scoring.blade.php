@extends('jury.layout')

@section('title', 'LCT 3 Tahap: ' . $category->name . ' (' . $category->level . ')')

@push('styles')
<style>
    .input-lct-lg {
        font-size: 1.45rem !important;
        line-height: 1 !important;
    }
    .input-lct-md {
        font-size: 1.1rem !important;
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
    $catLevel = ucfirst(strtolower($category->level ?? 'Madya'));
    if ($catLevel === 'Mula') {
        $levelBadge = 'bg-emerald-600 text-white';
        $headerGradient = 'from-emerald-950 via-teal-950 to-slate-900 border-b border-emerald-600/40';
        $orderBadge = 'bg-emerald-600 text-white shadow';
        $subText = 'text-emerald-400';
    } elseif ($catLevel === 'Wira') {
        $levelBadge = 'bg-amber-500 text-slate-950 font-black';
        $headerGradient = 'from-amber-950 via-yellow-950 to-slate-900 border-b border-amber-600/40';
        $orderBadge = 'bg-amber-500 text-slate-950 shadow font-black';
        $subText = 'text-amber-400';
    } else {
        $levelBadge = 'bg-blue-600 text-white';
        $headerGradient = 'from-sky-950 via-blue-950 to-slate-900 border-b border-blue-600/40';
        $orderBadge = 'bg-blue-600 text-white shadow';
        $subText = 'text-sky-400';
    }
@endphp

<div class="flex-1 flex flex-col bg-slate-950 text-slate-100 min-h-screen pb-6">

    <!-- HEADER PORTAL JURI LCT 3 TAHAP -->
    <div class="bg-gradient-to-r {{ $headerGradient }} px-3.5 pt-3 pb-3.5 shrink-0 space-y-3">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <a href="{{ route('jury.dashboard') }}" class="w-8 h-8 rounded-xl bg-slate-900/80 hover:bg-slate-800 flex items-center justify-center text-slate-200 text-xs border border-slate-700/60 shrink-0 active:scale-95 transition">
                    <i class="fa-solid fa-chevron-left"></i>
                </a>
                <div class="min-w-0">
                    <div class="text-[9px] font-bold {{ $subText }} flex items-center gap-1 uppercase tracking-wider">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                        PORTAL JURI &bull; LCT 3 TAHAP
                    </div>
                    <h2 class="text-sm font-black text-white leading-tight truncate">
                        {{ $category->name }}
                    </h2>
                </div>
            </div>
            <span class="{{ $levelBadge }} text-[9.5px] font-black px-2.5 py-0.5 rounded-full tracking-wider uppercase shrink-0">
                {{ strtoupper($category->level) }}
            </span>
        </div>

        <!-- 3-STAGE AUTO-UNLOCK STEPPER BAR -->
        <div class="grid grid-cols-3 gap-1.5">
            <!-- Tahap 1 -->
            <a href="{{ route('jury.scoring', ['category' => $category->id, 'stage' => 1]) }}"
                class="px-2 py-2 rounded-xl border text-center text-[10.5px] font-extrabold transition flex items-center justify-center gap-1
                {{ $activeStage === 1
                    ? 'bg-emerald-600 text-white border-emerald-400 shadow-sm'
                    : ($isStage2Unlocked
                        ? 'bg-emerald-950/70 text-emerald-300 border-emerald-500/50'
                        : 'bg-slate-900 text-slate-300 border-slate-700') }}">
                @if($isStage2Unlocked && $activeStage !== 1)
                    <i class="fa-solid fa-check text-[9px]"></i>
                @endif
                <span>1. Penyisihan</span>
            </a>

            <!-- Tahap 2 -->
            @if($isStage2Unlocked)
                <a href="{{ route('jury.scoring', ['category' => $category->id, 'stage' => 2, 'termin' => $activeTermin]) }}"
                    class="px-2 py-2 rounded-xl border text-center text-[10.5px] font-extrabold transition flex items-center justify-center gap-1
                    {{ $activeStage === 2
                        ? 'bg-indigo-600 text-white border-indigo-400 shadow-sm'
                        : ($isStage3Unlocked
                            ? 'bg-emerald-950/70 text-emerald-300 border-emerald-500/50'
                            : 'bg-slate-900 text-indigo-300 border-indigo-500/40') }}">
                    @if($isStage3Unlocked && $activeStage !== 2)
                        <i class="fa-solid fa-check text-[9px]"></i>
                    @endif
                    <span>2. Semi-Final</span>
                </a>
            @else
                <div class="px-2 py-2 rounded-xl border border-slate-800 bg-slate-900/70 text-slate-500 text-center text-[10px] font-bold flex items-center justify-center gap-1 cursor-not-allowed">
                    <i class="fa-solid fa-lock text-[9px]"></i>
                    <span>2. Semi-Final</span>
                </div>
            @endif

            <!-- Tahap 3 -->
            @if($isStage3Unlocked)
                <a href="{{ route('jury.scoring', ['category' => $category->id, 'stage' => 3]) }}"
                    class="px-2 py-2 rounded-xl border text-center text-[10.5px] font-extrabold transition flex items-center justify-center gap-1
                    {{ $activeStage === 3
                        ? 'bg-amber-400 text-slate-950 border-amber-300 shadow-sm'
                        : 'bg-slate-900 text-amber-300 border-amber-500/40' }}">
                    @if($hasFinalResults && $activeStage !== 3)
                        <i class="fa-solid fa-trophy text-[9px]"></i>
                    @endif
                    <span>3. Final</span>
                </a>
            @else
                <div class="px-2 py-2 rounded-xl border border-slate-800 bg-slate-900/70 text-slate-500 text-center text-[10px] font-bold flex items-center justify-center gap-1 cursor-not-allowed">
                    <i class="fa-solid fa-lock text-[9px]"></i>
                    <span>3. Final</span>
                </div>
            @endif
        </div>
    </div>

    <!-- FLASH MESSAGES -->
    @if (session('success'))
        <div class="mx-3 mt-3 p-3 rounded-xl bg-emerald-950/90 border border-emerald-500/40 text-emerald-300 text-xs flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-400"></i>
                <span class="font-bold">{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-400 shrink-0">&times;</button>
        </div>
    @endif

    @if (session('info'))
        <div class="mx-3 mt-3 p-3 rounded-xl bg-amber-950/80 border border-amber-500/40 text-amber-200 text-xs flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-lock text-amber-400"></i>
                <span class="font-bold">{{ session('info') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-amber-400 shrink-0">&times;</button>
        </div>
    @endif

    @if (session('error'))
        <div class="mx-3 mt-3 p-3 rounded-xl bg-rose-950/90 border border-rose-500/40 text-rose-300 text-xs flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-circle-exclamation text-rose-400"></i>
                <span class="font-bold">{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-400 shrink-0">&times;</button>
        </div>
    @endif

    @if(($harapan1Team || $harapan2Team) && $activeStage === 1)
        <div class="mx-3 mt-3 p-3 rounded-2xl bg-slate-900 border border-sky-500/40 space-y-1">
            <div class="text-[10px] font-extrabold text-sky-300 uppercase tracking-wider">
                <i class="fa-solid fa-award mr-1"></i> Juara Harapan LCT Saat Ini
            </div>
            <div class="text-[11px] text-slate-200 font-bold">
                &bull; Harapan 1 (+6 pt): {{ $harapan1Team ? (($harapan1Team->registration?->school_name ?: $harapan1Team->team_name) . ' (' . number_format($harapan1Team->total_score, 0) . ')') : '-' }}
            </div>
            <div class="text-[11px] text-slate-200 font-bold">
                &bull; Harapan 2 (+4 pt): {{ $harapan2Team ? (($harapan2Team->registration?->school_name ?: $harapan2Team->team_name) . ' (' . number_format($harapan2Team->total_score, 0) . ')') : '-' }}
            </div>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- STAGE 1: PENYISIHAN (GRID 5 KOLOM + INPUT NILAI & WAKTU)              --}}
    {{-- ===================================================================== --}}
    @if($activeStage === 1)
        @php
            $orderedTeams = $teams->values();
            $totalTeamsCount = $orderedTeams->count();
            $teamsPerPage = 15;
            $teamPages = $orderedTeams->chunk($teamsPerPage);
            $totalTeamPages = max(1, $teamPages->count());
            $activeTeamIndex = $activeTeam ? $orderedTeams->search(fn ($t) => $t->id === $activeTeam->id) : 0;
            $initialTeamPage = $activeTeamIndex !== false ? ((int) floor($activeTeamIndex / $teamsPerPage)) + 1 : 1;
        @endphp

        <div class="p-3 space-y-3">
            <!-- Dokumentasi Foto Regu (Kamera Depan/Belakang + Mode HP Jadul) -->
            <div class="-mx-3 -mt-3">
                @include('jury.partials.camera-card', ['cameraTeam' => $activeTeam, 'cameraPhotos' => $activePhotos ?? collect()])
            </div>

            <!-- 5-Column Participant Selector Grid -->
            <div id="lct-teams-box" class="bg-slate-900 border border-emerald-600/40 rounded-2xl p-3" data-current-page="{{ $initialTeamPage }}" data-total-pages="{{ $totalTeamPages }}">
                <div class="flex items-center justify-between gap-2 mb-2.5">
                    <span class="text-[10px] font-extrabold text-slate-300 uppercase tracking-wider">PILIH NO. URUT (PENYISIHAN):</span>
                    <span class="text-[10px] font-extrabold text-emerald-400 bg-emerald-950/70 border border-emerald-500/40 px-2.5 py-0.5 rounded-full">
                        {{ $prelimScoredCount }} / {{ $totalTeamsCount }} DINILAI
                    </span>
                </div>

                @if($totalTeamsCount === 0)
                    <div class="text-xs text-slate-500 py-3 italic text-center">Belum ada regu terdaftar di LCT ini.</div>
                @else
                    @foreach($teamPages as $pageIdx => $pageTeams)
                        @php $pageNum = $pageIdx + 1; @endphp
                        <div class="lct-page-grid grid grid-cols-5 gap-2 {{ $pageNum !== $initialTeamPage ? 'hidden' : '' }}" data-lct-page="{{ $pageNum }}">
                            @foreach($pageTeams as $t)
                                @php
                                    $isActive = $activeTeam && $activeTeam->id === $t->id;
                                    $pScore = $prelimScores->get($t->id);
                                    $hasScore = $pScore !== null;
                                    $badgeNo = $t->order_number ?: (($pageIdx * $teamsPerPage) + $loop->iteration);
                                @endphp
                                <a href="{{ route('jury.scoring', ['category' => $category->id, 'stage' => 1, 'team_id' => $t->id]) }}"
                                    class="relative w-full min-h-[56px] px-1 py-2 rounded-xl flex flex-col items-center justify-center gap-1 transition active:scale-95
                                    {{ $isActive
                                        ? $orderBadge . ' ring-2 ring-white/90 shadow-lg'
                                        : ($hasScore
                                            ? 'bg-slate-800 text-white border border-emerald-500/60'
                                            : 'bg-slate-950/80 text-slate-300 border border-slate-700/80') }}">
                                    <span class="font-mono-num text-[13px] font-black leading-none">{{ $badgeNo }}</span>
                                    @if($isActive)
                                        <span class="text-[8.5px] font-extrabold px-1.5 py-0.5 rounded-full bg-black/25 leading-none">Menilai</span>
                                    @elseif($hasScore)
                                        <span class="font-mono-num text-[10px] font-extrabold text-emerald-300 leading-none">{{ number_format((float) $pScore->final_score, 0) }}</span>
                                    @else
                                        <span class="text-[9px] text-slate-500 leading-none">Belum</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    @endforeach

                    @if($totalTeamPages > 1)
                        <div class="mt-2.5 pt-2 border-t border-slate-800 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5">
                                @for($p = 1; $p <= $totalTeamPages; $p++)
                                    @php
                                        $rStart = (($p - 1) * $teamsPerPage) + 1;
                                        $rEnd = min($p * $teamsPerPage, $totalTeamsCount);
                                    @endphp
                                    <button type="button" onclick="goToLctPage({{ $p }})" data-lct-page-btn="{{ $p }}"
                                        class="px-2.5 h-7 rounded-lg border text-[11px] font-extrabold {{ $p === $initialTeamPage ? 'bg-emerald-600 text-white border-emerald-400' : 'bg-slate-800 text-slate-300 border-slate-700' }}">
                                        {{ $rStart }}–{{ $rEnd }}
                                    </button>
                                @endfor
                            </div>
                            <span id="lct-page-indicator" class="text-[10px] font-bold text-slate-400">Hal {{ $initialTeamPage }} / {{ $totalTeamPages }}</span>
                        </div>
                    @endif
                @endif
            </div>

            @if($activeTeam)
                <!-- Stage 1 Scoring Form -->
                <form action="{{ route('jury.lct.save-prelim', ['category' => $category->id, 'team' => $activeTeam->id]) }}" method="POST" class="bg-slate-900 border border-slate-800 rounded-2xl p-3.5 space-y-3.5">
                    @csrf
                    <div class="border-b border-slate-800 pb-2.5">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded-lg font-mono-num text-xs font-black {{ $orderBadge }}">
                                {{ $activeTeam->order_number ?: '-' }}
                            </span>
                            <div class="font-black text-xs text-white uppercase truncate">
                                {{ $activeTeam->school_name ?: $activeTeam->team_name }}
                            </div>
                        </div>
                        <div class="text-[10.5px] text-slate-400 mt-1">
                            {{ $activeTeam->team_name }} &bull; Input Nilai &amp; Waktu Penyisihan (Pemecah Seri)
                        </div>
                    </div>

                    <!-- Nilai Penyisihan -->
                    <div class="space-y-1.5">
                        <label for="lct-prelim-score" class="block text-[11px] font-extrabold text-emerald-400 uppercase tracking-wider">
                            Nilai Penyisihan
                        </label>
                        <input type="number" step="0.1" min="0" max="2500" inputmode="decimal" required
                            id="lct-prelim-score" name="prelim_score"
                            value="{{ old('prelim_score', $activePrelimScore ? (float) $activePrelimScore->final_score : '') }}"
                            placeholder="Contoh: 95"
                            class="input-lct-lg w-full h-14 text-center font-mono-num font-black bg-slate-950 text-white border-2 border-emerald-600/60 rounded-xl focus:outline-none focus:border-emerald-400">
                    </div>

                    <!-- Waktu Tempuh dengan Panah Besar -->
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-extrabold text-slate-300 uppercase tracking-wider">Waktu Tempuh (Opsional)</span>
                            <span class="text-[10px] text-slate-400 font-bold">Menit : Detik</span>
                        </div>
                        <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2">
                            <div class="flex flex-col items-center gap-1">
                                <div class="w-full h-14 flex items-stretch bg-slate-950 border-2 border-slate-700 rounded-xl overflow-hidden focus-within:border-emerald-400">
                                    <input type="number" id="lct-min" name="minutes" inputmode="numeric" min="0" max="180" value="{{ $recordedMinutes }}"
                                        class="input-lct-lg no-native-spinner flex-1 min-w-0 h-full text-center font-mono-num font-black bg-transparent text-white focus:outline-none">
                                    <div class="w-10 shrink-0 flex flex-col border-l border-slate-700 bg-slate-800/90">
                                        <button type="button" onclick="stepLctTime('lct-min', 1)" class="flex-1 flex items-center justify-center text-slate-100 border-b border-slate-700 active:bg-emerald-600">
                                            <i class="fa-solid fa-chevron-up text-xs"></i>
                                        </button>
                                        <button type="button" onclick="stepLctTime('lct-min', -1)" class="flex-1 flex items-center justify-center text-slate-100 active:bg-emerald-600">
                                            <i class="fa-solid fa-chevron-down text-xs"></i>
                                        </button>
                                    </div>
                                </div>
                                <span class="text-[10px] font-bold text-slate-400 uppercase">Menit</span>
                            </div>
                            <span class="text-2xl font-mono-num font-black text-slate-400 pb-4">:</span>
                            <div class="flex flex-col items-center gap-1">
                                <div class="w-full h-14 flex items-stretch bg-slate-950 border-2 border-slate-700 rounded-xl overflow-hidden focus-within:border-emerald-400">
                                    <input type="number" id="lct-sec" name="seconds" inputmode="numeric" min="0" max="59" value="{{ $recordedSeconds }}"
                                        class="input-lct-lg no-native-spinner flex-1 min-w-0 h-full text-center font-mono-num font-black bg-transparent text-white focus:outline-none">
                                    <div class="w-10 shrink-0 flex flex-col border-l border-slate-700 bg-slate-800/90">
                                        <button type="button" onclick="stepLctTime('lct-sec', 1)" class="flex-1 flex items-center justify-center text-slate-100 border-b border-slate-700 active:bg-emerald-600">
                                            <i class="fa-solid fa-chevron-up text-xs"></i>
                                        </button>
                                        <button type="button" onclick="stepLctTime('lct-sec', -1)" class="flex-1 flex items-center justify-center text-slate-100 active:bg-emerald-600">
                                            <i class="fa-solid fa-chevron-down text-xs"></i>
                                        </button>
                                    </div>
                                </div>
                                <span class="text-[10px] font-bold text-slate-400 uppercase">Detik</span>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="w-full py-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-black text-xs shadow-md active:scale-[0.99] transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Simpan Nilai Penyisihan &amp; Lanjut Regu Berikutnya</span>
                    </button>
                </form>

                <!-- Manual Unlock Stage 2 Card when >= 3 teams scored -->
                @if($prelimScoredCount >= 3)
                    <form action="{{ route('jury.lct.unlock-stage2', $category->id) }}" method="POST" class="bg-emerald-950/60 border border-emerald-500/40 rounded-2xl p-3 space-y-2">
                        @csrf
                        <div class="text-[11px] font-bold text-emerald-300">
                            <i class="fa-solid fa-diagram-project mr-1"></i>
                            {{ $prelimScoredCount }} dari {{ $totalTeamsCount }} peserta Penyisihan telah dinilai. Top 9 siap dibagi otomatis ke 3 Termin (anti-bentrok satu sekolah).
                        </div>
                        <button type="submit" class="w-full py-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-black text-xs shadow active:scale-[0.99] transition">
                            Sahkan Tahap 1 &amp; Buka Grid Tahap 2 (Semi-Final) &rarr;
                        </button>
                    </form>
                @endif
            @endif
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- STAGE 2: SEMI-FINAL (3 TERMIN: AMPLOP + REBUTAN + BALON)              --}}
    {{-- ===================================================================== --}}
    @if($activeStage === 2)
        <div class="p-3 space-y-3">
            <!-- Termin Tabs -->
            <div class="grid grid-cols-3 gap-1.5">
                @foreach([1, 2, 3] as $tNum)
                    @php
                        $isCurrT = $activeTermin === $tNum;
                        $isDoneT = $terminCompleted[$tNum] ?? false;
                    @endphp
                    <a href="{{ route('jury.scoring', ['category' => $category->id, 'stage' => 2, 'termin' => $tNum]) }}"
                        class="py-2.5 px-2 rounded-xl border text-center text-[11px] font-extrabold transition
                        {{ $isCurrT
                            ? 'bg-indigo-600 text-white border-indigo-400 shadow'
                            : ($isDoneT
                                ? 'bg-emerald-950/60 text-emerald-300 border-emerald-500/40'
                                : 'bg-slate-900 text-slate-400 border-slate-800') }}">
                        Termin {{ $tNum }} {{ $isDoneT ? '(OK)' : '' }}
                    </a>
                @endforeach
            </div>

            @php $currentTerminTeams = $terminTeams[$activeTermin] ?? collect(); @endphp

            <form action="{{ route('jury.lct.save-semifinal', $category->id) }}" method="POST" class="space-y-3">
                @csrf
                <input type="hidden" name="termin" value="{{ $activeTermin }}">

                @forelse($currentTerminTeams as $t)
                    @php
                        $isTerminLeader = ($t->termin_rank ?? 99) === 1 && $t->total_score > 0;
                    @endphp
                    <div class="bg-slate-900 rounded-2xl p-3 border-2 {{ $isTerminLeader ? 'border-yellow-400' : 'border-slate-800' }} space-y-2.5" data-lct-team-card="{{ $t->id }}">
                        <div class="flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-xs font-black text-white uppercase truncate">{{ $t->school_name ?: $t->team_name }}</div>
                                <div class="text-[10px] text-slate-400">{{ $t->order_number }} &bull; {{ $t->team_name }}</div>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[9.5px] font-black uppercase shrink-0 {{ $isTerminLeader ? 'bg-yellow-400 text-slate-950' : 'bg-slate-800 text-slate-300' }}">
                                {{ $isTerminLeader ? 'Lolos Final' : 'Termin ' . $activeTermin }}
                            </span>
                        </div>

                        <div class="grid grid-cols-4 gap-1.5 items-end">
                            <div>
                                <label class="block text-[9px] font-bold text-slate-400 uppercase mb-1">Amplop</label>
                                <input type="number" step="1" inputmode="numeric" name="semi_amplop[{{ $t->id }}]" value="{{ $t->soal_amplop }}"
                                    oninput="recalcLctCard({{ $t->id }})"
                                    class="lct-comp-{{ $t->id }} input-lct-md w-full h-11 text-center font-mono-num font-black bg-slate-950 text-white border border-slate-700 rounded-xl focus:outline-none focus:border-indigo-400">
                            </div>
                            <div>
                                <label class="block text-[9px] font-bold text-slate-400 uppercase mb-1">Rebutan</label>
                                <input type="number" step="1" inputmode="numeric" name="semi_rebutan[{{ $t->id }}]" value="{{ $t->rebutan }}"
                                    oninput="recalcLctCard({{ $t->id }})"
                                    class="lct-comp-{{ $t->id }} input-lct-md w-full h-11 text-center font-mono-num font-black bg-slate-950 text-white border border-slate-700 rounded-xl focus:outline-none focus:border-indigo-400">
                            </div>
                            <div>
                                <label class="block text-[9px] font-bold text-slate-400 uppercase mb-1">Balon</label>
                                <input type="number" step="1" inputmode="numeric" name="semi_balon[{{ $t->id }}]" value="{{ $t->balon }}"
                                    oninput="recalcLctCard({{ $t->id }})"
                                    class="lct-comp-{{ $t->id }} input-lct-md w-full h-11 text-center font-mono-num font-black bg-slate-950 text-white border border-slate-700 rounded-xl focus:outline-none focus:border-indigo-400">
                            </div>
                            <div>
                                <label class="block text-[9px] font-extrabold text-indigo-400 uppercase mb-1 text-center">Total</label>
                                <div id="lct-total-{{ $t->id }}" class="h-11 rounded-xl bg-indigo-950/90 border border-indigo-500/50 flex items-center justify-center font-mono-num font-black text-base text-yellow-300">
                                    {{ number_format($t->total_score, 0) }}
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="bg-slate-900 rounded-2xl p-5 text-center text-xs text-slate-400 border border-slate-800">
                        Belum ada regu pada Termin {{ $activeTermin }}.
                    </div>
                @endforelse

                <!-- Live Harapan 1 & 2 Box -->
                <div class="bg-blue-950/50 border border-blue-500/40 rounded-2xl p-3 space-y-1">
                    <div class="text-[10px] font-extrabold text-cyan-300 uppercase tracking-wider">
                        Non-Finalis Tertinggi (Otomatis Juara Harapan):
                    </div>
                    <div class="text-xs text-slate-200 font-bold">
                        &bull; Harapan 1 (+6 pt): {{ $harapan1Team ? (($harapan1Team->registration?->school_name ?: $harapan1Team->team_name) . ' (' . number_format($harapan1Team->total_score, 0) . ')') : 'Menunggu nilai termin' }}
                    </div>
                    <div class="text-xs text-slate-200 font-bold">
                        &bull; Harapan 2 (+4 pt): {{ $harapan2Team ? (($harapan2Team->registration?->school_name ?: $harapan2Team->team_name) . ' (' . number_format($harapan2Team->total_score, 0) . ')') : 'Menunggu nilai termin' }}
                    </div>
                </div>

                @if($currentTerminTeams->isNotEmpty())
                    <button type="submit" class="w-full py-3.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-black text-xs shadow-md active:scale-[0.99] transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Simpan Termin {{ $activeTermin }} (Otomatis Buka Tahap 3 jika Semua Selesai)</span>
                    </button>
                @endif
            </form>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- STAGE 3: GRAND FINAL (3 MEJA FINALIS -> JUARA 1, 2, 3)                --}}
    {{-- ===================================================================== --}}
    @if($activeStage === 3)
        <div class="p-3 space-y-3">
            <form action="{{ route('jury.lct.save-final', $category->id) }}" method="POST" class="space-y-3">
                @csrf

                @foreach($finalGrandTeams as $idx => $fTeam)
                    @php
                        $rk = $fTeam->grand_rank;
                        $cardBorder = match ($rk) {
                            1 => 'border-yellow-400',
                            2 => 'border-blue-500',
                            3 => 'border-emerald-500',
                            default => 'border-slate-700',
                        };
                        $rankBadge = match ($rk) {
                            1 => 'bg-yellow-400 text-slate-950 animate-pulse',
                            2 => 'bg-blue-600 text-white animate-pulse',
                            3 => 'bg-emerald-600 text-white animate-pulse',
                            default => 'bg-slate-800 text-slate-300',
                        };
                        $rankLabel = match ($rk) {
                            1 => 'Juara 1 (+12 pt)',
                            2 => 'Juara 2 (+10 pt)',
                            3 => 'Juara 3 (+8 pt)',
                            default => 'Meja ' . ($idx + 1),
                        };
                    @endphp
                    <div class="bg-slate-900 rounded-2xl p-3 border-2 {{ $cardBorder }} space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-[10px] font-bold text-amber-400 uppercase">Meja {{ $idx + 1 }} &bull; Juara Termin {{ $fTeam->termin ?? ($idx + 1) }}</div>
                                <div class="text-xs font-black text-white uppercase truncate">{{ $fTeam->school_name ?: $fTeam->team_name }}</div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase shrink-0 {{ $rankBadge }}">
                                {{ $rankLabel }}
                            </span>
                        </div>

                        <div class="grid grid-cols-4 gap-1.5 items-end">
                            <div>
                                <label class="block text-[9px] font-bold text-slate-400 uppercase mb-1">Amplop</label>
                                <input type="number" step="1" inputmode="numeric" name="final_amplop[{{ $fTeam->id }}]" value="{{ $fTeam->soal_amplop }}"
                                    oninput="recalcLctCard({{ $fTeam->id }})"
                                    class="lct-comp-{{ $fTeam->id }} input-lct-md w-full h-11 text-center font-mono-num font-black bg-slate-950 text-white border border-slate-700 rounded-xl focus:outline-none focus:border-amber-400">
                            </div>
                            <div>
                                <label class="block text-[9px] font-bold text-slate-400 uppercase mb-1">Rebut Tkt</label>
                                <input type="number" step="1" inputmode="numeric" name="final_rebutan[{{ $fTeam->id }}]" value="{{ $fTeam->rebutan_bertingkat }}"
                                    oninput="recalcLctCard({{ $fTeam->id }})"
                                    class="lct-comp-{{ $fTeam->id }} input-lct-md w-full h-11 text-center font-mono-num font-black bg-slate-950 text-white border border-slate-700 rounded-xl focus:outline-none focus:border-amber-400">
                            </div>
                            <div>
                                <label class="block text-[9px] font-bold text-slate-400 uppercase mb-1">Taruh Nilai</label>
                                <input type="number" step="1" inputmode="numeric" name="final_taruh[{{ $fTeam->id }}]" value="{{ $fTeam->taruh_nilai }}"
                                    oninput="recalcLctCard({{ $fTeam->id }})"
                                    class="lct-comp-{{ $fTeam->id }} input-lct-md w-full h-11 text-center font-mono-num font-black bg-slate-950 text-white border border-slate-700 rounded-xl focus:outline-none focus:border-amber-400">
                            </div>
                            <div>
                                <label class="block text-[9px] font-extrabold text-amber-400 uppercase mb-1 text-center">Total</label>
                                <div id="lct-total-{{ $fTeam->id }}" class="h-11 rounded-xl bg-slate-950 border-2 {{ $cardBorder }} flex items-center justify-center font-mono-num font-black text-base text-white">
                                    {{ number_format($fTeam->total_score, 0) }}
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach

                <!-- Official Summary Box -->
                <div class="bg-slate-900 border border-emerald-500/40 rounded-2xl p-3 space-y-1.5">
                    <div class="text-[10px] font-extrabold text-emerald-400 uppercase tracking-wider">
                        Sinkron Otomatis ke Klasemen Juara Umum:
                    </div>
                    <div class="text-[11px] text-slate-300 space-y-1">
                        <div>&bull; <strong>Juara 1–3</strong> dari hasil Grand Final di atas.</div>
                        <div>&bull; <strong>Harapan 1 (+6 pt):</strong> {{ $harapan1Team ? (($harapan1Team->registration?->school_name ?: $harapan1Team->team_name) . ' (' . number_format($harapan1Team->total_score, 0) . ' Poin)') : '-' }}</div>
                        <div>&bull; <strong>Harapan 2 (+4 pt):</strong> {{ $harapan2Team ? (($harapan2Team->registration?->school_name ?: $harapan2Team->team_name) . ' (' . number_format($harapan2Team->total_score, 0) . ' Poin)') : '-' }}</div>
                    </div>
                </div>

                <button type="submit" class="w-full py-3.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-black text-xs shadow-md active:scale-[0.99] transition flex items-center justify-center gap-2">
                    <i class="fa-solid fa-trophy"></i>
                    <span>Simpan &amp; Sahkan Juara 1 – Harapan 2 ke Klasemen</span>
                </button>
            </form>
        </div>
    @endif

</div>

@include('jury.partials.camera-modal-and-scripts', ['cameraTeam' => $activeTeam])
@endsection

@push('scripts')
<script>
    function stepLctTime(id, delta) {
        const input = document.getElementById(id);
        if (!input) return;
        const min = parseInt(input.min || '0', 10);
        const max = parseInt(input.max || '59', 10);
        const curr = parseInt(input.value, 10) || 0;
        const next = Math.max(min, Math.min(max, curr + delta));
        input.value = String(next).padStart(2, '0');
    }

    function recalcLctCard(teamId) {
        let total = 0;
        document.querySelectorAll('.lct-comp-' + teamId).forEach(el => {
            total += parseFloat(el.value) || 0;
        });
        const badge = document.getElementById('lct-total-' + teamId);
        if (badge) {
            badge.textContent = Math.round(total);
        }
    }

    function goToLctPage(targetPage) {
        const box = document.getElementById('lct-teams-box');
        if (!box) return;
        const total = parseInt(box.dataset.totalPages || '1', 10);
        const page = Math.max(1, Math.min(total, targetPage));
        box.dataset.currentPage = String(page);

        box.querySelectorAll('.lct-page-grid').forEach(g => {
            g.classList.toggle('hidden', parseInt(g.dataset.lctPage || '1', 10) !== page);
        });
        box.querySelectorAll('[data-lct-page-btn]').forEach(btn => {
            const active = parseInt(btn.dataset.lctPageBtn || '1', 10) === page;
            btn.className = active
                ? 'px-2.5 h-7 rounded-lg border text-[11px] font-extrabold bg-emerald-600 text-white border-emerald-400'
                : 'px-2.5 h-7 rounded-lg border text-[11px] font-extrabold bg-slate-800 text-slate-300 border-slate-700';
        });
        const ind = document.getElementById('lct-page-indicator');
        if (ind) ind.textContent = 'Hal ' + page + ' / ' + total;
    }
</script>
@endpush
