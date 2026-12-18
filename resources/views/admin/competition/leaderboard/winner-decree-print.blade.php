<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak SK Pengesahan Pemenang Lomba — {{ $decree['config']['sk_number'] }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 0 0 12mm 0;
        }
        * { box-sizing: border-box; }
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
        .toolbar-title { font-size: 13px; font-weight: 700; }
        .toolbar-actions { display: flex; gap: 8px; }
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
        .page-break { page-break-before: always; break-before: page; }
        .print-shell { width: 100%; border-collapse: collapse; }
        .print-shell > thead { display: table-header-group; }
        .print-shell > thead th { padding: 0; font-weight: normal; }
        .print-shell > tbody > tr > td { padding: 0; }
        .pmi-header { width: 100%; display: block; border-bottom: 1px solid #cbd5e1; }
        .content-pad { padding: 16px 38px 24px 38px; }
        .center { text-align: center; }
        .bold { font-weight: 700; }
        .underline { text-decoration: underline; }
        .justify { text-align: justify; }

        table.meta-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.meta-table td { vertical-align: top; padding: 3px 4px; }
        table.sig-table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        table.sig-table td { text-align: center; vertical-align: top; }
        .table-block { break-inside: avoid; page-break-inside: avoid; margin-bottom: 14px; }
        .section-title { font-size: 10.5pt; font-weight: 700; text-transform: uppercase; margin: 6px 0 3px 0; break-after: avoid; page-break-after: avoid; }
        .level-title { font-size: 9.5pt; font-weight: 700; color: #b91c1c; text-transform: uppercase; margin: 2px 0 4px 0; break-after: avoid; page-break-after: avoid; }
        table.data-table { width: 100%; border-collapse: collapse; font-size: 9.2pt; }
        table.data-table th, table.data-table td { border: 1px solid #334155; padding: 5px 7px; vertical-align: top; }
        table.data-table th { background: #f1f5f9; font-weight: 700; text-align: center; }
        table.data-table tr { break-inside: avoid; page-break-inside: avoid; }

        @media print {
            html, body { background: #ffffff !important; }
            .no-print { display: none !important; }
            .sheet { width: 100% !important; margin: 0 !important; box-shadow: none !important; }
        }
    </style>
</head>
<body>
    @php
        $config = $decree['config'];
        $headerUrl = $decree['header']['url'];
        $signers = $config['signers'] ?? [];
        $signerWidth = count($signers) > 0 ? round(100 / count($signers), 2) : 50;
    @endphp

    <div class="toolbar no-print">
        <div class="toolbar-title">
            Preview Cetak A4 — SK Pemenang Lomba ({{ $config['sk_number'] }})
        </div>
        <div class="toolbar-actions">
            <button type="button" class="btn btn-print" onclick="window.print()">Cetak / Simpan PDF (A4)</button>
            <button type="button" class="btn btn-close" onclick="window.close()">Tutup</button>
        </div>
    </div>

    <!-- HALAMAN 1: SURAT KEPUTUSAN -->
    <div class="sheet">
        <table class="print-shell">
            <thead>
                <tr><th><img src="{{ $headerUrl }}" alt="Kop Surat Resmi PMI" class="pmi-header"></th></tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div class="content-pad">
                            <div class="center">
                                <div class="bold underline" style="font-size: 13pt;">SURAT KEPUTUSAN</div>
                                <div class="bold" style="font-size: 10pt; margin-top: 2px;">No: {{ $config['sk_number'] }}</div>
                                <div class="bold" style="margin-top: 12px; font-size: 10.5pt;">
                                    TENTANG<br>
                                    @foreach($config['title_lines'] as $tLine)
                                        {{ $tLine }}@if(!$loop->last)<br>@endif
                                    @endforeach
                                </div>
                            </div>

                            <table class="meta-table">
                                <tr>
                                    <td style="width: 24%;" class="bold">MENIMBANG</td>
                                    <td style="width: 3%;">:</td>
                                    <td class="justify">
                                        @foreach($config['menimbang'] as $idx => $line)
                                            {{ $idx + 1 }}. {{ $line }}@if(!$loop->last)<br>@endif
                                        @endforeach
                                    </td>
                                </tr>
                                <tr>
                                    <td class="bold">MENGINGAT</td>
                                    <td>:</td>
                                    <td>
                                        @foreach($config['mengingat'] as $idx => $line)
                                            {{ $idx + 1 }}. {{ $line }}@if(!$loop->last)<br>@endif
                                        @endforeach
                                    </td>
                                </tr>
                                <tr>
                                    <td class="bold">MEMPERHATIKAN</td>
                                    <td>:</td>
                                    <td class="justify">
                                        @foreach($config['memperhatikan'] as $line)
                                            {{ $line }}@if(!$loop->last)<br>@endif
                                        @endforeach
                                    </td>
                                </tr>
                            </table>

                            <div class="center bold" style="margin-top: 14px; font-size: 11pt;">MEMUTUSKAN</div>

                            <table class="meta-table">
                                <tr><td colspan="3" class="bold">MENETAPKAN:</td></tr>
                                @foreach($config['menetapkan'] as $item)
                                    <tr>
                                        <td style="width: 18%;" class="bold">{{ $item['label'] ?? '' }}</td>
                                        <td style="width: 3%;">{{ !empty($item['label']) ? ':' : '' }}</td>
                                        <td class="justify">{{ $item['text'] ?? '' }}</td>
                                    </tr>
                                @endforeach
                            </table>

                            <div style="margin-top: 20px; width: 100%; text-align: right;">
                                <div style="display: inline-block; text-align: left; font-size: 10pt;">
                                    Ditetapkan di : <strong>{{ $config['city'] }}</strong><br>
                                    Tanggal : <strong>{{ $config['decree_date'] }}</strong>
                                </div>
                            </div>

                            <div class="center bold" style="margin-top: 14px; font-size: 10pt;">Menyetujui,</div>
                            <table class="sig-table">
                                <tr>
                                    @foreach($signers as $signer)
                                        <td style="width: {{ $signerWidth }}%;">
                                            {{ $signer['role'] ?? '' }}<br><br><br><br>
                                            <span class="bold underline">{{ $signer['name'] ?? '' }}</span><br>
                                            <span style="font-size: 9pt;">{{ $signer['id_number'] ?? '' }}</span>
                                        </td>
                                    @endforeach
                                </tr>
                            </table>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- HALAMAN 2 DST: LAMPIRAN PEMENANG -->
    <div class="sheet page-break">
        <table class="print-shell">
            <thead>
                <tr><th><img src="{{ $headerUrl }}" alt="Kop Surat Resmi PMI" class="pmi-header"></th></tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div class="content-pad">
                            <div class="center" style="border-bottom: 1px solid #cbd5e1; padding-bottom: 8px; margin-bottom: 14px;">
                                <div class="bold" style="font-size: 12pt;">LAMPIRAN SURAT KEPUTUSAN</div>
                                <div style="font-size: 9.5pt; color: #475569;">Nomor: {{ $config['sk_number'] }}</div>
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
                                                    <th style="width: {{ $config['show_members'] ? '35%' : '75%' }}; text-align: left;">Nama Sekolah</th>
                                                    @if($config['show_members'])
                                                        <th style="width: 40%; text-align: left;">Nama Peserta</th>
                                                    @endif
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($sub['rows'] as $row)
                                                    <tr>
                                                        <td class="center">{{ $row['no'] }}.</td>
                                                        <td class="center bold">{{ $row['rank_label'] }}</td>
                                                        <td class="bold">{{ $row['school_name'] }}</td>
                                                        @if($config['show_members'])
                                                            <td>
                                                                @if(!empty($row['members']))
                                                                    @foreach($row['members'] as $idx => $memberName)
                                                                        <div>{{ $idx + 1 }}. {{ $memberName }}</div>
                                                                    @endforeach
                                                                @else
                                                                    -
                                                                @endif
                                                            </td>
                                                        @endif
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endforeach
                            @endforeach

                            @if($config['show_pmr_favorite'])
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
                            @endif

                            @if($config['show_juara_umum'])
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
                            @endif
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</body>
</html>
