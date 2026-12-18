@extends('layouts.admin')

@section('title', 'SK Pengesahan Pemenang Lomba - ' . ($event->title ?? 'Sua Bhakti Berkarya IV'))
@section('page_title', 'SK Pengesahan Pemenang & Lampiran Lomba')

@section('top_actions')
    <a href="{{ route('admin.competition-leaderboard.index', array_filter(['event_id' => $event->id])) }}" class="no-print bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2.5 rounded-xl font-bold text-xs transition flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Kembali ke Rekap Juara Umum
    </a>
@endsection

@section('content')
@php
    $meta = $decree['meta'];
    $exportParams = array_filter([
        'event_id' => $event->id,
        'sk_number' => $meta['sk_number'],
        'city' => $meta['city'],
        'decree_date' => $meta['decree_date'],
        'advisor_name' => $meta['advisor_name'],
        'advisor_nip' => $meta['advisor_nip'],
        'chair_name' => $meta['chair_name'],
        'chair_nis' => $meta['chair_nis'],
    ]);
@endphp

<style>
    .sk-table-block {
        break-inside: avoid;
        page-break-inside: avoid;
    }
    .sk-section-heading {
        break-after: avoid;
        page-break-after: avoid;
    }
    @media print {
        @page {
            size: A4 portrait;
            margin: 0 0 12mm 0;
        }
        html,
        body,
        body > div,
        body > div > div,
        main,
        main > div,
        #sk-print-area {
            background: #ffffff !important;
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            max-width: none !important;
            height: auto !important;
            min-height: 0 !important;
            max-height: none !important;
            overflow: visible !important;
            display: block !important;
            position: static !important;
        }
        aside,
        header,
        nav,
        footer,
        .no-print {
            display: none !important;
        }
        .sk-paper {
            box-shadow: none !important;
            border: none !important;
            margin: 0 !important;
            width: 100% !important;
            max-width: none !important;
            height: auto !important;
            overflow: visible !important;
            break-after: page;
            page-break-after: always;
        }
        .sk-paper:last-child {
            break-after: auto;
            page-break-after: auto;
        }
        .sk-print-shell {
            width: 100% !important;
            border-collapse: collapse !important;
        }
        .sk-print-shell > thead {
            display: table-header-group !important;
        }
        .sk-table-block {
            break-inside: avoid !important;
            page-break-inside: avoid !important;
        }
        .sk-table-block tr {
            break-inside: avoid !important;
            page-break-inside: avoid !important;
        }
        .sk-section-heading {
            break-after: avoid !important;
            page-break-after: avoid !important;
        }
    }
</style>

