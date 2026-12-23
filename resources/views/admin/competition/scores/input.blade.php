@extends('layouts.admin')

@section('title', 'Input Nilai: ' . $category->display_name)
@section('page_title', 'Lembar Penilaian Juri: ' . $category->display_name)

@section('top_actions')
    <a href="{{ route('admin.competition-scores.index', ['level' => $category->level]) }}" class="px-4 py-2 bg-slate-100 text-slate-600 font-bold text-xs rounded-xl hover:bg-slate-200 transition">
        &larr; Kembali ke Cabang
    </a>
    @php
        $isGridPP = in_array($category->level, ['Mula', 'Madya', 'Wira']) && (str_contains(strtolower($category->name), 'pertolongan pertama') || str_starts_with($category->code ?? '', 'LPP'));
        $isGridPRS = str_contains(strtolower($category->name), 'pendidikan remaja sebaya') || str_contains(strtolower($category->name), 'prs') || str_starts_with($category->code ?? '', 'PRS');
        $isGridMewarnai = str_contains(strtolower($category->name), 'mewarnai') || str_starts_with($category->code ?? '', 'MEWARNAI');
        $isGridLKTR = str_contains(strtolower($category->name), 'tandu') || str_contains(strtolower($category->name), 'lktr') || str_starts_with($category->code ?? '', 'LKTR');
    @endphp
    @if($isGridPP)
        <a href="{{ route('admin.competition-scores.grid', $category->id) }}" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-xl font-bold text-xs transition flex items-center gap-1.5 shadow-sm">
            <i class="fa-solid fa-table-cells"></i> Input via Grid Nilai
        </a>
    @elseif($isGridLKTR)
        <a href="{{ route('admin.competition-scores.grid', $category->id) }}" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-xl font-bold text-xs transition flex items-center gap-1.5 shadow-sm">
            <i class="fa-solid fa-bed"></i> Input via Grid Nilai LKTR
        </a>
    @elseif($isGridPRS)
        <a href="{{ route('admin.competition-scores.grid', $category->id) }}" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-xl font-bold text-xs transition flex items-center gap-1.5 shadow-sm">
            <i class="fa-solid fa-heart-pulse"></i> Input via Grid Nilai PRS
        </a>
    @elseif($isGridMewarnai)
        <a href="{{ route('admin.competition-scores.grid', $category->id) }}" class="bg-pink-600 hover:bg-pink-700 text-white px-4 py-2 rounded-xl font-bold text-xs transition flex items-center gap-1.5 shadow-sm">
            <i class="fa-solid fa-palette"></i> Input via Grid Nilai Mewarnai
        </a>
    @endif
    <a href="{{ route('lomba.scoreboard', ['level' => $category->level, 'category_id' => $category->id]) }}" target="_blank" class="bg-slate-800 hover:bg-slate-900 text-white px-4 py-2 rounded-xl font-bold text-xs transition flex items-center gap-1.5">
        <i class="fa-solid fa-tv"></i> Papan Skor Publik
    </a>
    <a href="{{ route('admin.competition-scores.export-excel', ['category' => $category->id, 'round' => $round]) }}" class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-xl font-bold text-xs transition flex items-center gap-1.5 shadow-sm">
        <i class="fa-solid fa-file-excel"></i> Export Excel (.xlsx)
    </a>
@endsection

