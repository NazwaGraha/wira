<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>SK Pengesahan Pemenang Lomba - {{ $decree['meta']['sk_number'] }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 3.0cm 1.8cm 1.8cm 1.8cm;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10.5pt;
            color: #111827;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }
        header {
            position: fixed;
            top: -3.0cm;
            left: -1.8cm;
            right: -1.8cm;
            height: 2.5cm;
        }
        header img {
            width: 100%;
            height: auto;
            display: block;
        }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .underline { text-decoration: underline; }
        .justify { text-align: justify; }
        .page-break { page-break-before: always; }

        table.meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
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
            page-break-inside: avoid;
            margin-bottom: 12px;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
            margin-bottom: 6px;
            font-size: 9.2pt;
            page-break-inside: avoid;
        }
        table.data-table tr {
            page-break-inside: avoid;
        }
        table.data-table th,
        table.data-table td {
            border: 1px solid #334155;
            padding: 4px 6px;
            vertical-align: top;
        }
        table.data-table th {
            background-color: #f1f5f9;
            font-weight: bold;
            text-align: center;
        }
        .section-title {
            font-size: 10.5pt;
            font-weight: bold;
            margin-top: 6px;
            margin-bottom: 3px;
            text-transform: uppercase;
            page-break-after: avoid;
        }
        .level-title {
            font-size: 9.5pt;
            font-weight: bold;
            color: #b91c1c;
            margin-top: 3px;
            margin-bottom: 2px;
            text-transform: uppercase;
            page-break-after: avoid;
        }
        .member-item {
            margin: 0;
            padding: 0;
        }
    </style>
</head>
<body>
    @php $meta = $decree['meta']; @endphp

    <!-- Repeating Official PMI Header on Every Page -->
    @if(!empty($headerImageBase64))
        <header>
            <img src="{{ $headerImageBase64 }}" alt="Header Resmi PMI">
        </header>
    @endif

    <!-- HALAMAN 1: SURAT KEPUTUSAN -->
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

    <table class="meta-table" style="margin-top: 14px;">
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

    <div style="margin-top: 18px; width: 100%; text-align: right;">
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

    <!-- HALAMAN 2 DST: LAMPIRAN -->
    <div class="page-break"></div>

    <div class="center" style="margin-bottom: 12px;">
        <div class="bold" style="font-size: 12pt;">LAMPIRAN SURAT KEPUTUSAN</div>
        <div style="font-size: 9.5pt;">Nomor: {{ $meta['sk_number'] }}</div>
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
                                            <div class="member-item">{{ $idx + 1 }}. {{ $memberName }}</div>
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
</body>
</html>