<div class="space-y-6">

    <!-- Panel Pengaturan & Ekspor SK (Tidak ikut tercetak) -->
    <div class="no-print bg-white rounded-3xl p-6 border border-slate-200 shadow-xs space-y-5">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-slate-100">
            <div>
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-red-50 text-red-700 border border-red-200 text-[10px] font-black uppercase tracking-wider">
                    <i class="fa-solid fa-file-signature"></i> Dokumen Resmi Pengesahan Pemenang
                </div>
                <h3 class="font-black text-lg text-slate-900 mt-1">Pengaturan &amp; Unduh SK Pemenang Lomba</h3>
                <p class="text-xs text-slate-500 mt-0.5">Data Juara 1–3, Harapan 1–2, Nama Peserta Regu, PMR Favorit &amp; Juara Umum otomatis ditarik dari hasil penilaian resmi database.</p>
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

        <form method="GET" action="{{ route('admin.competition-leaderboard.winner-decree') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
            <input type="hidden" name="event_id" value="{{ $event->id }}">
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Nomor SK</label>
                <input type="text" name="sk_number" value="{{ $meta['sk_number'] }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono font-bold text-slate-800 focus:border-red-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Kota Penetapan</label>
                <input type="text" name="city" value="{{ $meta['city'] }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-800 focus:border-red-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Tanggal Penetapan</label>
                <input type="text" name="decree_date" value="{{ $meta['decree_date'] }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-800 focus:border-red-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Pembina PMR</label>
                <input type="text" name="advisor_name" value="{{ $meta['advisor_name'] }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-800 focus:border-red-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">NIP Pembina</label>
                <input type="text" name="advisor_nip" value="{{ $meta['advisor_nip'] }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono font-bold text-slate-800 focus:border-red-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Ketua Pelaksana</label>
                <input type="text" name="chair_name" value="{{ $meta['chair_name'] }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-800 focus:border-red-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">NIS Ketua Pelaksana</label>
                <input type="text" name="chair_nis" value="{{ $meta['chair_nis'] }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono font-bold text-slate-800 focus:border-red-500 focus:outline-none">
            </div>
            <div>
                <button type="submit" class="w-full px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs transition cursor-pointer">
                    <i class="fa-solid fa-arrows-rotate mr-1"></i> Terapkan ke Preview &amp; File
                </button>
            </div>
        </form>
    </div>

    <!-- ================= LIVE PREVIEW A4 RESMI (HEADER IDENTIK DOCX PMI) ================= -->
    <div id="sk-print-area" class="space-y-8">

        <!-- HALAMAN 1: LEMBAR SURAT KEPUTUSAN -->
        <div class="sk-paper bg-white max-w-[210mm] mx-auto shadow-lg border border-slate-200 overflow-hidden text-slate-900">
            <!-- Header Resmi PMI (Identik dengan SK PEMENANG LOMBA SBB IV.docx) -->
            <div class="w-full border-b border-slate-200">
                <img src="{{ asset('images/sk_header_pmi_official.png') }}" alt="Kop Surat Resmi Palang Merah Indonesia" class="w-full h-auto block">
            </div>

            <div class="px-8 sm:px-14 py-8 space-y-5 text-[13px] leading-relaxed">
                <div class="text-center space-y-1">
                    <h1 class="text-lg font-black tracking-wide underline">SURAT KEPUTUSAN</h1>
                    <div class="font-bold text-xs">No: {{ $meta['sk_number'] }}</div>
                    <div class="pt-3 font-extrabold text-sm leading-snug">
                        TENTANG<br>
                        PENGESAHAN PEMENANG<br>
                        LOMBA SUA BHAKTI BERKARYA IV<br>
                        PMR UNIT SMAN 1 CIAWI PERIODE 2026
                    </div>
                </div>

                <div class="space-y-3 pt-2">
                    <div class="grid grid-cols-12 gap-2">
                        <div class="col-span-3 font-bold">MENIMBANG</div>
                        <div class="col-span-9 space-y-1 text-justify">
                            <p>1. Bahwa Hasil penilaian dewan juri pada kegiatan Lomba Sua Bhakti Berkarya IV Palang Merah Remaja Wira Unit SMAN 1 Ciawi Tahun 2026.</p>
                            <p>2. Bahwa untuk memberikan penghargaan kepada peserta yang telah mengikuti dan memperoleh prestasi pada kegiatan Lomba Sua Bhakti Berkarya IV.</p>
                            <p>3. Bahwa untuk menetapkan peserta terbaik sebagai pemenang Lomba Sua Bhakti Berkarya IV Palang Merah Remaja Wira Unit SMAN 1 Ciawi Tahun 2026.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-12 gap-2">
                        <div class="col-span-3 font-bold">MENGINGAT</div>
                        <div class="col-span-9 space-y-1">
                            <p>1. AD-ART dan Renstra PMI Tahun 2019-2024</p>
                            <p>2. Pedoman Manajemen Palang Merah Remaja tahun 2008</p>
                            <p>3. Rapat pengurus PMR WIRA UNIT SMAN 1 CIAWI</p>
                            <p>4. PPUO dan GBHO</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-12 gap-2">
                        <div class="col-span-3 font-bold">MEMPERHATIKAN</div>
                        <div class="col-span-9 text-justify">
                            <p>Hasil penilaian dewan juri dalam Lomba Sua Bhakti Berkarya IV Palang Merah Remaja Wira Unit SMAN 1 Ciawi Tahun 2026.</p>
                        </div>
                    </div>
                </div>

                <div class="text-center font-black tracking-wider pt-2">MEMUTUSKAN</div>

                <div class="space-y-2">
                    <div class="font-bold">MENETAPKAN:</div>
                    <div class="grid grid-cols-12 gap-2">
                        <div class="col-span-2 font-bold">Pertama</div>
                        <div class="col-span-10 text-justify">: Nama-nama peserta yang tercantum dalam lampiran Surat Keputusan ini sebagai Pemenang Lomba Sua Bhakti Berkarya IV Tahun 2026.</div>
                    </div>
                    <div class="grid grid-cols-12 gap-2">
                        <div class="col-span-2 font-bold">Kedua</div>
                        <div class="col-span-10 text-justify">: Keputusan pemenang ditetapkan berdasarkan hasil penilaian dewan juri dan bersifat final serta tidak dapat diganggu gugat.</div>
                    </div>
                    <div class="grid grid-cols-12 gap-2">
                        <div class="col-span-2 font-bold">Ketiga</div>
                        <div class="col-span-10 text-justify">: Surat Keputusan ini berlaku sejak tanggal ditetapkan dan akan ditinjau kembali apabila di kemudian hari terdapat kekeliruan dalam penetapannya.</div>
                    </div>
                </div>

                <div class="pt-4 flex justify-end">
                    <div class="text-left text-xs space-y-0.5 min-w-[200px]">
                        <div>Ditetapkan di : <strong>{{ $meta['city'] }}</strong></div>
                        <div>Tanggal : <strong>{{ $meta['decree_date'] }}</strong></div>
                    </div>
                </div>

                <div class="pt-2">
                    <div class="text-center font-bold text-xs mb-4">Menyetujui,</div>
                    <div class="grid grid-cols-2 gap-8 text-center text-xs">
                        <div>
                            <div>Pembina PMR,</div>
                            <div class="h-16"></div>
                            <div class="font-black underline">{{ $meta['advisor_name'] }}</div>
                            <div class="text-[11px]">{{ $meta['advisor_nip'] }}</div>
                        </div>
                        <div>
                            <div>Ketua Pelaksana,</div>
                            <div class="h-16"></div>
                            <div class="font-black underline">{{ $meta['chair_name'] }}</div>
                            <div class="text-[11px]">{{ $meta['chair_nis'] }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- HALAMAN 2 DST: LAMPIRAN DAFTAR PEMENANG + NAMA PESERTA -->
        <div class="sk-paper bg-white max-w-[210mm] mx-auto shadow-lg border border-slate-200 text-slate-900">
            <table class="sk-print-shell w-full border-collapse">
                <thead>
                    <tr>
                        <th class="p-0 font-normal">
                            <!-- Header Resmi PMI (Otomatis berulang di setiap halaman cetak A4!) -->
                            <div class="w-full border-b border-slate-200 bg-white">
                                <img src="{{ asset('images/sk_header_pmi_official.png') }}" alt="Kop Surat Resmi Palang Merah Indonesia" class="w-full h-auto block">
                            </div>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="p-0">
                            <div class="px-8 sm:px-12 py-6 space-y-5 text-xs">
                                <div class="text-center border-b border-slate-300 pb-3">
                                    <h2 class="text-base font-black tracking-wide">LAMPIRAN SURAT KEPUTUSAN</h2>
                                    <div class="text-xs font-bold text-slate-600 mt-0.5">Nomor: {{ $meta['sk_number'] }}</div>
                                </div>

                                @foreach($decree['sections'] as $section)
                                    <div class="space-y-3">
                                        @foreach($section['tables'] as $subIndex => $sub)
                                            <div class="sk-table-block space-y-1.5 pb-2">
                                                @if($subIndex === 0)
                                                    <h3 class="sk-section-heading font-black text-sm text-slate-900 uppercase pt-1">
                                                        {{ $section['number'] }}. {{ $section['title'] }}
                                                    </h3>
                                                @endif
                                                <div class="font-extrabold text-xs text-red-700 uppercase tracking-wider">{{ $sub['level'] }}</div>
                                                <table class="w-full border-collapse border border-slate-400 text-xs">
                                                    <thead>
                                                        <tr class="bg-slate-100 text-slate-900 font-black">
                                                            <th class="border border-slate-400 px-2.5 py-1.5 w-10 text-center">No</th>
                                                            <th class="border border-slate-400 px-2.5 py-1.5 w-28 text-center">Peringkat</th>
                                                            <th class="border border-slate-400 px-3 py-1.5 w-56 text-left">Nama Sekolah</th>
                                                            <th class="border border-slate-400 px-3 py-1.5 text-left">Nama Peserta</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($sub['rows'] as $row)
                                                            <tr>
                                                                <td class="border border-slate-400 px-2.5 py-1.5 text-center align-top">{{ $row['no'] }}.</td>
                                                                <td class="border border-slate-400 px-2.5 py-1.5 text-center font-bold align-top">{{ $row['rank_label'] }}</td>
                                                                <td class="border border-slate-400 px-3 py-1.5 font-bold align-top">{{ $row['school_name'] }}</td>
                                                                <td class="border border-slate-400 px-3 py-1.5 align-top">
                                                                    @if(!empty($row['members']))
                                                                        <ol class="list-decimal list-inside space-y-0.5">
                                                                            @foreach($row['members'] as $memberName)
                                                                                <li>{{ $memberName }}</li>
                                                                            @endforeach
                                                                        </ol>
                                                                    @else
                                                                        <span class="text-slate-400">-</span>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @endforeach
                                    </div>
                                @endforeach

                                <!-- PMR FAVORIT -->
                                <div class="sk-table-block space-y-2 pt-2">
                                    <h3 class="sk-section-heading font-black text-sm text-slate-900 uppercase">PMR FAVORIT</h3>
                                    <table class="w-full border-collapse border border-slate-400 text-xs">
                                        <thead>
                                            <tr class="bg-slate-100 text-slate-900 font-black">
                                                <th class="border border-slate-400 px-2.5 py-1.5 w-12 text-center">No</th>
                                                <th class="border border-slate-400 px-3 py-1.5 w-36 text-center">Tingkatan</th>
                                                <th class="border border-slate-400 px-3 py-1.5 text-left">Nama Sekolah</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($decree['pmr_favorite'] as $fav)
                                                <tr>
                                                    <td class="border border-slate-400 px-2.5 py-1.5 text-center">{{ $fav['no'] }}.</td>
                                                    <td class="border border-slate-400 px-3 py-1.5 text-center font-bold">{{ $fav['level'] }}</td>
                                                    <td class="border border-slate-400 px-3 py-1.5 font-bold">{{ $fav['school_name'] }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>

                                <!-- JUARA UMUM -->
                                <div class="sk-table-block space-y-2 pt-2">
                                    <h3 class="sk-section-heading font-black text-sm text-slate-900 uppercase">JUARA UMUM</h3>
                                    <table class="w-full border-collapse border border-slate-400 text-xs">
                                        <thead>
                                            <tr class="bg-slate-100 text-slate-900 font-black">
                                                <th class="border border-slate-400 px-2.5 py-1.5 w-12 text-center">No</th>
                                                <th class="border border-slate-400 px-3 py-1.5 w-36 text-center">Tingkatan</th>
                                                <th class="border border-slate-400 px-3 py-1.5 text-left">Nama Sekolah</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($decree['juara_umum'] as $ju)
                                                <tr>
                                                    <td class="border border-slate-400 px-2.5 py-1.5 text-center">{{ $ju['no'] }}.</td>
                                                    <td class="border border-slate-400 px-3 py-1.5 text-center font-bold">{{ $ju['level'] }}</td>
                                                    <td class="border border-slate-400 px-3 py-1.5 font-bold">{{ $ju['school_name'] }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

    </div>
</div>
@endsection