@section('content')
<div class="space-y-6">

    <!-- Category Header Card -->
    <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 flex flex-col md:flex-row justify-between md:items-center gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="font-mono text-sm sm:text-base font-black text-slate-900 bg-slate-100 border-2 border-slate-300 px-3 py-1 rounded-xl shadow-xs uppercase tracking-wider">{{ $category->code ?? 'LOMBA' }}</span>
                <span class="text-xs sm:text-sm font-bold text-slate-500">PMR {{ $category->level }}</span>
                @if($category->gender_category === 'Putra')
                    <span class="text-xs font-black text-blue-700 bg-blue-50 border border-blue-200 px-2.5 py-0.5 rounded-md inline-flex items-center gap-1">
                        <i class="fa-solid fa-mars text-blue-600"></i> Kategori Putra
                    </span>
                @elseif($category->gender_category === 'Putri')
                    <span class="text-xs font-black text-rose-700 bg-rose-50 border border-rose-200 px-2.5 py-0.5 rounded-md inline-flex items-center gap-1">
                        <i class="fa-solid fa-venus text-rose-600"></i> Kategori Putri
                    </span>
                @else
                    <span class="text-xs font-bold text-slate-600 bg-slate-100 border border-slate-200 px-2.5 py-0.5 rounded-md inline-flex items-center gap-1">
                        <i class="fa-solid fa-users text-slate-500"></i> Kategori Umum
                    </span>
                @endif
            </div>
            <h2 class="text-2xl font-black text-slate-900 mt-1">{{ $category->name }} ({{ $category->gender_category }})</h2>
            <div class="text-xs text-slate-500 mt-0.5">
                Model Penilaian: <strong>{{ match($category->scoring_type) {
                    'practical_time' => 'Nilai Praktik & Waktu Praktik',
                    'written_time' => 'Nilai Tertulis & Waktu Tertulis',
                    'written_practical_time' => 'Nilai Tertulis & Praktik',
                    'standard_time' => 'Nilai Teknis & Waktu',
                    'tandu_standard_time' => 'Ketangkasan Tandu Reguler (Waktu)',
                    'bracket_quiz' => 'Cepat Tepat / Cerdas Cermat',
                    'multi_criteria' => 'Rubrik Kriteria Jamak',
                    'social_engagement' => 'Engagement Media Sosial',
                    default => ucwords(str_replace('_', ' ', $category->scoring_type))
                } }}</strong> &bull; Total Peserta Terverifikasi: <strong>{{ $teams->count() }} Tim</strong>
            </div>

            <!-- Dewan Juri Bertugas (Penugasan Resmi Sesuai Mapping) -->
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center gap-2 flex-wrap">
                <span class="text-xs font-bold text-slate-600 flex items-center gap-1.5">
                    <i class="fa-solid fa-gavel text-amber-500"></i> Dewan Juri Penilai:
                </span>
                @forelse($category->assignedJuries as $jury)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-amber-50 text-amber-900 border border-amber-200 text-xs font-bold shadow-2xs">
                        <i class="fa-solid fa-user-check text-amber-600 text-[10px]"></i> {{ $jury->name }}
                        <span class="text-[10px] text-amber-600 font-mono">({{ $jury->username }})</span>
                    </span>
                @empty
                    <span class="text-xs text-rose-500 font-semibold italic bg-rose-50 px-2.5 py-0.5 rounded-lg border border-rose-200">
                        <i class="fa-solid fa-triangle-exclamation"></i> Belum ada juri yang dipetakan untuk cabang lomba ini.
                    </span>
                    <a href="{{ route('admin.competition-juries.index', ['event_id' => $category->competition_event_id]) }}" class="text-xs text-blue-600 font-bold hover:underline flex items-center gap-1">
                        <i class="fa-solid fa-user-plus"></i> Petakan Juri Sekarang &rarr;
                    </a>
                @endforelse
            </div>
        </div>

        <!-- Quick Actions: Reset Form, Reset DB, Add OTS -->
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="clearAllFormInputs()" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs px-3.5 py-2.5 rounded-xl transition flex items-center gap-1.5 shadow-sm" title="Kosongkan seluruh isian form di layar">
                <i class="fa-solid fa-arrows-rotate text-blue-600"></i> Kosongkan Form
            </button>
            <button type="button" onclick="confirmResetDatabase()" class="bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold text-xs px-3.5 py-2.5 rounded-xl transition flex items-center gap-1.5 shadow-sm" title="Hapus semua nilai cabang lomba ini yang tersimpan di database">
                <i class="fa-solid fa-trash-can text-rose-600"></i> Reset Database
            </button>
            <button type="button" onclick="document.getElementById('quick-add-modal').classList.remove('hidden')" class="bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs px-4 py-2.5 rounded-xl transition flex items-center gap-1.5 shadow-sm">
                <i class="fa-solid fa-plus"></i> Tambah Tim
            </button>
        </div>
    </div>

    <!-- Hidden Form for Resetting Database Scores -->
    <form id="reset-database-form" action="{{ route('admin.competition-scores.reset', $category->id) }}" method="POST" class="hidden">
        @csrf
        <input type="hidden" name="round_name" value="{{ $round }}">
    </form>

    <!-- Hidden Form for Deleting a Team from Score Sheet -->
    <form id="delete-team-form" action="" method="POST" class="hidden">
        @csrf
        @method('DELETE')
    </form>

    <!-- Quick Add Modal (Populated from Verified Registrations) -->
    <div id="quick-add-modal" class="hidden bg-slate-900/60 fixed inset-0 z-50 flex items-center justify-center p-4 backdrop-blur-xs">
        <div class="bg-white rounded-2xl max-w-xl w-full shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]">
            <!-- Modal Header -->
            <div class="p-5 bg-slate-900 text-white flex items-center justify-between">
                <div>
                    <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-emerald-500 text-slate-950">
                        PMR {{ $category->level }} &bull; {{ $category->gender_category }}
                    </span>
                    <h3 class="font-black text-base text-white mt-1">Tambah Tim ke Lembar Penilaian</h3>
                    <p class="text-xs text-slate-400">{{ $category->name }}</p>
                </div>
                <button type="button" onclick="document.getElementById('quick-add-modal').classList.add('hidden')" class="text-slate-400 hover:text-white p-1">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- Modal Tab Selector -->
            <div class="flex border-b border-slate-200 bg-slate-50 px-5 pt-3 gap-3">
                <button type="button" onclick="switchAddTab('verified')" id="tab-btn-verified" class="pb-2.5 text-xs font-black border-b-2 border-red-600 text-red-600 transition flex items-center gap-1.5">
                    <i class="fa-solid fa-clipboard-check"></i> Dari Daftar Terverifikasi
                </button>
                <button type="button" onclick="switchAddTab('ots')" id="tab-btn-ots" class="pb-2.5 text-xs font-bold border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition flex items-center gap-1.5">
                    <i class="fa-solid fa-user-plus"></i> Input Manual (OTS)
                </button>
            </div>

            <!-- Modal Body -->
            <div class="p-6 overflow-y-auto flex-grow space-y-4">
                <!-- Section 1: Verified Schools (Default) -->
                <div id="section-verified" class="space-y-4">
                    <form action="{{ route('admin.competition-scores.quick-add-team', $category->id) }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">
                                Pilih Sekolah / Kontingen Terverifikasi <span class="text-red-500">*</span>
                            </label>
                            <select name="registration_id" required class="w-full text-xs p-3 bg-slate-50 border border-slate-300 rounded-xl font-bold text-slate-900 focus:bg-white focus:outline-none focus:border-red-500">
                                <option value="">-- Pilih Kontingen Sekolah Terverifikasi --</option>
                                @foreach($availableRegistrations as $reg)
                                    @php
                                        $enrolledCount = $reg->teams->count();
                                    @endphp
                                    <option value="{{ $reg->id }}">
                                        {{ $reg->school_name }} ({{ $reg->registration_code }}) - {{ $enrolledCount > 0 ? "Sudah ada {$enrolledCount} regu di cabang ini" : 'Belum ada regu di cabang ini' }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-[11px] text-slate-400 mt-1">
                                *Menampilkan seluruh sekolah tingkat <strong>PMR {{ $category->level }}</strong> yang telah diverifikasi oleh panitia.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Label / Nama Regu</label>
                                <input type="text" id="verified_team_label" name="team_label" placeholder="Contoh: Regu A / Regu Putra 1" class="w-full text-xs p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:outline-none focus:border-red-500">
                                <div class="flex items-center gap-1 mt-1.5 flex-wrap">
                                    <button type="button" onclick="setLabel('Regu A')" class="text-[10px] bg-slate-100 hover:bg-slate-200 px-2 py-0.5 rounded border border-slate-200 font-semibold text-slate-600">Regu A</button>
                                    <button type="button" onclick="setLabel('Regu B')" class="text-[10px] bg-slate-100 hover:bg-slate-200 px-2 py-0.5 rounded border border-slate-200 font-semibold text-slate-600">Regu B</button>
                                    <button type="button" onclick="setLabel('Regu Putra 1')" class="text-[10px] bg-slate-100 hover:bg-slate-200 px-2 py-0.5 rounded border border-slate-200 font-semibold text-slate-600">Putra 1</button>
                                    <button type="button" onclick="setLabel('Regu Putri 1')" class="text-[10px] bg-slate-100 hover:bg-slate-200 px-2 py-0.5 rounded border border-slate-200 font-semibold text-slate-600">Putri 1</button>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">No. Urut Peserta</label>
                                <input type="text" name="order_number" value="{{ $nextOrderNumber }}" placeholder="{{ $nextOrderNumber }}" class="w-full text-xs p-2.5 bg-slate-50 border border-slate-300 rounded-xl font-mono font-bold focus:bg-white focus:outline-none focus:border-red-500">
                                <p class="text-[10px] text-slate-400 mt-1">Otomatis urutan berikutnya.</p>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                            <button type="button" onclick="document.getElementById('quick-add-modal').classList.add('hidden')" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition">Batal</button>
                            <button type="submit" class="px-5 py-2.5 bg-red-600 hover:bg-red-700 text-white font-extrabold text-xs rounded-xl shadow-md shadow-red-950/20 transition flex items-center gap-1.5">
                                <i class="fa-solid fa-plus"></i> Tambahkan ke Lembar Skor
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Section 2: Manual OTS (Hidden by default) -->
                <div id="section-ots" class="hidden space-y-4">
                    <form action="{{ route('admin.competition-scores.quick-add-team', $category->id) }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Nama Sekolah / Kontingen (OTS) <span class="text-red-500">*</span></label>
                            <input type="text" name="school_name" required placeholder="Contoh: SMPN 2 CIAWI" class="w-full text-xs p-2.5 bg-slate-50 border border-slate-300 rounded-xl uppercase font-semibold focus:bg-white focus:outline-none focus:border-red-500">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Label Regu</label>
                                <input type="text" name="team_label" placeholder="Contoh: Regu A" class="w-full text-xs p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:outline-none focus:border-red-500">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">No. Urut Peserta</label>
                                <input type="text" name="order_number" value="{{ $nextOrderNumber }}" class="w-full text-xs p-2.5 bg-slate-50 border border-slate-300 rounded-xl font-mono font-bold focus:bg-white focus:outline-none focus:border-red-500">
                            </div>
                        </div>
                        <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                            <button type="button" onclick="document.getElementById('quick-add-modal').classList.add('hidden')" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition">Batal</button>
                            <button type="submit" class="px-5 py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-extrabold text-xs rounded-xl transition flex items-center gap-1.5">
                                <i class="fa-solid fa-plus"></i> Tambah Tim OTS
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Round Selector if category has multiple rounds -->
    @if($category->has_rounds)
        <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 flex items-center gap-3">
            <span class="text-xs font-bold text-slate-500 uppercase">Pilih Babak Lomba:</span>
            <div class="flex flex-wrap gap-2">
                @foreach(['Babak 1 - Penyisihan', 'Babak 2 - Semi Final', 'Babak 3 - Final'] as $rName)
                    <a href="{{ route('admin.competition-scores.input', ['category' => $category->id, 'round' => $rName]) }}" class="px-4 py-1.5 rounded-xl text-xs font-bold transition {{ $round == $rName ? 'bg-red-600 text-white shadow' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        {{ $rName }}
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    @php 
        $isTandu = str_contains(strtolower($category->name), 'tandu') || str_starts_with($category->code ?? '', 'LKTR') || $category->scoring_type === 'tandu_standard_time';
        $isPertolonganPertama = $category->scoring_type === 'practical_time' || str_contains(strtolower($category->name), 'pertolongan pertama') || str_starts_with($category->code ?? '', 'LPP');
        $isOlimpiade = $category->scoring_type === 'written_time' || str_contains(strtolower($category->name), 'olimpiade') || str_starts_with($category->code ?? '', 'OLIM');
        $isPRS = str_contains(strtolower($category->name), 'pendidikan remaja sebaya') || str_contains(strtolower($category->name), 'prs') || str_starts_with($category->code ?? '', 'PRS');
        $isLKCT = str_contains(strtolower($category->name), 'cuci tangan') || str_contains(strtolower($category->name), 'lkct') || str_starts_with(strtoupper($category->code ?? ''), 'LKCT');
    @endphp

    @if($isLKCT)
        <div class="bg-gradient-to-r from-cyan-900 to-slate-900 text-white p-4 rounded-2xl shadow-sm border border-cyan-700/40 flex flex-col md:flex-row items-start md:items-center justify-between gap-3">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider bg-cyan-500 text-slate-950">
                        <i class="fa-solid fa-hands-bubbles mr-1"></i> Format Resmi Juknis LKCT (5 Kriteria)
                    </span>
                    <span class="text-xs font-bold text-cyan-200">Total Maksimal 100 Poin &bull; Batas Waktu Tampil 03:00 Menit</span>
                </div>
                <p class="text-[11px] text-slate-300">
                    Langkah Cuci Tangan (<strong>35</strong>) + Koreografi (<strong>20</strong>) + Kekompakan (<strong>15</strong>) + Ekspresi (<strong>10</strong>) + Kostum (<strong>20</strong>). Jika nilai seri, ditentukan kepatuhan batas waktu 3 menit.
                </p>
            </div>
        </div>
    @endif

    @if($isTandu)
        <!-- Tandu Scoring Formula Info Banner -->
        <div class="bg-gradient-to-r from-red-900 to-slate-900 text-white p-5 rounded-2xl shadow-sm border border-red-800/40 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider bg-red-600 text-white">
                        <i class="fa-solid fa-calculator mr-1"></i> Rumus Excel Resmi
                    </span>
                    <span class="text-xs font-bold text-red-200">Sistem Penilaian Ketangkasan Tandu Reguler</span>
                </div>
                <div class="font-mono text-sm font-bold text-amber-300">
                    Total = Nilai Teknis + [300 - Penalti Keterlambatan]
                </div>
                <p class="text-xs text-slate-300">
                    Batas Waktu Standar: <strong class="text-white">06:55 (415 detik)</strong> &bull; Denda Keterlambatan: <strong class="text-amber-300">10 Poin per kelipatan 15 detik</strong> (dibulatkan ke atas).
                </p>
            </div>
            <div class="bg-white/10 backdrop-blur-md px-4 py-2.5 rounded-xl border border-white/10 text-xs text-slate-200 text-left md:text-right shrink-0 font-medium">
                <div>Bonus Waktu Maks: <strong class="text-emerald-400 font-bold">+300 Poin</strong></div>
                <div class="text-[11px] text-slate-400 mt-0.5">*Dihitung otomatis secara live saat Anda mengetik</div>
            </div>
        </div>
    @endif

    @if($isPrelim && $category->has_rounds)
        <!-- Sesi 1: Prelim Cerdas Cermat Guidance Banner -->
        <div class="bg-gradient-to-r from-emerald-950 via-slate-900 to-emerald-950 text-white p-5 rounded-2xl shadow-sm border border-emerald-800/40 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider bg-emerald-600 text-white">
                        <i class="fa-solid fa-filter mr-1"></i> Sesi 1 - Babak Penyisihan
                    </span>
                    <span class="text-xs font-bold text-emerald-300">Seleksi 9 Regu Terbaik</span>
                </div>
                <h3 class="text-base font-black text-white">Penyaringan 9 Regu Terbaik untuk Melaju ke Semifinal</h3>
                <p class="text-xs text-slate-300">
                    Pada babak ini <strong>belum ditentukan juara</strong>. Sistem akan menyaring <strong>9 regu dengan perolehan skor tertinggi</strong> untuk bertanding di <strong>Babak 2 - Semi Final</strong> (3 sesi termin).
                </p>
            </div>
            <a href="{{ route('admin.competition-scores.input', ['category' => $category->id, 'round' => 'Babak 2 - Semi Final']) }}" class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white font-bold text-xs border border-white/20 transition flex items-center gap-2 shrink-0">
                <span>Ke Babak Semifinal</span>
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
        </div>
    @endif

    @if($isSemiFinal)
        <!-- Semifinal Management Card (Otomatis & Fleksibel Buttons) -->
        <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 text-white p-5 rounded-2xl shadow-md border border-indigo-900/50 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
            <div class="space-y-1.5">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider bg-indigo-500 text-white shadow-xs">
                        <i class="fa-solid fa-users-rays mr-1"></i> Babak 2 - Semi Final
                    </span>
                    <span class="text-xs font-bold text-indigo-200">Sistem 3 Termin Cepat Tepat</span>
                    <span class="text-[11px] font-semibold text-emerald-400 bg-emerald-950/60 border border-emerald-500/30 px-2 py-0.5 rounded-md">
                        3 Regu per Termin &bull; Juara 1 Lolos ke Final
                    </span>
                </div>
                <h3 class="text-lg font-black text-white">Pembagian Regu & Meja Pertandingan Semifinal</h3>
                <p class="text-xs text-slate-300 max-w-2xl leading-relaxed">
                    Sembilan (9) regu terbaik dari babak penyisihan bertanding dalam 3 sesi termin. Juara 1 dari masing-masing Termin (total 3 regu) akan memperebutkan Juara Umum di <strong>Babak 3 - Final</strong>.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0 w-full lg:w-auto">
                <button type="button" onclick="confirmAutoTermin()" class="flex-1 lg:flex-initial bg-gradient-to-r from-red-600 to-rose-600 hover:from-red-500 hover:to-rose-500 text-white font-black text-xs px-4 py-3 rounded-xl shadow-lg shadow-red-950/30 transition flex items-center justify-center gap-2 cursor-pointer border border-red-400/30">
                    <i class="fa-solid fa-wand-magic-sparkles text-amber-300"></i>
                    <span>Pembagian Termin Otomatis (Anti-Bentrok)</span>
                </button>
                <button type="button" onclick="openFlexibleModal()" class="flex-1 lg:flex-initial bg-white/10 hover:bg-white/20 text-white font-extrabold text-xs px-4 py-3 rounded-xl shadow transition flex items-center justify-center gap-2 cursor-pointer border border-white/20 backdrop-blur-xs">
                    <i class="fa-solid fa-sliders text-indigo-300"></i>
                    <span>Pembagian Termin Fleksibel</span>
                </button>
            </div>
        </div>

        @if(!empty($terminCollisions))
            <!-- Warning Collision Alert -->
            <div class="bg-amber-50 border-2 border-amber-300 text-amber-950 p-4 rounded-2xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 shadow-sm">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-amber-500 text-white flex items-center justify-center font-black shrink-0">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                    <div>
                        <div class="text-xs font-black text-amber-950">
                            Peringatan: Terdeteksi Regu Satu Sekolah Bertemu dalam Satu Termin!
                        </div>
                        <div class="text-[11px] text-amber-800 mt-0.5">
                            @foreach($terminCollisions as $tNum => $schs)
                                <strong>Termin {{ $tNum }}</strong>: {{ implode(', ', array_unique($schs)) }} &bull;
                            @endforeach
                            Untuk meminimalkan potensi keberatan peserta, gunakan pembagian otomatis agar sistem memisahkan regu tersebut.
                        </div>
                    </div>
                </div>
                <button type="button" onclick="confirmAutoTermin()" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-black transition shrink-0 flex items-center gap-1.5 shadow-sm">
                    <i class="fa-solid fa-wand-magic-sparkles"></i> Pisahkan Otomatis
                </button>
            </div>
        @elseif($termin1Teams->isNotEmpty() || $termin2Teams->isNotEmpty() || $termin3Teams->isNotEmpty())
            <!-- School Protection Active Success Banner -->
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3 rounded-2xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 shadow-xs">
                <div class="flex items-center gap-2.5 text-xs font-bold text-emerald-800">
                    <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
                    <span>Proteksi Bentrok Sekolah Aktif: Tidak ada dua regu dari sekolah yang sama yang saling berhadapan dalam satu sesi termin.</span>
                </div>
                <span class="text-[10px] font-black uppercase tracking-wider bg-emerald-200/60 text-emerald-800 px-2.5 py-0.5 rounded-md shrink-0">
                    Zero School Collision
                </span>
            </div>
        @endif

        <!-- Hidden Form for Automatic Seeding Submission -->
        <form id="auto-termin-form" action="{{ route('admin.competition-scores.assign-termins', $category->id) }}" method="POST" class="hidden">
            @csrf
            <input type="hidden" name="round_name" value="{{ $round }}">
            <input type="hidden" name="mode" value="automatic">
        </form>
    @endif

    @if($isFinal)
        <!-- Grand Final Management Banner -->
        <div class="bg-gradient-to-r from-amber-950 via-slate-900 to-amber-950 text-white p-5 rounded-2xl shadow-md border border-amber-700/50 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-5">
            <div class="space-y-2 max-w-3xl">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider bg-amber-500 text-slate-950 shadow-xs">
                        <i class="fa-solid fa-trophy mr-1"></i> Babak 3 - Grand Final
                    </span>
                    <span class="text-xs font-bold text-amber-200">Babak Penentuan Juara Umum</span>
                    @if($finalMode === 'top_scores')
                        <span class="text-[11px] font-black text-blue-300 bg-blue-950/80 border border-blue-500/40 px-2.5 py-0.5 rounded-md">
                            <i class="fa-solid fa-check-circle mr-1"></i> Mode Aktif: Opsi B (Top 3 Nilai Semifinal)
                        </span>
                    @else
                        <span class="text-[11px] font-black text-emerald-300 bg-emerald-950/80 border border-emerald-500/40 px-2.5 py-0.5 rounded-md">
                            <i class="fa-solid fa-check-circle mr-1"></i> Mode Aktif: Opsi A (Juara Tiap Termin)
                        </span>
                    @endif
                </div>
                <h3 class="text-lg font-black text-white">Pertandingan Final: Perebutan Juara 1, 2, dan 3</h3>
                <p class="text-xs text-slate-300 leading-relaxed">
                    @if($finalMode === 'top_scores')
                        Regu yang bertanding dipilih berdasarkan <strong>Opsi B</strong>: Tiga (3) regu dengan perolehan nilai akhir tertinggi dari seluruh peserta babak semifinal (tanpa memedulikan termin).
                    @else
                        Regu yang bertanding dipilih berdasarkan <strong>Opsi A (Sesuai Excel Resmi)</strong>: Juara 1 dari masing-masing sesi termin di Babak 2 - Semi Final (Termin 1, 2, dan 3).
                    @endif
                </p>

                <!-- Interactive Switcher: Opsi A vs Opsi B -->
                <div class="pt-2 flex flex-wrap items-center gap-2.5">
                    <span class="text-xs font-extrabold text-slate-400">Pilih Sistem Kualifikasi Final:</span>
                    <a href="{{ route('admin.competition-scores.input', ['category' => $category->id, 'round' => $round, 'final_mode' => 'termin_winners']) }}" 
                       class="px-3.5 py-2 rounded-xl text-xs font-black transition flex items-center gap-2 border {{ $finalMode !== 'top_scores' ? 'bg-gradient-to-r from-amber-500 to-yellow-500 text-slate-950 border-amber-300 shadow-md ring-2 ring-amber-300/40' : 'bg-white/10 text-slate-300 hover:text-white hover:bg-white/20 border-white/15' }}">
                        <i class="fa-solid fa-layer-group"></i>
                        <span>Opsi A: Juara Tiap Termin (Excel)</span>
                    </a>
                    <a href="{{ route('admin.competition-scores.input', ['category' => $category->id, 'round' => $round, 'final_mode' => 'top_scores']) }}" 
                       class="px-3.5 py-2 rounded-xl text-xs font-black transition flex items-center gap-2 border {{ $finalMode === 'top_scores' ? 'bg-gradient-to-r from-blue-600 to-indigo-600 text-white border-blue-400 shadow-md ring-2 ring-blue-400/40' : 'bg-white/10 text-slate-300 hover:text-white hover:bg-white/20 border-white/15' }}">
                        <i class="fa-solid fa-arrow-up-9-1"></i>
                        <span>Opsi B: Top 3 Nilai Semifinal (Global)</span>
                    </a>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('admin.competition-scores.input', ['category' => $category->id, 'round' => 'Babak 2 - Semi Final']) }}" class="bg-white/10 hover:bg-white/20 text-white font-bold text-xs px-4 py-2.5 rounded-xl border border-white/20 transition flex items-center gap-2">
                    <i class="fa-solid fa-arrow-left"></i> Lihat Hasil Semifinal
                </a>
            </div>
        </div>

        @if($hasSemiFinalResults && $finalistTeams->isNotEmpty())
            <!-- 3 Grand Finalist Cards Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach($finalistTeams as $idx => $fTeam)
                    @php
                        $desk = $fTeam->final_desk ?? chr(65 + $idx);
                        $tColors = [
                            'A' => ['border' => 'border-emerald-500/50', 'bg' => 'from-emerald-900/40 to-slate-900', 'badge' => 'bg-emerald-500 text-white'],
                            'B' => ['border' => 'border-blue-500/50', 'bg' => 'from-blue-900/40 to-slate-900', 'badge' => 'bg-blue-500 text-white'],
                            'C' => ['border' => 'border-purple-500/50', 'bg' => 'from-purple-900/40 to-slate-900', 'badge' => 'bg-purple-500 text-white'],
                        ];
                        $col = $tColors[$desk] ?? $tColors['A'];
                    @endphp
                    <div class="bg-gradient-to-br {{ $col['bg'] }} bg-slate-900 border {{ $col['border'] }} rounded-2xl p-4 text-white shadow-sm flex items-start justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-black {{ $col['badge'] }}">
                                    MEJA {{ $desk }}
                                </span>
                                <span class="text-[10px] font-bold text-amber-300">
                                    {{ $fTeam->qualification_badge ?? ($fTeam->semi_termin ? 'Juara Termin ' . $fTeam->semi_termin : '') }}
                                </span>
                            </div>
                            <div class="font-extrabold text-sm text-white uppercase">{{ $fTeam->team_name }}</div>
                            <div class="text-xs text-slate-300">{{ $fTeam->registration?->school_name }}</div>
                            @if($fTeam->semi_score)
                                <div class="text-[11px] text-emerald-400 font-mono font-bold mt-1">
                                    Skor Semifinal: {{ $fTeam->semi_score }}
                                </div>
                            @endif
                        </div>
                        <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center shrink-0 text-amber-400 text-lg shadow-inner">
                            <i class="fa-solid fa-trophy"></i>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Ketetapan Resmi Juara Harapan 1 & 2 (Berdasarkan Nilai Semifinal Non-Finalis) -->
            <div class="bg-gradient-to-r from-blue-950 via-slate-900 to-indigo-950 border border-blue-800/40 rounded-2xl p-5 text-white shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-white/10 pb-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider bg-blue-500 text-white shadow-xs">
                                <i class="fa-solid fa-award mr-1"></i> Ketetapan Juara Harapan
                            </span>
                            <span class="text-xs font-bold text-blue-200">Sesuai Regulasi Resmi LCT / Cepat Tepat</span>
                        </div>
                        <h4 class="text-base font-black text-white mt-1">Juara Harapan 1 & Juara Harapan 2</h4>
                        <p class="text-xs text-slate-300">
                            Ditetapkan otomatis dari <strong>nilai tertinggi babak Semi-Final</strong> dari seluruh regu yang tidak melaju ke Final.
                        </p>
                    </div>
                    <span class="text-[11px] font-extrabold text-blue-300 bg-blue-900/50 border border-blue-400/30 px-3 py-1 rounded-xl self-start sm:self-auto">
                        Di luar 3 Finalis
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Harapan 1 -->
                    <div class="bg-white/5 border border-blue-400/30 rounded-xl p-4 flex items-center justify-between gap-3 shadow-inner">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider bg-blue-600 text-white shadow-xs">
                                    JUARA HARAPAN 1
                                </span>
                                @if($harapan1Team && $harapan1Team->semi_termin)
                                    <span class="text-[10px] font-bold text-slate-400">Termin {{ $harapan1Team->semi_termin }} Semifinal</span>
                                @endif
                            </div>
                            @if($harapan1Team)
                                <div class="font-extrabold text-sm text-white uppercase">{{ $harapan1Team->team_name }}</div>
                                <div class="text-xs text-slate-300">{{ $harapan1Team->registration?->school_name }}</div>
                                <div class="text-xs font-mono font-bold text-blue-300 mt-1">
                                    Skor Semifinal: <strong class="text-white">{{ $harapan1Team->semi_score ?? '-' }}</strong> Poin
                                </div>
                            @else
                                <div class="text-xs text-slate-400 italic">Menunggu hasil skor babak semifinal...</div>
                            @endif
                        </div>
                        <div class="w-12 h-12 rounded-xl bg-blue-500/20 text-blue-400 flex items-center justify-center font-black text-2xl shrink-0">
                            <i class="fa-solid fa-medal"></i>
                        </div>
                    </div>

                    <!-- Harapan 2 -->
                    <div class="bg-white/5 border border-cyan-400/30 rounded-xl p-4 flex items-center justify-between gap-3 shadow-inner">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider bg-cyan-600 text-white shadow-xs">
                                    JUARA HARAPAN 2
                                </span>
                                @if($harapan2Team && $harapan2Team->semi_termin)
                                    <span class="text-[10px] font-bold text-slate-400">Termin {{ $harapan2Team->semi_termin }} Semifinal</span>
                                @endif
                            </div>
                            @if($harapan2Team)
                                <div class="font-extrabold text-sm text-white uppercase">{{ $harapan2Team->team_name }}</div>
                                <div class="text-xs text-slate-300">{{ $harapan2Team->registration?->school_name }}</div>
                                <div class="text-xs font-mono font-bold text-cyan-300 mt-1">
                                    Skor Semifinal: <strong class="text-white">{{ $harapan2Team->semi_score ?? '-' }}</strong> Poin
                                </div>
                            @else
                                <div class="text-xs text-slate-400 italic">Menunggu hasil skor babak semifinal...</div>
                            @endif
                        </div>
                        <div class="w-12 h-12 rounded-xl bg-cyan-500/20 text-cyan-400 flex items-center justify-center font-black text-2xl shrink-0">
                            <i class="fa-solid fa-medal"></i>
                        </div>
                    </div>
                </div>

                @if($otherSemiFinalists->isNotEmpty())
                    <div class="pt-2 border-t border-white/10 text-[11px] text-slate-400 flex flex-wrap items-center gap-2">
                        <span class="font-bold text-slate-300">Semifinalis Lainnya (Non-Juara):</span>
                        @foreach($otherSemiFinalists as $oth)
                            <span class="bg-white/5 px-2 py-0.5 rounded border border-white/10 text-slate-300">
                                {{ $oth->team_name }} ({{ $oth->semi_score }} Poin)
                            </span>
                        @endforeach
                    </div>
                @endif
            </div>
        @else
            <!-- Semifinal Warning Alert -->
            <div class="bg-amber-50 border border-amber-300 rounded-2xl p-5 flex items-start gap-4">
                <div class="w-10 h-10 rounded-xl bg-amber-200 text-amber-800 flex items-center justify-center shrink-0 text-lg">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <div class="space-y-1 flex-grow">
                    <h4 class="font-black text-sm text-amber-900">Menunggu Hasil Babak 2 - Semi Final</h4>
                    <p class="text-xs text-amber-800 leading-relaxed">
                        Belum ada regu yang lolos ke Final karena nilai Babak 2 - Semi Final belum diinput atau belum disimpan. Silakan lakukan penilaian di Babak Semifinal terlebih dahulu untuk 3 termin (Termin 1, 2, 3), lalu klik <strong>Simpan Nilai Semifinal</strong>. Sistem akan otomatis meloloskan ketiga Juara Termin ke babak Final ini.
                    </p>
                    <div class="pt-2 flex flex-wrap items-center gap-2">
                        <a href="{{ route('admin.competition-scores.input', ['category' => $category->id, 'round' => 'Babak 2 - Semi Final']) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs shadow transition">
                            <i class="fa-solid fa-pen-to-square"></i> Input Nilai Babak 2 - Semi Final Sekarang &rarr;
                        </a>
                        @if(request('mode') !== 'all_teams')
                            <a href="{{ route('admin.competition-scores.input', ['category' => $category->id, 'round' => $round, 'mode' => 'all_teams']) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-white border border-amber-300 text-amber-900 hover:bg-amber-100 font-bold text-xs transition">
                                <i class="fa-solid fa-users"></i> Tampilkan Semua Regu (Input Manual)
                            </a>
                        @else
                            <a href="{{ route('admin.competition-scores.input', ['category' => $category->id, 'round' => $round]) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-white border border-amber-300 text-amber-900 hover:bg-amber-100 font-bold text-xs transition">
                                <i class="fa-solid fa-rotate-left"></i> Kembali ke Mode Finalis Otomatis
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @endif
    @endif

    <!-- Main Scoring Input Table Form -->
    <form action="{{ route('admin.competition-scores.save', $category->id) }}" method="POST" id="scoring-form">
        @csrf
        <input type="hidden" name="round_name" value="{{ $round }}">

        @if($isSemiFinal)
            @if($termin1Teams->isEmpty() && $termin2Teams->isEmpty() && $termin3Teams->isEmpty())
                <!-- Empty State: Teams not yet divided into termins -->
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8 text-center space-y-4">
                    <div class="w-16 h-16 bg-amber-50 text-amber-500 rounded-full flex items-center justify-center mx-auto text-2xl border border-amber-200">
                        <i class="fa-solid fa-layer-group"></i>
                    </div>
                    <div class="max-w-md mx-auto space-y-1">
                        <h4 class="text-base font-black text-slate-800">Regu Semifinal Belum Dibagikan ke Termin</h4>
                        <p class="text-xs text-slate-500">
                            Silakan pilih salah satu opsi pembagian regu di bawah ini untuk menampilkan lembar skor Termin 1, 2, dan 3:
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                        <button type="button" onclick="confirmAutoTermin()" class="bg-red-600 hover:bg-red-700 text-white font-black text-xs px-5 py-3 rounded-xl shadow-md transition flex items-center gap-2 cursor-pointer">
                            <i class="fa-solid fa-wand-magic-sparkles text-amber-300"></i> Pembagian Termin Otomatis (Snake Seeding)
                        </button>
                        <button type="button" onclick="openFlexibleModal()" class="bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs px-5 py-3 rounded-xl shadow-md transition flex items-center gap-2 cursor-pointer">
                            <i class="fa-solid fa-sliders"></i> Pembagian Termin Fleksibel (Undian / Manual)
                        </button>
                    </div>

                    @if($qualifiedTeams->isNotEmpty())
                        <div class="mt-8 pt-6 border-t border-slate-100 max-w-2xl mx-auto text-left">
                            <h5 class="text-xs font-bold uppercase text-slate-500 tracking-wider mb-3 flex items-center gap-2">
                                <i class="fa-solid fa-medal text-amber-500"></i> 9 Regu Terbaik Babak Penyisihan (Siap Masuk Semifinal):
                            </h5>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                @foreach($qualifiedTeams->take(9) as $qIdx => $qTeam)
                                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs hover:border-indigo-300 transition">
                                        <div class="flex items-center justify-between">
                                            <span class="font-black text-slate-900 text-xs">{{ $qIdx + 1 }}. {{ $qTeam->team_name }}</span>
                                            <span class="text-[10px] font-black text-indigo-700 bg-indigo-50 border border-indigo-200 px-1.5 py-0.5 rounded">R{{ $qTeam->prelim_rank ?? ($qIdx+1) }}</span>
                                        </div>
                                        <div class="text-[11px] text-slate-500 mt-1 truncate font-medium">{{ $qTeam->registration?->school_name }}</div>
                                        <div class="text-[10px] text-slate-400 mt-0.5">Nilai: <strong class="text-slate-700">{{ $qTeam->prelim_score }}</strong> &bull; Waktu: {{ $qTeam->prelim_time }}</div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @else
                <!-- The 3 Distinct Termin Score Sheets -->
                @php
                    $terminList = [
                        1 => [
                            'name' => 'TERMIN 1 (SESI 1)',
                            'teams' => $termin1Teams,
                            'theme' => 'emerald',
                            'header_bg' => 'from-emerald-900 to-slate-900',
                            'badge_bg' => 'bg-emerald-500',
                            'subtext' => 'Juara 1 dari Termin 1 otomatis melaju ke Babak 3 - Final',
                            'desk_letters' => ['A', 'B', 'C', 'D'],
                        ],
                        2 => [
                            'name' => 'TERMIN 2 (SESI 2)',
                            'teams' => $termin2Teams,
                            'theme' => 'blue',
                            'header_bg' => 'from-blue-900 to-slate-900',
                            'badge_bg' => 'bg-blue-500',
                            'subtext' => 'Juara 1 dari Termin 2 otomatis melaju ke Babak 3 - Final',
                            'desk_letters' => ['A', 'B', 'C', 'D'],
                        ],
                        3 => [
                            'name' => 'TERMIN 3 (SESI 3)',
                            'teams' => $termin3Teams,
                            'theme' => 'purple',
                            'header_bg' => 'from-purple-900 to-slate-900',
                            'badge_bg' => 'bg-purple-500',
                            'subtext' => 'Juara 1 dari Termin 3 otomatis melaju ke Babak 3 - Final',
                            'desk_letters' => ['A', 'B', 'C', 'D'],
                        ],
                    ];
                @endphp

                <div class="space-y-6">
                    @foreach($terminList as $tNum => $tMeta)
                        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden termin-section" data-termin="{{ $tNum }}">
                            <!-- Termin Header -->
                            <div class="p-4 bg-gradient-to-r {{ $tMeta['header_bg'] }} text-white flex flex-col sm:flex-row justify-between sm:items-center gap-2">
                                <div class="flex items-center gap-3">
                                    <span class="w-8 h-8 rounded-xl {{ $tMeta['badge_bg'] }} text-white font-black text-sm flex items-center justify-center shadow-md">
                                        {{ $tNum }}
                                    </span>
                                    <div>
                                        <div class="font-black text-sm text-white tracking-wide flex items-center gap-2">
                                            {{ $tMeta['name'] }}
                                            <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-white/10 text-white/90">
                                                {{ $tMeta['teams']->count() }} Regu
                                            </span>
                                        </div>
                                        <div class="text-[11px] text-slate-300 mt-0.5">
                                            {{ $tMeta['subtext'] }}
                                        </div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <button type="button" onclick="openFlexibleModal()" class="text-xs text-white/80 hover:text-white underline font-semibold flex items-center gap-1 cursor-pointer">
                                        <i class="fa-solid fa-arrows-split-up-and-left text-[10px]"></i> Atur Regu Termin
                                    </button>
                                </div>
                            </div>

                            <!-- Termin Table -->
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs text-slate-700 termin-table">
                                    <thead class="bg-slate-100 text-slate-800 uppercase font-black border-b border-slate-200">
                                        <tr>
                                            <th class="px-4 py-3 w-24 text-center">Meja / Urut</th>
                                            <th class="px-4 py-3 min-w-[240px]">Nama Sekolah & Regu</th>
                                            <th class="px-4 py-3 w-40 text-center">Nilai Poin Semifinal</th>
                                            <th class="px-4 py-3 w-40">Catatan Juri</th>
                                            <th class="px-4 py-3 w-32 text-right">Nilai Akhir</th>
                                            <th class="px-4 py-3 w-52 text-center bg-slate-200/80 text-slate-900 border-l border-slate-200">Peringkat Termin {{ $tNum }}</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 font-medium">
                                        @forelse($tMeta['teams'] as $idx => $team)
                                            @php
                                                $score = $scores->get($team->id);
                                                $details = is_array($score?->score_details) ? $score->score_details : (json_decode($score?->score_details ?? '', true) ?? []);
                                                $teamScoreVal = $details['score'] ?? ($score?->final_score ?? '');
                                                $prelimScore = $prelimScores->get($team->id);
                                                $deskLetter = $tMeta['desk_letters'][$idx] ?? ($idx + 1);
                                            @endphp
                                            <tr class="team-row hover:bg-slate-50 transition {{ $score?->rank == 1 ? 'bg-amber-50/60 font-bold' : '' }}" data-team-id="{{ $team->id }}">
                                                <!-- Desk / Order -->
                                                <td class="px-4 py-3 font-mono text-center font-black text-slate-700">
                                                    <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-300 text-slate-900 text-xs font-bold">
                                                        Meja {{ $deskLetter }}
                                                    </span>
                                                </td>

                                                <!-- Team Name & Prelim Rank Badge -->
                                                <td class="px-4 py-3">
                                                    <div class="font-extrabold text-slate-900 text-xs uppercase flex items-center gap-2 flex-wrap">
                                                        <span>{{ $team->team_name }}</span>
                                                        @if($prelimScore)
                                                            <span class="font-mono text-[10px] font-black text-indigo-700 bg-indigo-50 border border-indigo-200 px-2 py-0.5 rounded" title="Peringkat {{ $prelimScore->rank }} di Babak Penyisihan">
                                                                Rank {{ $prelimScore->rank }} Penyisihan
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <div class="text-[11px] text-slate-500 mt-0.5 flex items-center gap-2">
                                                        <span>{{ $team->registration?->school_name }}</span>
                                                        @if($team->registration?->registration_code)
                                                            <span class="font-mono text-[10px] text-slate-400">({{ $team->registration?->registration_code ?? '-' }})</span>
                                                        @endif
                                                    </div>
                                                </td>

                                                <!-- Score Input -->
                                                <td class="px-4 py-3">
                                                    <input type="number" step="0.01" name="scores[{{ $team->id }}][score]" value="{{ $teamScoreVal }}" placeholder="Contoh: 2100" class="input-generic-score input-termin-score w-full p-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-bold text-slate-900 focus:bg-white focus:outline-none focus:border-red-500 shadow-2xs">
                                                    <input type="hidden" name="scores[{{ $team->id }}][termin]" value="{{ $tNum }}">
                                                </td>

                                                <!-- Notes -->
                                                <td class="px-4 py-3">
                                                    <input type="text" name="scores[{{ $team->id }}][notes]" value="{{ $score?->notes ?? '' }}" placeholder="Catatan juri / babak rebutan" class="w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:outline-none focus:border-red-500">
                                                </td>

                                                <!-- Final Score -->
                                                <td class="px-4 py-3 text-right">
                                                    <input type="number" step="0.01" name="scores[{{ $team->id }}][manual_final_score]" value="{{ $score?->final_score ?? '' }}" placeholder="Auto" class="input-final-score w-28 p-2 bg-white border border-slate-300 font-mono font-black text-right text-xs rounded-lg text-red-600 focus:outline-none focus:border-red-500 shadow-sm">
                                                </td>

                                                <!-- Rank in this Termin -->
                                                <td class="px-4 py-3 text-center font-bold rank-cell border-l border-slate-100 bg-slate-50/50">
                                                    @if($score?->rank == 1)
                                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-gradient-to-r from-amber-500 to-yellow-500 text-white font-black text-xs shadow-md">
                                                            <i class="fa-solid fa-trophy text-amber-100"></i> Peringkat 1 (Lolos Final)
                                                        </span>
                                                    @elseif($score?->rank == 2)
                                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-slate-200 text-slate-800 font-bold text-xs border border-slate-300">
                                                            <i class="fa-solid fa-medal text-slate-500"></i> Peringkat 2
                                                        </span>
                                                    @elseif($score?->rank == 3)
                                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 font-bold text-xs border border-amber-300">
                                                            <i class="fa-solid fa-medal text-amber-700"></i> Peringkat 3
                                                        </span>
                                                    @else
                                                        <span class="text-slate-400 font-mono">-</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center py-6 text-slate-400">
                                                    Belum ada regu yang dialokasikan ke Termin {{ $tNum }}.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach

                    <!-- Optional: Unassigned Teams Box -->
                    @if($unassignedTeams->isNotEmpty())
                        <div class="bg-amber-50/70 border border-amber-200 rounded-2xl p-5 space-y-3">
                            <div class="flex items-center justify-between">
                                <div class="font-extrabold text-xs text-amber-900 flex items-center gap-2">
                                    <i class="fa-solid fa-circle-exclamation text-amber-600"></i>
                                    <span>Regu Lainnya Belum Masuk Termin ({{ $unassignedTeams->count() }} Regu):</span>
                                </div>
                                <button type="button" onclick="openFlexibleModal()" class="text-xs font-bold text-indigo-700 hover:underline">
                                    Bagi ke Termin &rarr;
                                </button>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                @foreach($unassignedTeams as $uTeam)
                                    <span class="px-3 py-1.5 rounded-xl bg-white border border-amber-300 text-xs font-bold text-slate-800 shadow-2xs">
                                        {{ $uTeam->team_name }} ({{ $uTeam->registration?->school_name }})
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Unified Semifinal Save Bar -->
                    <div class="p-6 bg-slate-50 border border-slate-200 rounded-2xl flex flex-col sm:flex-row justify-between items-center gap-4 shadow-sm">
                        <div class="text-xs text-slate-600 flex items-center gap-2">
                            <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
                            <span>Klik <strong>Simpan Nilai Semifinal</strong> untuk mengunci skor seluruh termin dan menetapkan 3 finalis ke babak final.</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                            <button type="button" onclick="clearAllFormInputs()" class="w-full sm:w-auto bg-slate-200 hover:bg-slate-300 text-slate-700 font-extrabold text-xs px-5 py-3 rounded-xl transition flex items-center justify-center gap-1.5 shadow-sm cursor-pointer">
                                <i class="fa-solid fa-arrows-rotate text-blue-600"></i> Kosongkan Form
                            </button>
                            <button type="submit" class="w-full sm:w-auto bg-red-600 hover:bg-red-700 text-white font-extrabold text-xs px-8 py-3 rounded-xl shadow-lg shadow-red-900/20 transition flex items-center justify-center gap-2 cursor-pointer">
                                <i class="fa-solid fa-floppy-disk"></i> Simpan Nilai Semifinal (Semua Termin)
                            </button>
                        </div>
                    </div>

                    <!-- Preview Penetapan Juara Harapan 1 & 2 dari Semifinal (Semua Termin) -->
                    @if($harapan1Team || $harapan2Team)
                        <div class="bg-gradient-to-br from-slate-900 via-slate-800 to-indigo-950 text-white rounded-2xl p-6 shadow-md border border-slate-700/80 space-y-4">
                            <div class="flex items-center justify-between flex-wrap gap-2 pb-3 border-b border-slate-700/60">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="px-2.5 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider bg-amber-500 text-slate-950">
                                            <i class="fa-solid fa-trophy mr-1"></i> STATUS JUARA HARAPAN 1 & 2 (SEMIFINAL)
                                        </span>
                                        <span class="text-xs text-slate-300 font-semibold">Akumulasi Semua Termin</span>
                                    </div>
                                    <h4 class="text-sm font-black text-white mt-1">Regu Non-Finalis dengan Nilai Semifinal Tertinggi</h4>
                                </div>
                                <div class="text-[11px] bg-slate-800/90 text-slate-300 px-3 py-1.5 rounded-xl border border-slate-700">
                                    <i class="fa-solid fa-circle-info text-blue-400 mr-1"></i> 3 Juara Termin lolos ke Babak Final (tidak masuk Harapan 1/2)
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <!-- Harapan 1 -->
                                <div class="bg-white/5 border border-blue-400/30 rounded-xl p-4 flex items-center justify-between gap-3 shadow-inner">
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-2">
                                            <span class="px-2.5 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider bg-blue-600 text-white shadow-xs">
                                                JUARA HARAPAN 1
                                            </span>
                                            @if($harapan1Team && $harapan1Team->semi_termin)
                                                <span class="text-[10px] font-bold text-slate-400">Termin {{ $harapan1Team->semi_termin }} Semifinal</span>
                                            @endif
                                        </div>
                                        @if($harapan1Team)
                                            <div class="font-extrabold text-sm text-white uppercase">{{ $harapan1Team->team_name }}</div>
                                            <div class="text-xs text-slate-300">{{ $harapan1Team->registration?->school_name }}</div>
                                            <div class="text-xs font-mono font-bold text-blue-300 mt-1">
                                                Nilai Semifinal: <strong class="text-white">{{ $harapan1Team->semi_score ?? '-' }}</strong> Poin
                                            </div>
                                        @else
                                            <div class="text-xs text-slate-400 italic">Menunggu hasil nilai semifinal...</div>
                                        @endif
                                    </div>
                                    <div class="w-12 h-12 rounded-xl bg-blue-500/20 text-blue-400 flex items-center justify-center font-black text-2xl shrink-0">
                                        <i class="fa-solid fa-medal"></i>
                                    </div>
                                </div>

                                <!-- Harapan 2 -->
                                <div class="bg-white/5 border border-cyan-400/30 rounded-xl p-4 flex items-center justify-between gap-3 shadow-inner">
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-2">
                                            <span class="px-2.5 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider bg-cyan-600 text-white shadow-xs">
                                                JUARA HARAPAN 2
                                            </span>
                                            @if($harapan2Team && $harapan2Team->semi_termin)
                                                <span class="text-[10px] font-bold text-slate-400">Termin {{ $harapan2Team->semi_termin }} Semifinal</span>
                                            @endif
                                        </div>
                                        @if($harapan2Team)
                                            <div class="font-extrabold text-sm text-white uppercase">{{ $harapan2Team->team_name }}</div>
                                            <div class="text-xs text-slate-300">{{ $harapan2Team->registration?->school_name }}</div>
                                            <div class="text-xs font-mono font-bold text-cyan-300 mt-1">
                                                Nilai Semifinal: <strong class="text-white">{{ $harapan2Team->semi_score ?? '-' }}</strong> Poin
                                            </div>
                                        @else
                                            <div class="text-xs text-slate-400 italic">Menunggu hasil nilai semifinal...</div>
                                        @endif
                                    </div>
                                    <div class="w-12 h-12 rounded-xl bg-cyan-500/20 text-cyan-400 flex items-center justify-center font-black text-2xl shrink-0">
                                        <i class="fa-solid fa-medal"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        @else
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-5 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row justify-between sm:items-center gap-2">
                <div class="font-extrabold text-sm text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-clipboard-list text-red-600"></i> Lembar Skor: {{ $round }}
                </div>
                <div class="text-xs text-slate-500">
                    *Sistem otomatis menghitung Nilai Akhir dan mengurutkan Peringkat Juara setelah tombol simpan ditekan.
                </div>
            </div>

            @if($category->scoring_type == 'social_engagement')
                <div class="p-3.5 bg-gradient-to-r from-rose-50 via-purple-50 to-pink-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded font-black text-[10px] bg-rose-600 text-white uppercase tracking-wider">Formula PMR Favorit</span>
                        <span class="font-bold text-slate-800">Total Poin = (Jumlah Like &times; 1) + (Jumlah Stiker &times; 2)</span>
                    </div>
                    <span class="text-slate-600 font-medium text-[11px]"><i class="fa-solid fa-circle-check text-purple-600"></i> Bobot Stiker: 2 Poin &bull; Like: 1 Poin &bull; Hasil Bilangan Bulat</span>
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-100 text-slate-800 uppercase font-black border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3 {{ $isFinal ? 'w-24' : 'w-16' }} text-center">{{ $isFinal ? 'Meja Final' : 'No. Urut' }}</th>
                            <th class="px-4 py-3 min-w-[220px]">Nama Sekolah / Regu</th>

                            @if($isPertolonganPertama)
                                <!-- Pertolongan Pertama (Mula, Madya, Wira) - Hanya Nilai Praktik & Waktu Praktik -->
                                <th class="px-4 py-3 w-32 text-center">Nilai Praktik</th>
                                <th class="px-4 py-3 w-32 text-center">Waktu Praktik</th>
                            @elseif($isPRS)
                                <!-- Pendidikan Remaja Sebaya (PRS) - Akumulasi Grid Nilai -->
                                <th class="px-4 py-3 w-48 text-center">Total Skor Grid (Maks 1000)</th>
                                <th class="px-4 py-3 min-w-[200px] text-left">Pesan Dewan Juri</th>
                            @elseif($isOlimpiade)
                                <!-- Olimpiade Kepalangmerahan - Hanya Nilai Tertulis & Waktu Tertulis -->
                                <th class="px-4 py-3 w-32 text-center">Nilai Tertulis</th>
                                <th class="px-4 py-3 w-32 text-center">Waktu Tertulis</th>
                            @elseif($category->scoring_type == 'written_practical_time')
                                <!-- LPP Legacy Combined -->
                                <th class="px-4 py-3 w-28">Nilai Tertulis</th>
                                <th class="px-4 py-3 w-28">Waktu Tertulis</th>
                                <th class="px-4 py-3 w-28">Nilai Praktik</th>
                                <th class="px-4 py-3 w-28">Waktu Praktik</th>
                            @elseif($isLKCT)
                                <!-- LKCT (Ketangkasan Cuci Tangan - 5 Kriteria Resmi Juknis Hlm. 6-7) -->
                                <th class="px-2 py-3 w-24 text-center">Langkah<br><span class="text-[9px] text-cyan-700">(Maks 35)</span></th>
                                <th class="px-2 py-3 w-24 text-center">Koreografi<br><span class="text-[9px] text-cyan-700">(Maks 20)</span></th>
                                <th class="px-2 py-3 w-24 text-center">Kompak<br><span class="text-[9px] text-cyan-700">(Maks 15)</span></th>
                                <th class="px-2 py-3 w-24 text-center">Ekspresi<br><span class="text-[9px] text-cyan-700">(Maks 10)</span></th>
                                <th class="px-2 py-3 w-24 text-center">Kostum<br><span class="text-[9px] text-cyan-700">(Maks 20)</span></th>
                                <th class="px-2 py-3 w-28 text-center">Waktu<br><span class="text-[9px] text-slate-500">(Maks 03:00)</span></th>
                            @elseif($category->scoring_type == 'multi_criteria')
                                <!-- Mading / Mewarnai -->
                                <th class="px-4 py-3 w-28">Kriteria 1</th>
                                <th class="px-4 py-3 w-28">Kriteria 2</th>
                                @if(isset($category->criteria_schema[2]))
                                    <th class="px-4 py-3 w-28">Kriteria 3</th>
                                @endif
                            @elseif($category->scoring_type == 'social_engagement')
                                <!-- PMR Favorite -->
                                <th class="px-4 py-3 w-32 text-center bg-rose-50/70 text-rose-900 border-r border-slate-200">Jumlah Likes (x1)</th>
                                <th class="px-4 py-3 w-32 text-center bg-purple-50/70 text-purple-900 border-r border-slate-200">Jumlah Stiker (x2)</th>
                            @elseif($isTandu)
                                <!-- Ketangkasan Tandu Reguler (Excel Formula) -->
                                <th class="px-4 py-3 w-32">Nilai Teknis (Juri)</th>
                                <th class="px-4 py-3 w-32">Waktu Tempuh</th>
                                <th class="px-4 py-3 w-36 text-center">Poin Waktu (Maks 300)</th>
                            @else
                                <!-- Standard Time / Quiz / Cepat Tepat -->
                                <th class="px-4 py-3 w-36 text-center">{{ $isFinal ? 'Poin Cepat Tepat (Final)' : 'Nilai / Poin' }}</th>
                                <th class="px-4 py-3 w-32 text-center">{{ $isFinal ? 'Waktu (Opsional)' : 'Waktu Tempuh' }}</th>
                            @endif

                            <th class="px-4 py-3 w-32 text-right">Nilai Akhir (Total)</th>
                            <th class="px-4 py-3 {{ $isFinal ? 'w-48' : 'w-24' }} text-center bg-slate-200/80 text-slate-900 border-l border-slate-200">{{ $isFinal ? 'Peringkat Juara Final' : 'Ranking' }}</th>
                            <th class="px-3 py-3 w-24 text-center text-slate-600 border-l border-slate-200">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium" id="scoring-tbody">
                        @forelse($teams as $index => $team)
                            @php 
                                $score = $scores->get($team->id);
                                $details = is_array($score?->score_details) ? $score->score_details : (json_decode($score?->score_details ?? '', true) ?? []);
                                $teamTechScore = $details['technical_score'] ?? ($details['score'] ?? '');
                                $teamTime = $score?->time_recorded ?? ($details['time_recorded'] ?? '');
                                $teamTimeScore = $details['time_score'] ?? null;
                                $teamTimePenalty = $details['time_penalty'] ?? 0;
                            @endphp
                            <tr class="team-row hover:bg-slate-50 transition {{ $score?->rank == 1 ? ($isFinal ? 'bg-amber-50/60 font-bold' : 'bg-purple-50/60 font-bold') : '' }}" data-team-id="{{ $team->id }}">
                                <!-- Order Number / Final Desk -->
                                <td class="px-4 py-3 font-mono text-center font-bold text-slate-700">
                                    @if($isFinal && isset($team->final_desk))
                                        <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-lg bg-amber-100 border border-amber-300 text-amber-950 font-black text-xs shadow-2xs">
                                            Meja {{ $team->final_desk }}
                                        </span>
                                    @else
                                        {{ $team->order_number ?: ($index + 1) }}
                                    @endif
                                </td>

                                <!-- Team Name -->
                                <td class="px-4 py-3">
                                    <div class="font-extrabold text-slate-900 text-xs uppercase flex items-center gap-2 flex-wrap">
                                        <span>{{ $team->team_name }}</span>
                                        @if($isFinal && (isset($team->qualification_badge) || isset($team->semi_termin)))
                                            <span class="inline-flex items-center gap-1 font-mono text-[10px] font-black text-emerald-800 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded" title="Kualifikasi Semifinal">
                                                <i class="fa-solid fa-trophy text-amber-500"></i> {{ $team->qualification_badge ?? ('Juara Termin ' . $team->semi_termin) }} (Skor Semifinal: {{ $team->semi_score }})
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-[10px] text-slate-500 mt-0.5 flex items-center gap-1.5 flex-wrap">
                                        <span>{{ $team->registration?->school_name ?? $team->registration?->advisor_name }}</span>
                                        @if($team->registration?->registration_code)
                                            <span class="font-mono font-bold text-indigo-700 bg-indigo-50 border border-indigo-200 px-1.5 py-0.5 rounded text-[10px]">{{ $team->registration?->registration_code ?? '-' }}</span>
                                        @endif
                                        @if($score?->jury)
                                            <span class="inline-flex items-center gap-1 font-bold text-[10px] text-amber-800 bg-amber-50 border border-amber-200 px-1.5 py-0.5 rounded">
                                                <i class="fa-solid fa-gavel text-[9px] text-amber-600"></i> Juri: {{ $score->jury->name }}
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                <!-- Dynamic Inputs -->
                                @if($isPertolonganPertama)
                                    <td class="px-4 py-3">
                                        <input type="number" step="0.01" name="scores[{{ $team->id }}][practical_score]" value="{{ $details['practical_score'] ?? ($details['score'] ?? ($score?->final_score ?? '')) }}" placeholder="0 - 100" class="input-practical-score w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:outline-none focus:border-red-500 font-semibold text-center">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="text" name="scores[{{ $team->id }}][practical_time]" value="{{ $details['practical_time'] ?? ($score?->time_recorded ?? '') }}" placeholder="06:30" class="input-practical-time w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:outline-none focus:border-red-500 font-mono text-center">
                                    </td>
                                @elseif($isPRS)
                                    <td class="px-4 py-3 text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <input type="number" step="1" name="scores[{{ $team->id }}][score]" value="{{ $score?->final_score ?? ($details['score'] ?? '') }}" placeholder="0 - 1000" class="input-prs-score w-28 p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:outline-none focus:border-red-500 font-mono font-bold text-center">
                                            <a href="{{ route('admin.competition-scores.grid', ['category' => $category->id, 'team_id' => $team->id]) }}" class="px-2 py-1.5 rounded-lg bg-sky-50 hover:bg-sky-600 text-sky-700 hover:text-white border border-sky-200 transition font-extrabold text-[11px] flex items-center gap-1" title="Buka Grid Nilai Touch untuk regu ini">
                                                <i class="fa-solid fa-touch-screen"></i> Grid
                                            </a>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="text" name="scores[{{ $team->id }}][notes]" value="{{ $score?->notes ?? ($details['notes'] ?? '') }}" placeholder="Pesan dewan juri..." class="w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:outline-none focus:border-red-500">
                                    </td>
                                @elseif($isOlimpiade)
                                    <td class="px-4 py-3">
                                        <input type="number" step="0.01" name="scores[{{ $team->id }}][written_score]" value="{{ $details['written_score'] ?? ($details['score'] ?? ($score?->final_score ?? '')) }}" placeholder="0 - 100" class="input-written-score w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:outline-none focus:border-red-500 font-semibold text-center">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="text" name="scores[{{ $team->id }}][written_time]" value="{{ $details['written_time'] ?? ($score?->time_recorded ?? '') }}" placeholder="25:00" class="input-written-time w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:outline-none focus:border-red-500 font-mono text-center">
                                    </td>
                                @elseif($category->scoring_type == 'written_practical_time')
                                    <td class="px-4 py-3">
                                        <input type="number" step="0.01" name="scores[{{ $team->id }}][written_score]" value="{{ $details['written_score'] ?? '' }}" placeholder="0 - 100" class="input-written-score w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:outline-none focus:border-red-500 font-semibold">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="text" name="scores[{{ $team->id }}][written_time]" value="{{ $details['written_time'] ?? '' }}" placeholder="25.02" class="w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:outline-none focus:border-red-500">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="number" step="0.01" name="scores[{{ $team->id }}][practical_score]" value="{{ $details['practical_score'] ?? '' }}" placeholder="0 - 1000" class="input-practical-score w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:outline-none focus:border-red-500 font-semibold">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="text" name="scores[{{ $team->id }}][practical_time]" value="{{ $details['practical_time'] ?? '' }}" placeholder="6.30" class="w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:outline-none focus:border-red-500">
                                    </td>
                                @elseif($isLKCT)
                                    <td class="px-2 py-3">
                                        <input type="number" step="0.5" min="0" max="35" name="scores[{{ $team->id }}][criteria_1]" value="{{ $details['criteria_1'] ?? ($details['grid_rubric']['criteria_1'] ?? '') }}" placeholder="0-35" class="input-crit w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:outline-none focus:border-cyan-500 font-semibold text-center">
                                    </td>
                                    <td class="px-2 py-3">
                                        <input type="number" step="0.5" min="0" max="20" name="scores[{{ $team->id }}][criteria_2]" value="{{ $details['criteria_2'] ?? ($details['grid_rubric']['criteria_2'] ?? '') }}" placeholder="0-20" class="input-crit w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:outline-none focus:border-cyan-500 font-semibold text-center">
                                    </td>
                                    <td class="px-2 py-3">
                                        <input type="number" step="0.5" min="0" max="15" name="scores[{{ $team->id }}][criteria_3]" value="{{ $details['criteria_3'] ?? ($details['grid_rubric']['criteria_3'] ?? '') }}" placeholder="0-15" class="input-crit w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:outline-none focus:border-cyan-500 font-semibold text-center">
                                    </td>
                                    <td class="px-2 py-3">
                                        <input type="number" step="0.5" min="0" max="10" name="scores[{{ $team->id }}][criteria_4]" value="{{ $details['criteria_4'] ?? ($details['grid_rubric']['criteria_4'] ?? '') }}" placeholder="0-10" class="input-crit w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:outline-none focus:border-cyan-500 font-semibold text-center">
                                    </td>
                                    <td class="px-2 py-3">
                                        <input type="number" step="0.5" min="0" max="20" name="scores[{{ $team->id }}][criteria_5]" value="{{ $details['criteria_5'] ?? ($details['grid_rubric']['criteria_5'] ?? '') }}" placeholder="0-20" class="input-crit w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:outline-none focus:border-cyan-500 font-semibold text-center">
                                    </td>
                                    <td class="px-2 py-3">
                                        <input type="text" name="scores[{{ $team->id }}][time_recorded]" value="{{ $score?->time_recorded ?? ($details['time_recorded'] ?? '') }}" placeholder="02:50" class="input-generic-time w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:outline-none focus:border-cyan-500 font-mono text-center">
                                    </td>
                                @elseif($category->scoring_type == 'multi_criteria')
                                    <td class="px-4 py-3">
                                        <input type="number" step="0.01" name="scores[{{ $team->id }}][criteria_1]" value="{{ $details['criteria_1'] ?? ($details['grid_rubric']['criteria_1'] ?? '') }}" placeholder="{{ $category->criteria_schema[0] ?? 'Kriteria 1' }}" class="input-crit w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:outline-none focus:border-red-500 font-semibold">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="number" step="0.01" name="scores[{{ $team->id }}][criteria_2]" value="{{ $details['criteria_2'] ?? ($details['grid_rubric']['criteria_2'] ?? '') }}" placeholder="{{ $category->criteria_schema[1] ?? 'Kriteria 2' }}" class="input-crit w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:outline-none focus:border-red-500 font-semibold">
                                    </td>
                                    @if(isset($category->criteria_schema[2]))
                                        <td class="px-4 py-3">
                                            <input type="number" step="0.01" name="scores[{{ $team->id }}][criteria_3]" value="{{ $details['criteria_3'] ?? ($details['grid_rubric']['criteria_3'] ?? '') }}" placeholder="{{ $category->criteria_schema[2] ?? 'Kriteria 3' }}" class="input-crit w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:outline-none focus:border-red-500 font-semibold">
                                        </td>
                                    @endif
                                @elseif($category->scoring_type == 'social_engagement')
                                    <td class="px-4 py-3">
                                        <div class="relative">
                                            <input type="number" min="0" step="1" name="scores[{{ $team->id }}][likes]" value="{{ $details['likes'] ?? '' }}" placeholder="0" class="input-likes w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:outline-none focus:border-red-500 font-bold font-mono text-center">
                                            <span class="text-[9px] text-slate-400 block text-center mt-0.5 font-semibold">1 like = 1 poin</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="relative">
                                            <input type="number" min="0" step="1" name="scores[{{ $team->id }}][stickers]" value="{{ $details['stickers'] ?? '' }}" placeholder="0" class="input-stickers w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:outline-none focus:border-red-500 font-bold font-mono text-center">
                                            <span class="text-[9px] text-purple-600 block text-center mt-0.5 font-bold">1 stiker = 2 poin</span>
                                        </div>
                                    </td>
                                @elseif($isTandu)
                                    <!-- Ketangkasan Tandu Specific Inputs -->
                                    <td class="px-4 py-3">
                                        <input type="number" step="0.01" name="scores[{{ $team->id }}][technical_score]" value="{{ $teamTechScore }}" placeholder="Contoh: 620" class="input-tandu-tech w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:outline-none focus:border-red-500 font-bold text-slate-800">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="text" name="scores[{{ $team->id }}][time_recorded]" value="{{ $teamTime }}" placeholder="05:44" class="input-tandu-time w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:outline-none focus:border-red-500 font-mono font-semibold">
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <div class="tandu-time-badge inline-flex items-center justify-center font-mono">
                                            @if($teamTimeScore !== null)
                                                @if($teamTimePenalty == 0)
                                                    <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold text-xs" title="Tepat Waktu (<= 06:55)">
                                                        +{{ $teamTimeScore }} <span class="text-[10px] text-emerald-600 font-normal">(0 Denda)</span>
                                                    </span>
                                                @else
                                                    <span class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 font-bold text-xs" title="Denda keterlambatan: {{ $teamTimePenalty }} poin">
                                                        +{{ $teamTimeScore }} <span class="text-[10px] text-rose-600 font-normal">(-{{ $teamTimePenalty }})</span>
                                                    </span>
                                                @endif
                                            @else
                                                <span class="text-slate-300 font-mono">-</span>
                                            @endif
                                        </div>
                                    </td>
                                @else
                                    <td class="px-4 py-3">
                                        <input type="number" step="0.01" name="scores[{{ $team->id }}][score]" value="{{ $details['score'] ?? ($details['practical_score'] ?? ($score?->final_score ?? '')) }}" placeholder="Nilai Murni" class="input-generic-score w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:outline-none focus:border-red-500 font-semibold">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="text" name="scores[{{ $team->id }}][time_recorded]" value="{{ $score?->time_recorded ?? ($details['time_recorded'] ?? '') }}" placeholder="00:04:42" class="input-generic-time w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:outline-none focus:border-red-500">
                                    </td>
                                @endif

                                <!-- Final Score Input (Auto calculated / Manual Override) -->
                                <td class="px-4 py-3 text-right">
                                    <input type="number" step="0.01" name="scores[{{ $team->id }}][manual_final_score]" value="{{ $score?->final_score ?? '' }}" placeholder="Auto" class="input-final-score w-28 p-2 bg-white border border-slate-300 font-mono font-black text-right text-xs rounded-lg text-red-600 focus:outline-none focus:border-red-500 shadow-sm">
                                </td>

                                <!-- Ranking Column -->
                                <td class="px-4 py-3 text-center font-bold rank-cell border-l border-slate-100 bg-slate-50/50">
                                    @if($isPrelim && $category->has_rounds)
                                        @if($score?->rank && $score->rank <= 9)
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 font-black text-xs border border-emerald-300 shadow-2xs">
                                                <i class="fa-solid fa-circle-check text-emerald-600"></i> Top {{ $score->rank }} (Lolos Semifinal)
                                            </span>
                                        @elseif($score?->rank)
                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-slate-100 text-slate-500 font-bold text-xs border border-slate-200">{{ $score->rank }}</span>
                                        @else
                                            <span class="text-slate-300 font-mono">-</span>
                                        @endif
                                    @elseif($score?->rank == 1)
                                        @if($isFinal)
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-gradient-to-r from-amber-500 to-yellow-400 text-slate-950 font-black text-xs shadow-md border border-amber-300">
                                                <i class="fa-solid fa-trophy text-amber-100"></i> Juara 1 (Emas)
                                            </span>
                                        @else
                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-purple-600 text-white font-black text-xs shadow-md">1</span>
                                        @endif
                                    @elseif($score?->rank == 2)
                                        @if($isFinal)
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-gradient-to-r from-slate-200 to-slate-100 text-slate-800 font-black text-xs shadow-sm border border-slate-300">
                                                <i class="fa-solid fa-medal text-slate-500"></i> Juara 2 (Perak)
                                            </span>
                                        @else
                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-amber-500 text-white font-black text-xs shadow-md">2</span>
                                        @endif
                                    @elseif($score?->rank == 3)
                                        @if($isFinal)
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-gradient-to-r from-amber-700 to-amber-600 text-white font-black text-xs shadow-sm border border-amber-500">
                                                <i class="fa-solid fa-medal text-amber-300"></i> Juara 3 (Perunggu)
                                            </span>
                                        @else
                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-orange-400 text-white font-black text-xs shadow-md" title="Juara 3">3</span>
                                        @endif
                                    @elseif($score?->rank == 4 && !$category->has_rounds)
                                        <span class="inline-flex items-center justify-center px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 font-black text-[11px] border border-blue-200" title="Juara Harapan 1">Harapan 1</span>
                                    @elseif($score?->rank == 5 && !$category->has_rounds)
                                        <span class="inline-flex items-center justify-center px-2 py-0.5 rounded-full bg-cyan-100 text-cyan-800 font-black text-[11px] border border-cyan-200" title="Juara Harapan 2">Harapan 2</span>
                                    @elseif($score?->rank)
                                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-slate-200 text-slate-800 font-bold text-xs border border-slate-300">{{ $score->rank }}</span>
                                    @else
                                        <span class="text-slate-300 font-mono">-</span>
                                    @endif
                                </td>

                                <!-- Action: Clear Row & Remove Team -->
                                <td class="px-3 py-3 text-center border-l border-slate-100">
                                    <div class="flex items-center justify-center gap-1">
                                        @if($isGridPP || $isPRS || $isGridMewarnai || $isGridLKTR)
                                            <a href="{{ route('admin.competition-scores.grid', ['category' => $category->id, 'team_id' => $team->id]) }}" class="w-7 h-7 rounded-lg bg-pink-50 hover:bg-pink-600 text-pink-600 hover:text-white border border-pink-200 inline-flex items-center justify-center transition shadow-2xs" title="Buka Grid Nilai Juri untuk regu ini">
                                                <i class="fa-solid {{ $isGridMewarnai ? 'fa-palette' : ($isPRS ? 'fa-heart-pulse' : ($isGridLKTR ? 'fa-bed' : 'fa-table-cells')) }} text-[11px]"></i>
                                            </a>
                                        @endif
                                        <button type="button" onclick="clearRowInput(this)" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-amber-50 text-slate-400 hover:text-amber-600 hover:border-amber-200 border border-slate-200 inline-flex items-center justify-center transition shadow-2xs" title="Kosongkan input nomor urut ini">
                                            <i class="fa-solid fa-rotate-left text-[11px]"></i>
                                        </button>
                                        <button type="button" onclick="confirmDeleteTeam('{{ route('admin.competition-scores.remove-team', [$category->id, $team->id]) }}', '{{ addslashes($team->team_name) }}')" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-rose-50 text-slate-400 hover:text-rose-600 hover:border-rose-200 border border-slate-200 inline-flex items-center justify-center transition shadow-2xs" title="Hapus regu ini dari lembar penilaian">
                                            <i class="fa-solid fa-trash-can text-[11px]"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center py-10 text-slate-400">
                                    @if($isFinal)
                                        <div class="space-y-2 max-w-md mx-auto">
                                            <div class="text-amber-500 text-3xl"><i class="fa-solid fa-hourglass-half"></i></div>
                                            <div class="font-extrabold text-sm text-slate-700">Belum Ada Regu Finalis</div>
                                            <p class="text-xs text-slate-500">
                                                Babak 2 - Semi Final belum selesai dinilai. Begitu nilai semifinal disimpan, 3 regu Juara Termin akan otomatis tampil di sini.
                                            </p>
                                            <div class="pt-2">
                                                <a href="{{ route('admin.competition-scores.input', ['category' => $category->id, 'round' => 'Babak 2 - Semi Final']) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white font-bold text-xs shadow transition">
                                                    Buka Babak 2 - Semi Final &rarr;
                                                </a>
                                            </div>
                                        </div>
                                    @else
                                        Belum ada peserta yang terdaftar di cabang lomba ini.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-6 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row justify-between items-center gap-4">
                <div class="text-xs text-slate-500 flex items-center gap-2">
                    <i class="fa-solid fa-circle-info text-blue-500"></i>
                    <span>Klik <strong>Simpan & Hitung Peringkat</strong> untuk memperbarui skor dan peringkat juara secara permanen ke proyektor dan halaman publik.</span>
                </div>
                <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                    <button type="button" onclick="clearAllFormInputs()" class="w-full sm:w-auto bg-slate-200 hover:bg-slate-300 text-slate-700 font-extrabold text-xs px-5 py-3 rounded-xl transition flex items-center justify-center gap-1.5 shadow-sm">
                        <i class="fa-solid fa-arrows-rotate text-blue-600"></i> Kosongkan Form (Refresh)
                    </button>
                    <button type="submit" class="w-full sm:w-auto bg-red-600 hover:bg-red-700 text-white font-extrabold text-xs px-8 py-3 rounded-xl shadow-lg shadow-red-900/20 transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan & Hitung Peringkat Otomatis
                    </button>
                </div>
            </div>
        @endif
    </form>

    @if($isSemiFinal)
        <!-- Flexible Termin Modal (Pot Drawing & Manual Assignments) -->
        <div id="flexible-termin-modal" class="hidden bg-slate-900/60 fixed inset-0 z-50 flex items-center justify-center p-4 backdrop-blur-xs">
            <div class="bg-white rounded-2xl max-w-2xl w-full shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[92vh]">
                <!-- Modal Header -->
                <div class="p-5 bg-slate-900 text-white flex items-center justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-indigo-500 text-white">
                                PMR {{ $category->level }} &bull; Semifinal
                            </span>
                            <span id="pot-draw-feedback" class="hidden text-[10px] font-bold text-amber-300 bg-amber-950/80 px-2 py-0.5 rounded border border-amber-500/40 animate-pulse"></span>
                        </div>
                        <h3 class="font-black text-base text-white mt-1">Pembagian Termin Fleksibel (Babak Semifinal)</h3>
                        <p class="text-xs text-slate-400">Atur penempatan regu ke Termin 1, 2, atau 3 secara manual atau menggunakan pengundian sistem pot.</p>
                    </div>
                    <button type="button" onclick="closeFlexibleModal()" class="text-slate-400 hover:text-white p-1 cursor-pointer">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                <!-- Quick Action Bar & Live Counters -->
                <div class="p-4 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <div class="flex items-center gap-2 w-full sm:w-auto">
                        <button type="button" onclick="applyModalPotDrawing()" class="flex-1 sm:flex-initial bg-gradient-to-r from-amber-500 to-yellow-500 hover:from-amber-600 hover:to-yellow-600 text-slate-950 font-black text-xs px-3.5 py-2 rounded-xl shadow-xs transition flex items-center justify-center gap-1.5 cursor-pointer">
                            <i class="fa-solid fa-dice text-sm"></i> Acak / Undi (Sistem Pot)
                        </button>
                        <button type="button" onclick="applyModalSnakeSeeding()" class="flex-1 sm:flex-initial bg-slate-200 hover:bg-slate-300 text-slate-800 font-extrabold text-xs px-3.5 py-2 rounded-xl transition flex items-center justify-center gap-1.5 cursor-pointer">
                            <i class="fa-solid fa-wand-magic-sparkles text-indigo-600"></i> Snake Seeding
                        </button>
                    </div>

                    <!-- Live Counters -->
                    <div class="flex items-center gap-1.5 text-xs font-bold w-full sm:w-auto justify-end">
                        <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-300 flex items-center gap-1">
                            T1: <strong id="counter-t1" class="font-black">0</strong>/3
                        </span>
                        <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-800 border border-blue-300 flex items-center gap-1">
                            T2: <strong id="counter-t2" class="font-black">0</strong>/3
                        </span>
                        <span class="px-2.5 py-1 rounded-lg bg-purple-50 text-purple-800 border border-purple-300 flex items-center gap-1">
                            T3: <strong id="counter-t3" class="font-black">0</strong>/3
                        </span>
                    </div>
                </div>

                <!-- Modal Body: Table of Qualified Teams -->
                <form action="{{ route('admin.competition-scores.assign-termins', $category->id) }}" method="POST" id="flexible-termin-form" class="overflow-y-auto flex-grow p-5 space-y-3">
                    @csrf
                    <input type="hidden" name="round_name" value="{{ $round }}">
                    <input type="hidden" name="mode" value="manual">

                    <div class="space-y-2">
                        @php
                            $modalTeams = $qualifiedTeams->isNotEmpty() ? $qualifiedTeams->take(9) : $teams->take(9);
                        @endphp

                        @foreach($modalTeams as $mIdx => $mTeam)
                            @php
                                $mScore = $scores->get($mTeam->id);
                                $mDetails = is_array($mScore?->score_details) ? $mScore->score_details : (json_decode($mScore?->score_details ?? '', true) ?? []);
                                $currentTermin = $mDetails['termin'] ?? (($mIdx % 3) + 1);

                                // Pot categorization (Rank 1-3: Pot 1, 4-6: Pot 2, 7-9: Pot 3)
                                $potNum = ($mIdx < 3) ? 1 : (($mIdx < 6) ? 2 : 3);
                                $potLabel = ($potNum == 1) ? 'Pot 1 (Unggulan)' : (($potNum == 2) ? 'Pot 2 (Menengah)' : 'Pot 3 (Kuda Hitam)');
                                $potColor = ($potNum == 1) ? 'text-amber-700 bg-amber-50 border-amber-200' : (($potNum == 2) ? 'text-blue-700 bg-blue-50 border-blue-200' : 'text-emerald-700 bg-emerald-50 border-emerald-200');
                            @endphp

                            <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-3 modal-team-row" data-team-id="{{ $mTeam->id }}" data-pot="{{ $potNum }}" data-school="{{ strtoupper($mTeam->registration?->school_name ?? $mTeam->team_name) }}">
                                <div class="flex items-center gap-3">
                                    <div class="w-6 h-6 rounded-lg bg-slate-200 text-slate-800 font-mono font-black text-xs flex items-center justify-center shrink-0">
                                        {{ $mIdx + 1 }}
                                    </div>
                                    <div>
                                        <div class="font-extrabold text-slate-900 text-xs flex items-center gap-2 flex-wrap">
                                            <span>{{ $mTeam->team_name }}</span>
                                            <span class="text-[10px] font-black px-1.5 py-0.5 rounded border {{ $potColor }}">
                                                {{ $potLabel }}
                                            </span>
                                            @if($mTeam->prelim_rank)
                                                <span class="text-[10px] font-bold text-slate-500">Rank {{ $mTeam->prelim_rank }}</span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-slate-500 truncate">{{ $mTeam->registration?->school_name }}</div>
                                    </div>
                                </div>

                                <!-- 3 Termin Selector Pills -->
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <label class="cursor-pointer select-none">
                                        <input type="radio" name="assignments[{{ $mTeam->id }}]" value="1" {{ $currentTermin == 1 ? 'checked' : '' }} onchange="updateTerminCounters()" class="sr-only peer">
                                        <span class="px-3 py-1.5 rounded-lg text-xs font-bold border border-slate-300 text-slate-600 bg-white peer-checked:bg-emerald-600 peer-checked:text-white peer-checked:border-emerald-600 transition inline-block">
                                            Termin 1
                                        </span>
                                    </label>
                                    <label class="cursor-pointer select-none">
                                        <input type="radio" name="assignments[{{ $mTeam->id }}]" value="2" {{ $currentTermin == 2 ? 'checked' : '' }} onchange="updateTerminCounters()" class="sr-only peer">
                                        <span class="px-3 py-1.5 rounded-lg text-xs font-bold border border-slate-300 text-slate-600 bg-white peer-checked:bg-blue-600 peer-checked:text-white peer-checked:border-blue-600 transition inline-block">
                                            Termin 2
                                        </span>
                                    </label>
                                    <label class="cursor-pointer select-none">
                                        <input type="radio" name="assignments[{{ $mTeam->id }}]" value="3" {{ $currentTermin == 3 ? 'checked' : '' }} onchange="updateTerminCounters()" class="sr-only peer">
                                        <span class="px-3 py-1.5 rounded-lg text-xs font-bold border border-slate-300 text-slate-600 bg-white peer-checked:bg-purple-600 peer-checked:text-white peer-checked:border-purple-600 transition inline-block">
                                            Termin 3
                                        </span>
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Modal Actions -->
                    <div class="pt-4 border-t border-slate-200 flex flex-col sm:flex-row justify-end items-center gap-2">
                        <button type="button" onclick="closeFlexibleModal()" class="w-full sm:w-auto px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" class="w-full sm:w-auto px-6 py-2.5 bg-red-600 hover:bg-red-700 text-white font-extrabold text-xs rounded-xl shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
                            <i class="fa-solid fa-check"></i> Terapkan Pembagian Termin & Tampilkan di Lembar Skor
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

