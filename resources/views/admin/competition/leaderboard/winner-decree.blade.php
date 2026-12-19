@extends('layouts.admin')

@section('title', 'SK Pengesahan Pemenang Lomba - ' . ($event->title ?? 'Sua Bhakti Berkarya IV'))
@section('page_title', 'Editor Template SK Pemenang & Lampiran (Multi-Tahun)')

@section('top_actions')
    <a href="{{ route('admin.competition-leaderboard.index', array_filter(['event_id' => $event->id])) }}" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2.5 rounded-xl font-bold text-xs transition flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Kembali ke Rekap Juara Umum
    </a>
@endsection

@section('content')
@php
    $config = $decree['config'];
    $headerInfo = $decree['header'];
    $signers = $config['signers'] ?? [];
    $menetapkanText = collect($config['menetapkan'] ?? [])
        ->map(fn ($item) => (!empty($item['label']) ? $item['label'] . ': ' : '') . ($item['text'] ?? ''))
        ->implode("\n");
    $exportParams = ['event_id' => $event->id];
@endphp

<div class="space-y-6" x-data="{ activeTab: 'menimbang', signer3Enabled: {{ count($signers) >= 3 ? 'true' : 'false' }} }">

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-5 py-4 rounded-2xl flex items-center gap-3 shadow-xs">
            <i class="fa-solid fa-circle-check text-emerald-500 text-xl shrink-0"></i>
            <div class="text-sm font-semibold">{{ session('success') }}</div>
        </div>
    @endif

    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-5 py-4 rounded-2xl flex items-center gap-3 shadow-xs">
            <i class="fa-solid fa-triangle-exclamation text-rose-500 text-xl shrink-0"></i>
            <div class="text-sm font-semibold">{{ $errors->first() }}</div>
        </div>
    @endif

    <!-- Top Multi-Edition Bar & Quick Export -->
    <div class="bg-white rounded-3xl p-5 border border-slate-200 shadow-xs flex flex-col xl:flex-row xl:items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-3">
            <span class="px-2.5 py-1 rounded-full bg-red-600 text-white text-[10px] font-black uppercase tracking-wider">
                TEMPLATE SK MULTI-TAHUN
            </span>
            <form method="GET" action="{{ route('admin.competition-leaderboard.winner-decree') }}" class="flex items-center gap-2">
                <label class="text-xs font-bold text-slate-500">Edisi Lomba:</label>
                <select name="event_id" onchange="this.form.submit()" class="rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-xs font-extrabold text-slate-900 focus:border-red-500 focus:outline-none cursor-pointer">
                    @foreach($allEvents as $ev)
                        <option value="{{ $ev->id }}" {{ $ev->id === $event->id ? 'selected' : '' }}>
                            {{ $ev->title }} {{ $ev->is_active ? '★ [AKTIF]' : '' }}
                        </option>
                    @endforeach
                </select>
            </form>

            @if($allEvents->count() > 1)
                <form method="POST" action="{{ route('admin.competition-leaderboard.winner-decree.copy') }}" class="flex items-center gap-1.5"
                    onsubmit="return confirm('Salin seluruh pengaturan Template SK dari edisi sumber ke edisi {{ $event->title }}?')">
                    @csrf
                    <input type="hidden" name="event_id" value="{{ $event->id }}">
                    <select name="source_event_id" required class="rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-[11px] font-bold text-slate-700 focus:outline-none">
                        <option value="">Salin Template dari Edisi...</option>
                        @foreach($allEvents->where('id', '!=', $event->id) as $srcEv)
                            <option value="{{ $srcEv->id }}">{{ $srcEv->title }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-[11px] border border-slate-300 transition cursor-pointer">
                        <i class="fa-regular fa-copy mr-1"></i> Salin
                    </button>
                </form>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('admin.competition-leaderboard.winner-decree.print', $exportParams) }}" target="_blank" class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-black text-white font-bold text-xs shadow-xs transition flex items-center gap-2">
                <i class="fa-solid fa-print"></i> Preview &amp; Cetak (A4)
            </a>
            <a href="{{ route('admin.competition-leaderboard.winner-decree.pdf', $exportParams) }}" class="px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-extrabold text-xs shadow-xs transition flex items-center gap-2">
                <i class="fa-solid fa-file-pdf"></i> Download PDF Resmi
            </a>
            <a href="{{ route('admin.competition-leaderboard.winner-decree.docx', $exportParams) }}" class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-xs shadow-xs transition flex items-center gap-2">
                <i class="fa-solid fa-file-word"></i> Download Word (.docx)
            </a>
        </div>
    </div>

    <!-- Form Editor Template SK Permanen Per Edisi -->
    <form method="POST" action="{{ route('admin.competition-leaderboard.winner-decree.save') }}" enctype="multipart/form-data" class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        @csrf
        <input type="hidden" name="event_id" value="{{ $event->id }}">

        <!-- KOLOM KIRI: KOP SURAT, IDENTITAS, REDAKSI KONSIDERANS & PENANDATANGAN -->
        <div class="xl:col-span-7 space-y-5">

            <!-- 1. Kop Surat / Header Resmi -->
            <div class="bg-white rounded-3xl p-5 border border-slate-200 shadow-xs space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-black text-sm text-slate-900 flex items-center gap-2">
                        <i class="fa-regular fa-image text-red-600"></i> 1. Kop Surat / Header Resmi (Bisa Ganti Per Tahun)
                    </h3>
                    @if($headerInfo['is_custom'])
                        <label class="inline-flex items-center gap-1.5 text-[11px] font-bold text-rose-600 cursor-pointer">
                            <input type="checkbox" name="reset_header_image" value="1" class="rounded border-rose-300 text-rose-600">
                            <span>Kembalikan ke Header PMI Default</span>
                        </label>
                    @endif
                </div>
                <div class="rounded-xl overflow-hidden border border-slate-200 bg-slate-50">
                    <img src="{{ $headerInfo['url'] }}" alt="Kop Surat Resmi" class="w-full h-auto block">
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="text-[11px] text-slate-500">Default memakai header PMI resmi persis file <code>SK PEMENANG LOMBA SBB IV.docx</code>.</span>
                    <label class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] border border-slate-300 cursor-pointer transition inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-upload"></i> Ganti Gambar Header (.PNG/.JPG)
                        <input type="file" name="header_image" accept="image/png,image/jpeg,image/webp" class="hidden">
                    </label>
                </div>
            </div>

            <!-- 2. Identitas & Redaksi Surat Keputusan -->
            <div class="bg-white rounded-3xl p-5 border border-slate-200 shadow-xs space-y-4">
                <h3 class="font-black text-sm text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-pen-nib text-red-600"></i> 2. Identitas &amp; Redaksi Surat Keputusan
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Nomor SK</label>
                        <input type="text" name="sk_number" value="{{ old('sk_number', $config['sk_number']) }}" required
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono font-bold text-slate-800 focus:border-red-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Kota Penetapan</label>
                        <input type="text" name="city" value="{{ old('city', $config['city']) }}" required
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-800 focus:border-red-500 focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Judul TENTANG (1 baris = 1 baris judul di SK)</label>
                        <textarea name="title_lines" rows="3" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-800 focus:border-red-500 focus:outline-none">{{ old('title_lines', implode("\n", $config['title_lines'] ?? [])) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Tanggal Penetapan</label>
                        <input type="text" name="decree_date" value="{{ old('decree_date', $config['decree_date']) }}" required
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-800 focus:border-red-500 focus:outline-none">
                    </div>
                </div>

                <!-- Tab Editor Konsiderans -->
                <div class="pt-1">
                    <div class="flex flex-wrap gap-1.5 border-b border-slate-200 pb-2 mb-3">
                        <button type="button" @click="activeTab = 'menimbang'" :class="activeTab === 'menimbang' ? 'bg-red-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'" class="px-3 py-1.5 rounded-lg text-xs font-extrabold transition cursor-pointer">Menimbang</button>
                        <button type="button" @click="activeTab = 'mengingat'" :class="activeTab === 'mengingat' ? 'bg-red-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'" class="px-3 py-1.5 rounded-lg text-xs font-extrabold transition cursor-pointer">Mengingat</button>
                        <button type="button" @click="activeTab = 'memperhatikan'" :class="activeTab === 'memperhatikan' ? 'bg-red-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'" class="px-3 py-1.5 rounded-lg text-xs font-extrabold transition cursor-pointer">Memperhatikan</button>
                        <button type="button" @click="activeTab = 'menetapkan'" :class="activeTab === 'menetapkan' ? 'bg-red-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'" class="px-3 py-1.5 rounded-lg text-xs font-extrabold transition cursor-pointer">Menetapkan</button>
                    </div>

                    <div x-show="activeTab === 'menimbang'">
                        <label class="block text-[11px] text-slate-500 mb-1">Tulis 1 poin per baris (penomoran 1, 2, 3 otomatis):</label>
                        <textarea name="menimbang" rows="4" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:border-red-500 focus:outline-none">{{ old('menimbang', implode("\n", $config['menimbang'] ?? [])) }}</textarea>
                    </div>
                    <div x-show="activeTab === 'mengingat'" x-cloak>
                        <label class="block text-[11px] text-slate-500 mb-1">Tulis 1 dasar hukum/organisasi per baris:</label>
                        <textarea name="mengingat" rows="4" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:border-red-500 focus:outline-none">{{ old('mengingat', implode("\n", $config['mengingat'] ?? [])) }}</textarea>
                    </div>
                    <div x-show="activeTab === 'memperhatikan'" x-cloak>
                        <label class="block text-[11px] text-slate-500 mb-1">Redaksi Memperhatikan:</label>
                        <textarea name="memperhatikan" rows="3" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:border-red-500 focus:outline-none">{{ old('memperhatikan', implode("\n", $config['memperhatikan'] ?? [])) }}</textarea>
                    </div>
                    <div x-show="activeTab === 'menetapkan'" x-cloak>
                        <label class="block text-[11px] text-slate-500 mb-1">Format <code>Label: Isi keputusan</code> (1 poin per baris, mis. <code>Pertama: ...</code>):</label>
                        <textarea name="menetapkan" rows="4" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:border-red-500 focus:outline-none">{{ old('menetapkan', $menetapkanText) }}</textarea>
                    </div>
                </div>
            </div>

            <!-- 3. Penandatangan SK (Fleksibel 2 atau 3 Pejabat) -->
            <div class="bg-white rounded-3xl p-5 border border-slate-200 shadow-xs space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-black text-sm text-slate-900 flex items-center gap-2">
                        <i class="fa-solid fa-signature text-red-600"></i> 3. Penandatangan SK (Fleksibel 2–3 Pejabat)
                    </h3>
                    <button type="button" @click="signer3Enabled = !signer3Enabled" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] border border-slate-200 transition cursor-pointer">
                        <span x-text="signer3Enabled ? '− Hapus Pejabat ke-3' : '+ Tambah Pejabat ke-3 (mis. Kepala Sekolah)'"></span>
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <!-- Pejabat 1 -->
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                        <div class="text-[10px] font-black uppercase text-slate-400">Pejabat 1 (Kiri)</div>
                        <input type="text" name="signer_roles[]" value="{{ $signers[0]['role'] ?? 'Pembina PMR,' }}" placeholder="Jabatan (mis. Pembina PMR,)" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-bold">
                        <input type="text" name="signer_names[]" value="{{ $signers[0]['name'] ?? '' }}" placeholder="Nama Lengkap & Gelar" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-extrabold">
                        <input type="text" name="signer_ids[]" value="{{ $signers[0]['id_number'] ?? '' }}" placeholder="NIP / NIS" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-mono">
                    </div>

                    <!-- Pejabat 2 -->
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                        <div class="text-[10px] font-black uppercase text-slate-400">Pejabat 2 (Kanan)</div>
                        <input type="text" name="signer_roles[]" value="{{ $signers[1]['role'] ?? 'Ketua Pelaksana,' }}" placeholder="Jabatan (mis. Ketua Pelaksana,)" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-bold">
                        <input type="text" name="signer_names[]" value="{{ $signers[1]['name'] ?? '' }}" placeholder="Nama Lengkap" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-extrabold">
                        <input type="text" name="signer_ids[]" value="{{ $signers[1]['id_number'] ?? '' }}" placeholder="NIP / NIS" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-mono">
                    </div>
                </div>

                <!-- Pejabat 3 (Opsional) -->
                <div x-show="signer3Enabled" x-cloak class="p-3.5 rounded-2xl bg-amber-50/50 border border-amber-200 space-y-2">
                    <div class="text-[10px] font-black uppercase text-amber-700">Pejabat 3 (Opsional — mis. Mengetahui Kepala Sekolah)</div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <input type="text" :disabled="!signer3Enabled" name="signer_roles[]" value="{{ $signers[2]['role'] ?? 'Kepala SMAN 1 Ciawi,' }}" placeholder="Jabatan" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-bold">
                        <input type="text" :disabled="!signer3Enabled" name="signer_names[]" value="{{ $signers[2]['name'] ?? '' }}" placeholder="Nama Lengkap & Gelar" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-extrabold">
                        <input type="text" :disabled="!signer3Enabled" name="signer_ids[]" value="{{ $signers[2]['id_number'] ?? '' }}" placeholder="NIP" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-mono">
                    </div>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN: PENGATURAN LAMPIRAN OTOMATIS + SIMPAN TEMPLATE -->
        <div class="xl:col-span-5 space-y-5">
            <div class="bg-white rounded-3xl p-5 border border-slate-200 shadow-xs space-y-4">
                <h3 class="font-black text-sm text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-database text-emerald-600"></i> 4. Pengaturan Lampiran Otomatis (Dari Database)
                </h3>

                <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs leading-relaxed">
                    <i class="fa-solid fa-circle-info text-emerald-600 mr-1"></i>
                    Daftar pemenang &amp; nama anggota regu <strong>otomatis ditarik dari database Edisi "{{ $event->title }}"</strong> (tidak perlu ketik manual, dan otomatis menyesuaikan bila cabang lomba bertambah/berkurang di tahun berikutnya).
                </div>

                <div class="space-y-3 text-xs">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Jumlah Peringkat Per Cabang Lomba:</label>
                        <select name="max_rank" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-xs font-bold text-slate-800 focus:border-red-500 focus:outline-none">
                            <option value="5" {{ (int) $config['max_rank'] === 5 ? 'selected' : '' }}>Juara 1–3 &amp; Harapan 1–2 (5 Baris — Sesuai DOCX Asli)</option>
                            <option value="3" {{ (int) $config['max_rank'] === 3 ? 'selected' : '' }}>Juara 1–3 Saja (3 Baris)</option>
                        </select>
                    </div>

                    <label class="flex items-center gap-2.5 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
                        <input type="checkbox" name="show_members" value="1" {{ $config['show_members'] ? 'checked' : '' }} class="w-4 h-4 rounded border-slate-300 text-red-600 focus:ring-red-500">
                        <span class="font-bold text-slate-700">Sertakan Kolom "Nama Peserta" dari Registrasi Regu</span>
                    </label>

                    <label class="flex items-center gap-2.5 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
                        <input type="checkbox" name="show_pmr_favorite" value="1" {{ $config['show_pmr_favorite'] ? 'checked' : '' }} class="w-4 h-4 rounded border-slate-300 text-red-600 focus:ring-red-500">
                        <span class="font-bold text-slate-700">Sertakan Tabel PMR Favorit (Madya &amp; Wira)</span>
                    </label>

                    <label class="flex items-center gap-2.5 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
                        <input type="checkbox" name="show_juara_umum" value="1" {{ $config['show_juara_umum'] ? 'checked' : '' }} class="w-4 h-4 rounded border-slate-300 text-red-600 focus:ring-red-500">
                        <span class="font-bold text-slate-700">Sertakan Tabel Juara Umum (Mula, Madya, Wira)</span>
                    </label>
                </div>

                <button type="submit" class="w-full py-3 rounded-xl bg-red-600 hover:bg-red-700 text-white font-black text-xs shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Template SK Permanen untuk Edisi Ini
                </button>
            </div>
        </div>
    </form>

    <!-- ================= LIVE PREVIEW A4 RESMI (FORMAT IDENTIK DOCX PMI, PER LEMBAR A4) ================= -->
    @php
        $attachmentPages = $decree['attachment_pages'] ?? [];
        $totalPages = 1 + count($attachmentPages);
    @endphp
    <div class="space-y-8 pt-2">
        <!-- HALAMAN 1: LEMBAR SURAT KEPUTUSAN -->
        <div class="bg-white max-w-[210mm] min-h-[297mm] mx-auto shadow-lg border border-slate-200 overflow-hidden text-slate-900 flex flex-col justify-between">
            <div>
                <div class="w-full border-b border-slate-200">
                    <img src="{{ $headerInfo['url'] }}" alt="Kop Surat Resmi Palang Merah Indonesia" class="w-full h-auto block">
                </div>

                <div class="px-10 sm:px-14 py-7 space-y-4 text-[13px] leading-relaxed">
                    <div class="text-center space-y-0.5">
                        <h1 class="text-lg font-black tracking-wide underline">SURAT KEPUTUSAN</h1>
                        <div class="font-bold text-xs">No: {{ $config['sk_number'] }}</div>
                        <div class="pt-3 font-extrabold text-sm leading-snug">
                            TENTANG<br>
                            @foreach($config['title_lines'] as $tLine)
                                {{ $tLine }}@if(!$loop->last)<br>@endif
                            @endforeach
                        </div>
                    </div>

                    <!-- Konsiderans dengan Hanging Indent & Titik Dua Lurus Vertikal -->
                    <table class="w-full border-collapse text-[13px] leading-relaxed mt-3">
                        <tbody>
                            <tr>
                                <td class="align-top font-bold py-1.5 pr-2 whitespace-nowrap w-[135px]">MENIMBANG</td>
                                <td class="align-top font-bold py-1.5 px-1.5 w-[14px]">:</td>
                                <td class="align-top py-1.5">
                                    <table class="w-full border-collapse">
                                        @foreach($config['menimbang'] as $idx => $line)
                                            <tr>
                                                <td class="align-top pr-1.5 pb-1 w-[20px] whitespace-nowrap">{{ $idx + 1 }}.</td>
                                                <td class="align-top pb-1 text-justify">{{ $line }}</td>
                                            </tr>
                                        @endforeach
                                    </table>
                                </td>
                            </tr>
                            <tr>
                                <td class="align-top font-bold py-1.5 pr-2 whitespace-nowrap">MENGINGAT</td>
                                <td class="align-top font-bold py-1.5 px-1.5">:</td>
                                <td class="align-top py-1.5">
                                    <table class="w-full border-collapse">
                                        @foreach($config['mengingat'] as $idx => $line)
                                            <tr>
                                                <td class="align-top pr-1.5 pb-0.5 w-[20px] whitespace-nowrap">{{ $idx + 1 }}.</td>
                                                <td class="align-top pb-0.5">{{ $line }}</td>
                                            </tr>
                                        @endforeach
                                    </table>
                                </td>
                            </tr>
                            <tr>
                                <td class="align-top font-bold py-1.5 pr-2 whitespace-nowrap">MEMPERHATIKAN</td>
                                <td class="align-top font-bold py-1.5 px-1.5">:</td>
                                <td class="align-top py-1.5 text-justify">
                                    @foreach($config['memperhatikan'] as $line)
                                        <p class="mb-1 last:mb-0">{{ $line }}</p>
                                    @endforeach
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="text-center font-black tracking-wider pt-2">MEMUTUSKAN</div>

                    <table class="w-full border-collapse text-[13px] leading-relaxed">
                        <tbody>
                            <tr>
                                <td colspan="3" class="font-bold pb-1.5">MENETAPKAN:</td>
                            </tr>
                            @foreach($config['menetapkan'] as $item)
                                <tr>
                                    <td class="align-top font-bold py-1 pr-2 whitespace-nowrap w-[135px]">{{ $item['label'] ?? '' }}</td>
                                    <td class="align-top font-bold py-1 px-1.5 w-[14px]">{{ !empty($item['label']) ? ':' : '' }}</td>
                                    <td class="align-top py-1 text-justify">{{ $item['text'] ?? '' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div class="pt-4 flex justify-end">
                        <table class="text-xs border-collapse min-w-[210px]">
                            <tr>
                                <td class="pr-2 py-0.5">Ditetapkan di</td>
                                <td class="pr-2 py-0.5">:</td>
                                <td class="font-bold py-0.5">{{ $config['city'] }}</td>
                            </tr>
                            <tr>
                                <td class="pr-2 py-0.5">Tanggal</td>
                                <td class="pr-2 py-0.5">:</td>
                                <td class="font-bold py-0.5">{{ $config['decree_date'] }}</td>
                            </tr>
                        </table>
                    </div>

                    <div class="pt-2">
                        <div class="text-center font-bold text-xs mb-4">Menyetujui,</div>
                        <div class="grid {{ count($signers) >= 3 ? 'grid-cols-3' : 'grid-cols-2' }} gap-6 text-center text-xs">
                            @foreach($signers as $signer)
                                <div>
                                    <div>{{ $signer['role'] ?? '' }}</div>
                                    <div class="h-16"></div>
                                    <div class="font-black underline">{{ $signer['name'] ?? '' }}</div>
                                    <div class="text-[11px]">{{ $signer['id_number'] ?? '' }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <div class="px-10 py-3 text-right text-[10px] text-slate-400 border-t border-slate-100">
                Halaman 1 dari {{ $totalPages }}
            </div>
        </div>

        <!-- HALAMAN 2 DST: TIAP LEMBAR A4 LAMPIRAN TERPISAH RAPI -->
        @foreach($attachmentPages as $pageIndex => $pageBlocks)
            <div class="bg-white max-w-[210mm] min-h-[297mm] mx-auto shadow-lg border border-slate-200 overflow-hidden text-slate-900 flex flex-col justify-between">
                <div>
                    <div class="w-full border-b border-slate-200">
                        <img src="{{ $headerInfo['url'] }}" alt="Kop Surat Resmi Palang Merah Indonesia" class="w-full h-auto block">
                    </div>

                    <div class="px-8 sm:px-12 py-6 space-y-5 text-xs">
                        @if($pageIndex === 0)
                            <div class="text-center border-b border-slate-300 pb-2.5">
                                <h2 class="text-base font-black tracking-wide">LAMPIRAN SURAT KEPUTUSAN</h2>
                                <div class="text-xs font-bold text-slate-600 mt-0.5">Nomor: {{ $config['sk_number'] }}</div>
                            </div>
                        @endif

                        @foreach($pageBlocks as $block)
                            @if($block['type'] === 'category')
                                <div class="space-y-1.5">
                                    @if(!empty($block['section_title']))
                                        <h3 class="font-black text-sm text-slate-900 uppercase pt-1">{{ $block['section_title'] }}</h3>
                                    @endif
                                    <div class="font-extrabold text-xs text-red-700 uppercase tracking-wider">{{ $block['level'] }}</div>
                                    <table class="w-full border-collapse border border-slate-400 text-xs">
                                        <thead>
                                            <tr class="bg-slate-100 text-slate-900 font-black">
                                                <th class="border border-slate-400 px-2.5 py-1.5 w-10 text-center">No</th>
                                                <th class="border border-slate-400 px-2.5 py-1.5 w-28 text-center">Peringkat</th>
                                                <th class="border border-slate-400 px-3 py-1.5 text-left">Nama Sekolah</th>
                                                @if($config['show_members'])
                                                    <th class="border border-slate-400 px-3 py-1.5 text-left">Nama Peserta</th>
                                                @endif
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($block['rows'] as $row)
                                                <tr>
                                                    <td class="border border-slate-400 px-2.5 py-1.5 text-center align-top">{{ $row['no'] }}.</td>
                                                    <td class="border border-slate-400 px-2.5 py-1.5 text-center font-bold align-top">{{ $row['rank_label'] }}</td>
                                                    <td class="border border-slate-400 px-3 py-1.5 font-bold align-top">
                                                        <div>{{ $row['school_name'] }}</div>
                                                        @if(!empty($row['team_label']))
                                                            <div class="text-[11px] font-medium text-slate-600 mt-0.5">{{ $row['team_label'] }}</div>
                                                        @endif
                                                    </td>
                                                    @if($config['show_members'])
                                                        <td class="border border-slate-400 px-3 py-1.5 align-top">
                                                            @if(!empty($row['members']))
                                                                <table class="w-full border-collapse">
                                                                    @foreach($row['members'] as $mIdx => $memberName)
                                                                        <tr>
                                                                            <td class="align-top pr-1 w-[18px]">{{ $mIdx + 1 }}.</td>
                                                                            <td class="align-top">{{ $memberName }}</td>
                                                                        </tr>
                                                                    @endforeach
                                                                </table>
                                                            @else
                                                                <span class="text-slate-400">-</span>
                                                            @endif
                                                        </td>
                                                    @endif
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="space-y-1.5 pt-1">
                                    <h3 class="font-black text-sm text-slate-900 uppercase">{{ $block['title'] }}</h3>
                                    <table class="w-full border-collapse border border-slate-400 text-xs">
                                        <thead>
                                            <tr class="bg-slate-100 text-slate-900 font-black">
                                                <th class="border border-slate-400 px-2.5 py-1.5 w-12 text-center">No</th>
                                                <th class="border border-slate-400 px-3 py-1.5 w-36 text-center">Tingkatan</th>
                                                <th class="border border-slate-400 px-3 py-1.5 text-left">Nama Sekolah</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($block['rows'] as $sumRow)
                                                <tr>
                                                    <td class="border border-slate-400 px-2.5 py-1.5 text-center">{{ $sumRow['no'] }}.</td>
                                                    <td class="border border-slate-400 px-3 py-1.5 text-center font-bold">{{ $sumRow['level'] }}</td>
                                                    <td class="border border-slate-400 px-3 py-1.5 font-bold">{{ $sumRow['school_name'] }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>

                <div class="px-10 py-3 text-right text-[10px] text-slate-400 border-t border-slate-100">
                    Halaman {{ $pageIndex + 2 }} dari {{ $totalPages }}
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
