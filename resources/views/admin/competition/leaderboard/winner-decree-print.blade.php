<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak SK Pengesahan Pemenang Lomba — {{ $decree['meta']['sk_number'] }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 0 0 12mm 0;
        }
        * {
            box-sizing: border-box;
        }
        html, body {
            margin: 0;
            padding: 0;
            background: #e2e8f0;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10.5pt;
            color: #0f172a;
            line-height: 1.45;
        }
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 50;
            background: #0f172a;
            color: #ffffff;
            padding: 12px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        .toolbar-title {
            font-size: 13px;
            font-weight: 700;
        }
        .toolbar-actions {
            display: flex;
            gap: 8px;
        }
        .btn {
            border: none;
            border-radius: 8px;
            padding: 8px 14px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-print { background: #dc2626; color: #ffffff; }
        .btn-print:hover { background: #b91c1c; }
        .btn-close { background: #334155; color: #f8fafc; }
        .btn-close:hover { background: #475569; }

        .sheet {
            width: 210mm;
            margin: 18px auto;
            background: #ffffff;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.15);
        }
        .page-break {
            page-break-before: always;
            break-before: page;
        }
        .print-shell {
            width: 100%;
            border-collapse: collapse;
        }
        .print-shell > thead {
            display: table-header-group;
        }
        .print-shell > thead th {
            padding: 0;
            font-weight: normal;
        }
        .print-shell > tbody > tr > td {
            padding: 0;
        }
        .pmi-header {
            width: 100%;
            display: block;
            border-bottom: 1px solid #cbd5e1;
        }
        .content-pad {
            padding: 16px 38px 24px 38px;
        }
        .center { text-align: center; }
        .bold { font-weight: 700; }
        .underline { text-decoration: underline; }
        .justify { text-align: justify; }

        table.meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        table.meta-table td {
            vertical-align: top;
            padding: 3px 4px;
        }
        table.sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
        }
        table.sig-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
        }
        .table-block {
            break-inside: avoid;
            page-break-inside: avoid;
            margin-bottom: 14px;
        }
        .section-title {
            font-size: 10.5pt;
            font-weight: 700;
            text-transform: uppercase;
            margin: 6px 0 3px 0;
            break-after: avoid;
            page-break-after: avoid;
        }
        .level-title {
            font-size: 9.5pt;
            font-weight: 700;
            color: #b91c1c;
            text-transform: uppercase;
            margin: 2px 0 4px 0;
            break-after: avoid;
            page-break-after: avoid;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.2pt;
        }
        table.data-table th,
        table.data-table td {
            border: 1px solid #334155;
            padding: 5px 7px;
            vertical-align: top;
        }
        table.data-table th {
            background: #f1f5f9;
            font-weight: 700;
            text-align: center;
        }
        table.data-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        @media print {
            html, body {
                background: #ffffff !important;
            }
            .no-print {
                display: none !important;
            }
            .sheet {
                width: 100% !important;
                margin: 0 !important;
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body>
    @php $meta = $decree['meta']; @endphp

    <div class="toolbar no-print">
        <div class="toolbar-title">
            Preview Cetak A4 — SK Pemenang Lomba ({{ $meta['sk_number'] }})
        </div>
        <div class="toolbar-actions">
            <button type="button" class="btn btn-print" onclick="window.print()">
                Cetak / Simpan PDF (A4)
            </button>
            <button type="button" class="btn btn-close" onclick="window.close()">
                Tutup
            </button>
        </div>
    </div>

    <!-- HALAMAN 1: SURAT KEPUTUSAN -->
    <div class="sheet">
        <table class="print-shell">
            <thead>
                <tr>
                    <th>
                        <img src="{{ asset('images/sk_header_pmi_official.png') }}" alt="Kop Surat Resmi PMI" class="pmi-header">
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div class="content-pad">
                            <div class="center">
                                <div class="bold underline" style="font-size: 13pt;">SURAT KEPUTUSAN</div>
                                <div class="bold" style="font-size: 10pt; margin-top: 2px;">No: {{ $meta['sk_number'] }}</div>
                                <div class="bold" style="margin-top: 12px; font-size: 10.5pt;">
                                    TENTANG<br>
                                    PENGESAHAN PEMENANG<br>
                                    LOMBA SUA BHAKTI BERKARYA IV<br>
                                    PMR UNIT SMAN 1 CIAWI PERIODE 2026
                                </div>
                            </div>

                            <table class="meta-table">
                                <tr>
                                    <td style="width: 24%;" class="bold">MENIMBANG</td>
                                    <td style="width: 3%;">:</td>
                                    <td class="justify">
                                        1. Bahwa Hasil penilaian dewan juri pada kegiatan Lomba Sua Bhakti Berkarya IV Palang Merah Remaja Wira Unit SMAN 1 Ciawi Tahun 2026.<br>
                                        2. Bahwa untuk memberikan penghargaan kepada peserta yang telah mengikuti dan memperoleh prestasi pada kegiatan Lomba Sua Bhakti Berkarya IV.<br>
                                        3. Bahwa untuk menetapkan peserta terbaik sebagai pemenang Lomba Sua Bhakti Berkarya IV Palang Merah Remaja Wira Unit SMAN 1 Ciawi Tahun 2026.
                                    </td>
                                </tr>
                                <tr>
                                    <td class="bold">MENGINGAT</td>
                                    <td>:</td>
                                    <td>
                                        1. AD-ART dan Renstra PMI Tahun 2019-2024<br>
                                        2. Pedoman Manajemen Palang Merah Remaja tahun 2008<br>
                                        3. Rapat pengurus PMR WIRA UNIT SMAN 1 CIAWI<br>
                                        4. PPUO dan GBHO
                                    </td>
                                </tr>
                                <tr>
                                    <td class="bold">MEMPERHATIKAN</td>
                                    <td>:</td>
                                    <td class="justify">
                                        Hasil penilaian dewan juri dalam Lomba Sua Bhakti Berkarya IV Palang Merah Remaja Wira Unit SMAN 1 Ciawi Tahun 2026.
                                    </td>
                                </tr>
                            </table>

                            <div class="center bold" style="margin-top: 14px; font-size: 11pt;">MEMUTUSKAN</div>

                            <table class="meta-table">
                                <tr>
                                    <td colspan="3" class="bold">MENETAPKAN:</td>
                                </tr>
                                <tr>
                                    <td style="width: 18%;" class="bold">Pertama</td>
                                    <td style="width: 3%;">:</td>
                                    <td class="justify">Nama-nama peserta yang tercantum dalam lampiran Surat Keputusan ini sebagai Pemenang Lomba Sua Bhakti Berkarya IV Tahun 2026.</td>
                                </tr>
                                <tr>
                                    <td class="bold">Kedua</td>
                                    <td>:</td>
                                    <td class="justify">Keputusan pemenang ditetapkan berdasarkan hasil penilaian dewan juri dan bersifat final serta tidak dapat diganggu gugat.</td>
                                </tr>
                                <tr>
                                    <td class="bold">Ketiga</td>
                                    <td>:</td>
                                    <td class="justify">Surat Keputusan ini berlaku sejak tanggal ditetapkan dan akan ditinjau kembali apabila di kemudian hari terdapat kekeliruan dalam penetapannya.</td>
                                </tr>
                            </table>

                            <div style="margin-top: 20px; width: 100%; text-align: right;">
                                <div style="display: inline-block; text-align: left; font-size: 10pt;">
                                    Ditetapkan di : <strong>{{ $meta['city'] }}</strong><br>
                                    Tanggal : <strong>{{ $meta['decree_date'] }}</strong>
                                </div>
                            </div>

                            <div class="center bold" style="margin-top: 14px; font-size: 10pt;">Menyetujui,</div>
                            <table class="sig-table">
                                <tr>
                                    <td>
                                        Pembina PMR,<br><br><br><br>
                                        <span class="bold underline">{{ $meta['advisor_name'] }}</span><br>
                                        <span style="font-size: 9pt;">{{ $meta['advisor_nip'] }}</span>
                                    </td>
                                    <td>
                                        Ketua Pelaksana,<br><br><br><br>
                                        <span class="bold underline">{{ $meta['chair_name'] }}</span><br>
                                        <span style="font-size: 9pt;">{{ $meta['chair_nis'] }}</span>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- HALAMAN 2 DST: LAMPIRAN PEMENANG + NAMA PESERTA -->
    <div class="sheet page-break">
        <table class="print-shell">
            <thead>
                <tr>
                    <th>
                        <img src="{{ asset('images/sk_header_pmi_official.png') }}" alt="Kop Surat Resmi PMI" class="pmi-header">
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div class="content-pad">
                            <div class="center" style="border-bottom: 1px solid #cbd5e1; padding-bottom: 8px; margin-bottom: 14px;">
                                <div class="bold" style="font-size: 12pt;">LAMPIRAN SURAT KEPUTUSAN</div>
                                <div style="font-size: 9.5pt; color: #475569;">Nomor: {{ $meta['sk_number'] }}</div>
                            </div>

                            @foreach($decree['sections'] as $section)
                                @foreach($section['tables'] as $subIndex => $sub)
                                    <div class="table-block">
                                        @if($subIndex === 0)
                                            <div class="section-title">{{ $section['number'] }}. {{ $section['title'] }}</div>
                                        @endif
                                        <div class="level-title">{{ $sub['level'] }}</div>
                                        <table class="data-table">
                                            <thead>
                                                <tr>
                                                    <th style="width: 7%;">No</th>
                                                    <th style="width: 18%;">Peringkat</th>
                                                    <th style="width: 35%; text-align: left;">Nama Sekolah</th>
                                                    <th style="width: 40%; text-align: left;">Nama Peserta</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($sub['rows'] as $row)
                                                    <tr>
                                                        <td class="center">{{ $row['no'] }}.</td>
                                                        <td class="center bold">{{ $row['rank_label'] }}</td>
                                                        <td class="bold">{{ $row['school_name'] }}</td>
                                                        <td>
                                                            @if(!empty($row['members']))
                                                                @foreach($row['members'] as $idx => $memberName)
                                                                    <div>{{ $idx + 1 }}. {{ $memberName }}</div>
                                                                @endforeach
                                                            @else
                                                                -
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endforeach
                            @endforeach

                            <div class="table-block">
                                <div class="section-title">PMR FAVORIT</div>
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th style="width: 10%;">No</th>
                                            <th style="width: 28%;">Tingkatan</th>
                                            <th style="width: 62%; text-align: left;">Nama Sekolah</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($decree['pmr_favorite'] as $fav)
                                            <tr>
                                                <td class="center">{{ $fav['no'] }}.</td>
                                                <td class="center bold">{{ $fav['level'] }}</td>
                                                <td class="bold">{{ $fav['school_name'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <div class="table-block">
                                <div class="section-title">JUARA UMUM</div>
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th style="width: 10%;">No</th>
                                            <th style="width: 28%;">Tingkatan</th>
                                            <th style="width: 62%; text-align: left;">Nama Sekolah</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($decree['juara_umum'] as $ju)
                                            <tr>
                                                <td class="center">{{ $ju['no'] }}.</td>
                                                <td class="center bold">{{ $ju['level'] }}</td>
                                                <td class="bold">{{ $ju['school_name'] }}</td>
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
</body>
</html>