</div>

<!-- Client-Side Live Formula & Dynamic Real-Time Ranking Script -->
<script>
window.switchAddTab = function(tab) {
    const secVerified = document.getElementById('section-verified');
    const secOts = document.getElementById('section-ots');
    const btnVerified = document.getElementById('tab-btn-verified');
    const btnOts = document.getElementById('tab-btn-ots');

    if (tab === 'verified') {
        secVerified.classList.remove('hidden');
        secOts.classList.add('hidden');
        btnVerified.className = 'pb-2.5 text-xs font-black border-b-2 border-red-600 text-red-600 transition flex items-center gap-1.5';
        btnOts.className = 'pb-2.5 text-xs font-bold border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition flex items-center gap-1.5';
    } else {
        secVerified.classList.add('hidden');
        secOts.classList.remove('hidden');
        btnOts.className = 'pb-2.5 text-xs font-black border-b-2 border-red-600 text-red-600 transition flex items-center gap-1.5';
        btnVerified.className = 'pb-2.5 text-xs font-bold border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition flex items-center gap-1.5';
    }
};

window.setLabel = function(val) {
    const input = document.getElementById('verified_team_label');
    if (input) input.value = val;
};

// Semifinal Termin Modal & Allocation Functions
window.confirmAutoTermin = function() {
    if (confirm("Terapkan Pembagian Termin Otomatis (Metode Snake Seeding Berimbang) untuk 9 regu terbaik?\n\n- Termin 1: Peringkat 1, 6, 7\n- Termin 2: Peringkat 2, 5, 8\n- Termin 3: Peringkat 3, 4, 9\n\n*Regu dari sekolah yang sama otomatis dipisahkan ke termin berbeda.")) {
        const form = document.getElementById('auto-termin-form');
        if (form) form.submit();
    }
};

