<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak SK Pengesahan Pemenang Lomba — {{ $decree['config']['sk_number'] }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 0;
        }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            background: #e2e8f0;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10pt;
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
            min-height: 296mm;
            margin: 18px auto;
            background: #ffffff;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.15);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .page-break {
            page-break-before: always;
            break-before: page;
        }
        .pmi-header {
            width: 100%;
            display: block;
            border-bottom: 1px solid #cbd5e1;
        }
        .content-pad {
            padding: 16px 42px 18px 42px;
        }
        .page-footer {
            padding: 8px 42px 12px 42px;
            text-align: right;
            font-size: 8.5pt;
            color: #64748b;
            border-top: 1px solid #f1f5f9;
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
        table.meta-table > tbody > tr > td {
            vertical-align: top;
            padding: 3px 3px;
        }
        table.num-list {
            width: 100%;
            border-collapse: collapse;
        }
        table.num-list td {
            border: none !important;
            vertical-align: top;
            padding: 1.5px 0 !important;
        }
        table.num-list td.num-col {
            width: 20px;
            padding-right: 4px !important;
            white-space: nowrap;
        }
        table.sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
        }
        table.sig-table td {
            text-align: center;
            vertical-align: top;
        }
        .table-block {
            break-inside: avoid;
            page-break-inside: avoid;
            margin-bottom: 12px;
        }
        .section-title {
            font-size: 10pt;
            font-weight: 700;
            text-transform: uppercase;
            margin: 4px 0 2px 0;
        }
        .level-title {
            font-size: 9pt;
            font-weight: 700;
            color: #b91c1c;
            text-transform: uppercase;
            margin: 2px 0 4px 0;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.8pt;
        }
        table.data-table > thead > tr > th,
        table.data-table > tbody > tr > td {
            border: 1px solid #334155;
            padding: 4px 6px;
            vertical-align: top;
        }
        table.data-table > thead > tr > th {
            background: #f1f5f9;
            font-weight: 700;
            text-align: center;
        }
        table.data-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        @media print {
            html, body { background: #ffffff !important; }
            .no-print { display: none !important; }
            .sheet {
                width: 210mm !important;
                min-height: 296mm !important;
                margin: 0 !important;
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body>
    @php
        $config = $decree['config'];
        $headerUrl = $decree['header']['url'];
        $signers = $config['signers'] ?? [];
        $signerWidth = count($signers) > 0 ? round(100 / count($signers), 2) : 50;
        $attachmentPages = $decree['attachment_pages'] ?? [];
        $totalPages = 1 + count($attachmentPages);
    @endphp

    <div class="toolbar no-print">
        <div class="toolbar-title">
            Preview Cetak A4 ({{ $totalPages }} Halaman) — SK Pemenang Lomba ({{ $config['sk_number'] }})
        </div>
        <div class="toolbar-actions">
            <button type="button" class="btn btn-print" onclick="window.print()">Cetak / Simpan PDF (A4)</button>
            <button type="button" class="btn btn-close" onclick="window.close()">Tutup</button>
        </div>
    </div>

    <!-- HALAMAN 1: SURAT KEPUTUSAN -->
    <div class="sheet">
        <div>
            <img src="{{ $headerUrl }}" alt="Kop Surat Resmi PMI" class="pmi-header">
            <div class="content-pad">
                <div class="center">
                    <div class="bold underline" style="font-size: 13pt;">SURAT KEPUTUSAN</div>
                    <div class="bold" style="font-size: 9.5pt; margin-top: 2px;">No: {{ $config['sk_number'] }}</div>
                    <div class="bold" style="margin-top: 12px; font-size: 10.5pt;">
                        TENTANG<br>
                        @foreach($config['title_lines'] as $tLine)
                            {{ $tLine }}@if(!$loop->last)<br>@endif
                        @endforeach
                    </div>
                </div>

                <table class="meta-table">
                    <tr>
                        <td style="width: 130px;" class="bold">MENIMBANG</td>
                        <td style="width: 14px;" class="bold">:</td>
                        <td>
                            <table class="num-list">
                                @foreach($config['menimbang'] as $idx => $line)
                                    <tr>
                                        <td class="num-col">{{ $idx + 1 }}.</td>
                                        <td class="justify">{{ $line }}</td>
                                    </tr>
                                @endforeach
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td class="bold">MENGINGAT</td>
                        <td class="bold">:</td>
                        <td>
                            <table class="num-list">
                                @foreach($config['mengingat'] as $idx => $line)
                                    <tr>
                                        <td class="num-col">{{ $idx + 1 }}.</td>
                                        <td>{{ $line }}</td>
                                    </tr>
                                @endforeach
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td class="bold">MEMPERHATIKAN</td>
                        <td class="bold">:</td>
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
                            <td style="width: 130px;" class="bold">{{ $item['label'] ?? '' }}</td>
                            <td style="width: 14px;" class="bold">{{ !empty($item['label']) ? ':' : '' }}</td>
                            <td class="justify">{{ $item['text'] ?? '' }}</td>
                        </tr>
                    @endforeach
                </table>

                <div style="margin-top: 20px; width: 100%; text-align: right;">
                    <table style="display: inline-table; text-align: left; font-size: 9.5pt; border-collapse: collapse;">
                        <tr>
                            <td style="padding-right: 6px;">Ditetapkan di</td>
                            <td style="padding-right: 6px;">:</td>
                            <td><strong>{{ $config['city'] }}</strong></td>
                        </tr>
                        <tr>
                            <td style="padding-right: 6px;">Tanggal</td>
                            <td style="padding-right: 6px;">:</td>
                            <td><strong>{{ $config['decree_date'] }}</strong></td>
                        </tr>
                    </table>
                </div>

                <div class="center bold" style="margin-top: 14px; font-size: 9.5pt;">Menyetujui,</div>
                <table class="sig-table">
                    <tr>
                        @foreach($signers as $signer)
                            <td style="width: {{ $signerWidth }}%;">
                                {{ $signer['role'] ?? '' }}<br><br><br><br>
                                <span class="bold underline">{{ $signer['name'] ?? '' }}</span><br>
                                <span style="font-size: 8.8pt;">{{ $signer['id_number'] ?? '' }}</span>
                            </td>
                        @endforeach
                    </tr>
                </table>
            </div>
        </div>
        <div class="page-footer">Halaman 1 dari {{ $totalPages }}</div>
    </div>

    <!-- HALAMAN 2 DST: TIAP LEMBAR A4 LAMPIRAN TERPISAH -->
    @foreach($attachmentPages as $pageIndex => $pageBlocks)
        <div class="sheet page-break">
            <div>
                <img src="{{ $headerUrl }}" alt="Kop Surat Resmi PMI" class="pmi-header">
                <div class="content-pad">
                    @if($pageIndex === 0)
                        <div class="center" style="border-bottom: 1px solid #cbd5e1; padding-bottom: 8px; margin-bottom: 12px;">
                            <div class="bold" style="font-size: 11.5pt;">LAMPIRAN SURAT KEPUTUSAN</div>
                            <div style="font-size: 9pt; color: #475569;">Nomor: {{ $config['sk_number'] }}</div>
                        </div>
                    @endif

                    @foreach($pageBlocks as $block)
                        @if($block['type'] === 'category')
                            <div class="table-block">
                                @if(!empty($block['section_title']))
                                    <div class="section-title">{{ $block['section_title'] }}</div>
                                @endif
                                <div class="level-title">{{ $block['level'] }}</div>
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
                                        @foreach($block['rows'] as $row)
                                            <tr>
                                                <td class="center">{{ $row['no'] }}.</td>
                                                <td class="center bold">{{ $row['rank_label'] }}</td>
                                                <td class="bold">
                                                    <div>{{ $row['school_name'] }}</div>
                                                    @if(!empty($row['team_label']))
                                                        <div style="font-size: 9pt; font-weight: 400; color: #334155; margin-top: 2px;">{{ $row['team_label'] }}</div>
                                                    @endif
                                                </td>
                                                @if($config['show_members'])
                                                    <td>
                                                        @if(!empty($row['members']))
                                                            <table class="num-list">
                                                                @foreach($row['members'] as $mIdx => $memberName)
                                                                    <tr>
                                                                        <td class="num-col">{{ $mIdx + 1 }}.</td>
                                                                        <td>{{ $memberName }}</td>
                                                                    </tr>
                                                                @endforeach
                                                            </table>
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
                        @else
                            <div class="table-block">
                                <div class="section-title">{{ $block['title'] }}</div>
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th style="width: 10%;">No</th>
                                            <th style="width: 28%;">Tingkatan</th>
                                            <th style="width: 62%; text-align: left;">Nama Sekolah</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($block['rows'] as $sumRow)
                                            <tr>
                                                <td class="center">{{ $sumRow['no'] }}.</td>
                                                <td class="center bold">{{ $sumRow['level'] }}</td>
                                                <td class="bold">{{ $sumRow['school_name'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
            <div class="page-footer">Halaman {{ $pageIndex + 2 }} dari {{ $totalPages }}</div>
        </div>
    @endforeach
</body>
</html>