window.openFlexibleModal = function() {
    const modal = document.getElementById('flexible-termin-modal');
    if (modal) {
        modal.classList.remove('hidden');
        window.updateTerminCounters();
    }
};

window.closeFlexibleModal = function() {
    const modal = document.getElementById('flexible-termin-modal');
    if (modal) modal.classList.add('hidden');
};

window.applyModalSnakeSeeding = function() {
    const rows = Array.from(document.querySelectorAll('.modal-team-row'));
    const pattern = [1, 2, 3, 3, 2, 1, 1, 2, 3];
    rows.forEach((row, idx) => {
        const tNum = pattern[idx] || ((idx % 3) + 1);
        const rad = row.querySelector(`input[type="radio"][value="${tNum}"]`);
        if (rad) rad.checked = true;
    });
    window.updateTerminCounters();
    const fb = document.getElementById('pot-draw-feedback');
    if (fb) {
        fb.classList.remove('hidden');
        fb.innerText = '⚡ Snake Seeding Diterapkan!';
        setTimeout(() => fb.classList.add('hidden'), 2500);
    }
};

window.applyModalPotDrawing = function() {
    const rows = Array.from(document.querySelectorAll('.modal-team-row'));
    if (rows.length === 0) return;

    const pot1 = rows.slice(0, 3);
    const pot2 = rows.slice(3, 6);
    const pot3 = rows.slice(6, 9);

    const shuffle = arr => arr.slice().sort(() => Math.random() - 0.5);

    const sPot1 = shuffle(pot1);
    const sPot2 = shuffle(pot2);
    const sPot3 = shuffle(pot3);

    [1, 2, 3].forEach((tNum, idx) => {
        if (sPot1[idx]) {
            const rad = sPot1[idx].querySelector(`input[type="radio"][value="${tNum}"]`);
            if (rad) rad.checked = true;
        }
        if (sPot2[idx]) {
            const rad = sPot2[idx].querySelector(`input[type="radio"][value="${tNum}"]`);
            if (rad) rad.checked = true;
        }
        if (sPot3[idx]) {
            const rad = sPot3[idx].querySelector(`input[type="radio"][value="${tNum}"]`);
            if (rad) rad.checked = true;
        }
    });

    window.updateTerminCounters();
    const fb = document.getElementById('pot-draw-feedback');
    if (fb) {
        fb.classList.remove('hidden');
        fb.innerText = '🎲 Undian Sistem Pot Berhasil!';
        setTimeout(() => fb.classList.add('hidden'), 2500);
    }
};

window.updateTerminCounters = function() {
    const counts = { 1: 0, 2: 0, 3: 0 };
    document.querySelectorAll('.modal-team-row input[type="radio"]:checked').forEach(rad => {
        const val = parseInt(rad.value, 10);
        if (counts[val] !== undefined) counts[val]++;
    });

    [1, 2, 3].forEach(tNum => {
        const el = document.getElementById(`counter-t${tNum}`);
        if (el) {
            el.innerText = counts[tNum];
            const parent = el.parentElement;
            if (counts[tNum] === 3) {
                parent.className = 'px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-900 border border-emerald-400 font-black flex items-center gap-1';
            } else {
                parent.className = 'px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-300 font-bold flex items-center gap-1';
            }
        }
    });
};

window.recalcTerminRanks = function(terminNum) {
    const section = document.querySelector(`.termin-section[data-termin="${terminNum}"]`);
    if (!section) return;

    const rows = Array.from(section.querySelectorAll('.team-row'));
    const scoredRows = rows.map(row => {
        const scoreInput = row.querySelector('.input-termin-score') || row.querySelector('.input-generic-score');
        const finalInput = row.querySelector('.input-final-score');
        let val = parseFloat(finalInput?.value);
        if (isNaN(val) && scoreInput && scoreInput.value !== '') {
            val = parseFloat(scoreInput.value);
            if (!isNaN(val) && finalInput) finalInput.value = val;
        }
        return {
            row: row,
            score: isNaN(val) ? -999999 : val,
            hasScore: !isNaN(val) && (scoreInput?.value !== '' || finalInput?.value !== '')
        };
    });

    scoredRows.sort((a, b) => b.score - a.score);

    let rank = 1;
    scoredRows.forEach(item => {
        const cell = item.row.querySelector('.rank-cell');
        if (!cell) return;

        if (!item.hasScore) {
            cell.innerHTML = '<span class="text-slate-400 font-mono">-</span>';
            item.row.classList.remove('bg-amber-50/60');
            return;
        }

        if (rank === 1) {
            cell.innerHTML = `<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-gradient-to-r from-amber-500 to-yellow-500 text-white font-black text-xs shadow-md"><i class="fa-solid fa-trophy text-amber-100"></i> Peringkat 1 (Lolos Final)</span>`;
            item.row.classList.add('bg-amber-50/60');
        } else if (rank === 2) {
            cell.innerHTML = `<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-slate-200 text-slate-800 font-bold text-xs border border-slate-300"><i class="fa-solid fa-medal text-slate-500"></i> Peringkat 2</span>`;
            item.row.classList.remove('bg-amber-50/60');
        } else if (rank === 3) {
            cell.innerHTML = `<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 font-bold text-xs border border-amber-300"><i class="fa-solid fa-medal text-amber-700"></i> Peringkat 3</span>`;
            item.row.classList.remove('bg-amber-50/60');
        } else {
            cell.innerHTML = `<span class="font-bold text-slate-600 text-xs">Peringkat ${rank}</span>`;
            item.row.classList.remove('bg-amber-50/60');
        }
        rank++;
    });
};

window.confirmDeleteTeam = function(actionUrl, teamName) {
    if (confirm(`Hapus regu "${teamName}" dari lembar penilaian cabang ini?`)) {
        const form = document.getElementById('delete-team-form');
        form.action = actionUrl;
        form.submit();
    }
};

// Expose global helper for clearing a single row
window.clearRowInput = function(btn) {
    const row = btn.closest('.team-row');
    if (!row) return;

    row.querySelectorAll('input').forEach(input => {
        if (input.type === 'checkbox') {
            input.checked = false;
        } else {
            input.value = '';
        }
    });

    const timeBadge = row.querySelector('.tandu-time-badge');
    if (timeBadge) {
        timeBadge.innerHTML = '<span class="text-slate-300 font-mono">-</span>';
    }

    const rankCell = row.querySelector('.rank-cell');
    if (rankCell) {
        rankCell.innerHTML = '<span class="text-slate-300 font-mono">-</span>';
    }

    row.classList.remove('bg-purple-50/40', 'bg-purple-50/60', 'font-bold');

    // Automatically recalculate remaining rows' ranks
    if (typeof window.recalculateAllRanks === 'function') {
        window.recalculateAllRanks();
    }
};

// Expose global helper for clearing all inputs
window.clearAllFormInputs = function() {
    if (!confirm('Kosongkan semua inputan nilai dan waktu pada form ini?')) {
        return;
    }

    document.querySelectorAll('#scoring-tbody input').forEach(input => {
        if (input.type === 'checkbox') {
            input.checked = false;
        } else {
            input.value = '';
        }
    });

    document.querySelectorAll('.tandu-time-badge').forEach(badge => {
        badge.innerHTML = '<span class="text-slate-300 font-mono">-</span>';
    });

    document.querySelectorAll('.rank-cell').forEach(cell => {
        cell.innerHTML = '<span class="text-slate-300 font-mono">-</span>';
    });

    document.querySelectorAll('.team-row').forEach(row => {
        row.classList.remove('bg-purple-50/40', 'bg-purple-50/60', 'font-bold', 'bg-slate-100', 'opacity-60');
    });

    if (typeof window.recalculateAllRanks === 'function') {
        window.recalculateAllRanks();
    }
};

window.confirmResetDatabase = function() {
    if (confirm('PERINGATAN: Apakah Anda yakin ingin menghapus seluruh nilai & peringkat yang tersimpan di database untuk cabang lomba ini? Data yang dihapus tidak dapat dikembalikan.')) {
        document.getElementById('reset-database-form').submit();
    }
};

document.addEventListener('DOMContentLoaded', function() {
    const isTanduCategory = {{ $isTandu ? 'true' : 'false' }};
    const isFinalRound = {{ $isFinal ? 'true' : 'false' }};
    const isPrelimRound = {{ ($isPrelim && $category->has_rounds) ? 'true' : 'false' }};
    const hasRoundsCategory = {{ $category->has_rounds ? 'true' : 'false' }};
    const isPracticalCategory = {{ $isPertolonganPertama ? 'true' : 'false' }};
    const isWrittenCategory = {{ $isOlimpiade ? 'true' : 'false' }};
    const scoringType = "{{ $category->scoring_type }}";

    function parseTimeToSeconds(timeStr) {
        if (!timeStr) return null;
        timeStr = timeStr.trim();
        if (!timeStr) return null;

        // Raw numeric seconds
        if (!isNaN(timeStr) && !timeStr.includes(':') && !timeStr.includes('.')) {
            return parseInt(timeStr, 10);
        }

        const isAmPm = /am|pm/i.test(timeStr);
        const cleanStr = timeStr.replace(/[^0-9:.]/g, '');

        if (cleanStr.includes(':')) {
            const parts = cleanStr.split(':').map(Number);
            if (parts.length === 2) {
                return (parts[0] * 60) + parts[1];
            } else if (parts.length === 3) {
                let h = parts[0];
                let m = parts[1];
                let s = parts[2];
                if (isAmPm && h === 12) {
                    h = 0;
                }
                return (h * 3600) + (m * 60) + s;
            }
        } else if (cleanStr.includes('.')) {
            const parts = cleanStr.split('.').map(Number);
            if (parts.length === 2) {
                return (parts[0] * 60) + parts[1];
            }
        }

        return null;
    }

    function calculateTandu(techVal, timeStr) {
        const tech = parseFloat(techVal) || 0;
        const seconds = parseTimeToSeconds(timeStr);

        if (seconds === null) {
            return {
                tech: tech,
                seconds: null,
                penalty: 0,
                timeScore: 0,
                finalScore: tech,
                hasTime: false
            };
        }

        const limitSeconds = 415; // 06:55
        const excess = Math.max(0, seconds - limitSeconds);
        let penalty = 0;
        if (excess > 0) {
            const intervals = Math.ceil(excess / 15);
            penalty = intervals * 10;
        }

        const timeScore = 300 - penalty;
        const finalScore = tech + timeScore;

        return {
            tech: tech,
            seconds: seconds,
            excess: excess,
            penalty: penalty,
            timeScore: timeScore,
            finalScore: finalScore,
            hasTime: true
        };
    }

    // Dynamic Rank Recalculation across all rows
    window.recalculateAllRanks = function() {
        const rows = Array.from(document.querySelectorAll('.team-row'));
        const rowData = rows.map(row => {
            const finalInput = row.querySelector('.input-final-score');
            const scoreVal = finalInput ? parseFloat(finalInput.value) : NaN;
            const timeInput = row.querySelector('.input-tandu-time') 
                || row.querySelector('.input-practical-time') 
                || row.querySelector('.input-written-time') 
                || row.querySelector('input[name*="time_recorded"]');
            const timeStr = timeInput ? timeInput.value : '';
            const seconds = parseTimeToSeconds(timeStr) ?? 999999;
            const hasScore = !isNaN(scoreVal) && finalInput.value.trim() !== '' && scoreVal > 0;

            return {
                row: row,
                score: hasScore ? scoreVal : -999999,
                seconds: seconds,
                hasScore: hasScore
            };
        });

        // Filter and sort active rows from highest score to lowest, tiebreak with lowest seconds
        const scoredRows = rowData.filter(d => d.hasScore);
        scoredRows.sort((a, b) => {
            if (b.score !== a.score) {
                return b.score - a.score;
            }
            return a.seconds - b.seconds;
        });

        // Assign rank badges
        rowData.forEach(d => {
            const rankIndex = scoredRows.indexOf(d);
            const rankCell = d.row.querySelector('.rank-cell');
            if (!rankCell) return;

            if (rankIndex !== -1) {
                const rank = rankIndex + 1;
                let badgeHtml = '';
                if (isPrelimRound) {
                    if (rank <= 9) {
                        badgeHtml = `<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 font-black text-xs border border-emerald-300 shadow-2xs"><i class="fa-solid fa-circle-check text-emerald-600"></i> Top ${rank} (Lolos Semifinal)</span>`;
                        d.row.classList.add('bg-emerald-50/40');
                    } else {
                        badgeHtml = `<span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-slate-100 text-slate-500 font-bold text-xs border border-slate-200">${rank}</span>`;
                        d.row.classList.remove('bg-emerald-50/40');
                    }
                } else if (isFinalRound) {
                    if (rank === 1) {
                        badgeHtml = '<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-gradient-to-r from-amber-500 to-yellow-400 text-slate-950 font-black text-xs shadow-md border border-amber-300"><i class="fa-solid fa-trophy text-amber-100"></i> Juara 1 (Emas)</span>';
                        d.row.classList.add('bg-amber-50/60');
                    } else if (rank === 2) {
                        badgeHtml = '<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-gradient-to-r from-slate-200 to-slate-100 text-slate-800 font-black text-xs shadow-sm border border-slate-300"><i class="fa-solid fa-medal text-slate-500"></i> Juara 2 (Perak)</span>';
                        d.row.classList.remove('bg-amber-50/60');
                    } else if (rank === 3) {
                        badgeHtml = '<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-gradient-to-r from-amber-700 to-amber-600 text-white font-black text-xs shadow-sm border border-amber-500"><i class="fa-solid fa-medal text-amber-300"></i> Juara 3 (Perunggu)</span>';
                        d.row.classList.remove('bg-amber-50/60');
                    } else {
                        badgeHtml = `<span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-slate-200 text-slate-800 font-bold text-xs border border-slate-300">${rank}</span>`;
                        d.row.classList.remove('bg-amber-50/60');
                    }
                } else {
                    if (rank === 1) {
                        badgeHtml = '<span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-purple-600 text-white font-black text-xs shadow-md">1</span>';
                        d.row.classList.add('bg-purple-50/40');
                    } else if (rank === 2) {
                        badgeHtml = '<span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-amber-500 text-white font-black text-xs shadow-md">2</span>';
                        d.row.classList.remove('bg-purple-50/40');
                    } else if (rank === 3) {
                        badgeHtml = '<span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-orange-400 text-white font-black text-xs shadow-md" title="Juara 3">3</span>';
                        d.row.classList.remove('bg-purple-50/40');
                    } else if (rank === 4 && !hasRoundsCategory) {
                        badgeHtml = '<span class="inline-flex items-center justify-center px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 font-black text-[11px] border border-blue-200" title="Juara Harapan 1">Harapan 1</span>';
                        d.row.classList.remove('bg-purple-50/40');
                    } else if (rank === 5 && !hasRoundsCategory) {
                        badgeHtml = '<span class="inline-flex items-center justify-center px-2 py-0.5 rounded-full bg-cyan-100 text-cyan-800 font-black text-[11px] border border-cyan-200" title="Juara Harapan 2">Harapan 2</span>';
                        d.row.classList.remove('bg-purple-50/40');
                    } else {
                        badgeHtml = `<span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-slate-200 text-slate-800 font-bold text-xs border border-slate-300">${rank}</span>`;
                        d.row.classList.remove('bg-purple-50/40');
                    }
                }
                rankCell.innerHTML = badgeHtml;
            } else {
                rankCell.innerHTML = '<span class="text-slate-300 font-mono">-</span>';
                d.row.classList.remove('bg-purple-50/40', 'bg-amber-50/60', 'bg-emerald-50/40');
            }
        });
    };

    // Attach listeners to all team rows
    document.querySelectorAll('.team-row').forEach(row => {
        const finalInput = row.querySelector('.input-final-score');

        if (isTanduCategory) {
            const techInput = row.querySelector('.input-tandu-tech');
            const timeInput = row.querySelector('.input-tandu-time');
            const badgeContainer = row.querySelector('.tandu-time-badge');

            function updateTanduRow() {
                const techVal = techInput ? techInput.value : '';
                const timeVal = timeInput ? timeInput.value : '';

                if (techVal === '' && timeVal === '') {
                    if (badgeContainer) badgeContainer.innerHTML = '<span class="text-slate-300 font-mono">-</span>';
                    if (finalInput) finalInput.value = '';
                    window.recalculateAllRanks();
                    return;
                }

                const res = calculateTandu(techVal, timeVal);

                if (badgeContainer) {
                    if (!res.hasTime) {
                        badgeContainer.innerHTML = '<span class="text-slate-300 font-mono">-</span>';
                    } else if (res.penalty === 0) {
                        badgeContainer.innerHTML = `
                            <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold text-xs" title="Tepat Waktu (<= 06:55)">
                                +${res.timeScore} <span class="text-[10px] text-emerald-600 font-normal">(0 Denda)</span>
                            </span>
                        `;
                    } else {
                        badgeContainer.innerHTML = `
                            <span class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 font-bold text-xs" title="Lewat ${res.excess}s -> Denda ${res.penalty} poin">
                                +${res.timeScore} <span class="text-[10px] text-rose-600 font-normal">(-${res.penalty})</span>
                            </span>
                        `;
                    }
                }

                if (finalInput) {
                    finalInput.value = res.finalScore;
                }

                window.recalculateAllRanks();
            }

            if (techInput) techInput.addEventListener('input', updateTanduRow);
            if (timeInput) timeInput.addEventListener('input', updateTanduRow);

        } else if (isPracticalCategory || scoringType === 'practical_time') {
            const practicalInput = row.querySelector('.input-practical-score');
            const practicalTime = row.querySelector('.input-practical-time');

            function updatePracticalRow() {
                const p = parseFloat(practicalInput?.value || 0);
                if (finalInput) finalInput.value = practicalInput?.value ? p.toFixed(2) : '';
                window.recalculateAllRanks();
            }

            if (practicalInput) practicalInput.addEventListener('input', updatePracticalRow);
            if (practicalTime) practicalTime.addEventListener('input', window.recalculateAllRanks);

        } else if (isWrittenCategory || scoringType === 'written_time') {
            const writtenInput = row.querySelector('.input-written-score');
            const writtenTime = row.querySelector('.input-written-time');

            function updateWrittenRow() {
                const w = parseFloat(writtenInput?.value || 0);
                if (finalInput) finalInput.value = writtenInput?.value ? w.toFixed(2) : '';
                window.recalculateAllRanks();
            }

            if (writtenInput) writtenInput.addEventListener('input', updateWrittenRow);
            if (writtenTime) writtenTime.addEventListener('input', window.recalculateAllRanks);

        } else if (scoringType === 'written_practical_time') {
            const writtenInput = row.querySelector('.input-written-score');
            const practicalInput = row.querySelector('.input-practical-score');

            function updateLppRow() {
                const w = parseFloat(writtenInput?.value || 0);
                const p = parseFloat(practicalInput?.value || 0);
                const score = (w * 0.3) + ((p / 10) * 0.7);
                if (finalInput) finalInput.value = score.toFixed(2);
                window.recalculateAllRanks();
            }

            if (writtenInput) writtenInput.addEventListener('input', updateLppRow);
            if (practicalInput) practicalInput.addEventListener('input', updateLppRow);

        } else if (scoringType === 'multi_criteria' || {{ $isLKCT ? 'true' : 'false' }}) {
            const critInputs = row.querySelectorAll('.input-crit');

            function updateCritRow() {
                let total = 0;
                critInputs.forEach(inp => {
                    total += parseFloat(inp.value || 0);
                });
                if (finalInput) finalInput.value = total.toFixed(2);
                window.recalculateAllRanks();
            }

            critInputs.forEach(inp => inp.addEventListener('input', updateCritRow));

        } else if (scoringType === 'social_engagement') {
            const likesInput = row.querySelector('.input-likes');
            const stickersInput = row.querySelector('.input-stickers');

            function updateSocialRow() {
                const l = parseInt(likesInput?.value || 0, 10);
                const s = parseInt(stickersInput?.value || 0, 10);
                const score = (l * 1) + (s * 2);
                if (finalInput) finalInput.value = score;
                window.recalculateAllRanks();
            }

            if (likesInput) likesInput.addEventListener('input', updateSocialRow);
            if (stickersInput) stickersInput.addEventListener('input', updateSocialRow);
        } else if (row.querySelector('.input-prs-score')) {
            const prsScore = row.querySelector('.input-prs-score');
            function updatePrsRow() {
                if (finalInput && prsScore) finalInput.value = prsScore.value;
                window.recalculateAllRanks();
            }
            if (prsScore) prsScore.addEventListener('input', updatePrsRow);
        } else {
            const genericScore = row.querySelector('.input-generic-score');
            function updateGenericRow() {
                if (finalInput && genericScore) finalInput.value = genericScore.value;
                window.recalculateAllRanks();
            }
            if (genericScore) genericScore.addEventListener('input', updateGenericRow);
        }

        if (finalInput) {
            finalInput.addEventListener('input', window.recalculateAllRanks);
        }
    });

    // Real-time rank calculation for Semifinal Termin sections
    document.querySelectorAll('.termin-section').forEach(sec => {
        const tNum = sec.dataset.termin;
        sec.querySelectorAll('.input-termin-score, .input-final-score').forEach(inp => {
            inp.addEventListener('input', () => window.recalcTerminRanks(tNum));
        });
        window.recalcTerminRanks(tNum);
    });

    // Run initial rank calculation on page load
    window.recalculateAllRanks();
});
</script>
@endsection
