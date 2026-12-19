<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>SK Pengesahan Pemenang Lomba - {{ $decree['config']['sk_number'] }}</title>
    <style>
        @page { size: A4 portrait; margin: 3.0cm 1.8cm 1.8cm 1.8cm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 10.5pt; color: #111827; line-height: 1.45; margin: 0; padding: 0; }
        header { position: fixed; top: -3.0cm; left: -1.8cm; right: -1.8cm; height: 2.5cm; }
        header img { width: 100%; height: auto; display: block; }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .underline { text-decoration: underline; }
        .justify { text-align: justify; }
        .page-break { page-break-before: always; }
        table.meta-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.meta-table td { vertical-align: top; padding: 3px 4px; }
        table.sig-table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        table.sig-table td { text-align: center; vertical-align: top; }
        .table-block { page-break-inside: avoid; margin-bottom: 12px; }
        table.data-table { width: 100%; border-collapse: collapse; margin-top: 4px; margin-bottom: 6px; font-size: 9.2pt; page-break-inside: avoid; }
        table.data-table tr { page-break-inside: avoid; }
        table.data-table th, table.data-table td { border: 1px solid #334155; padding: 4px 6px; vertical-align: top; }
        table.data-table th { background-color: #f1f5f9; font-weight: bold; text-align: center; }
        .section-title { font-size: 10.5pt; font-weight: bold; margin-top: 6px; margin-bottom: 3px; text-transform: uppercase; page-break-after: avoid; }
        .level-title { font-size: 9.5pt; font-weight: bold; color: #b91c1c; margin-top: 3px; margin-bottom: 2px; text-transform: uppercase; page-break-after: avoid; }
        .member-item { margin: 0; padding: 0; }
    </style>
</head>
<body>
    @php
        $config = $decree['config'];
        $signers = $config['signers'] ?? [];
        $signerWidth = count($signers) > 0 ? round(100 / count($signers), 2) : 50;
    @endphp

    @if(!empty($headerImageBase64))
        <header>
            <img src="{{ $headerImageBase64 }}" alt="Header Resmi PMI">
        </header>
    @endif

    <!-- HALAMAN 1: SURAT KEPUTUSAN -->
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

    <table class="meta-table" style="margin-top: 14px;">
        <tr>
            <td style="width: 24%;" class="bold">MENIMBANG</td>
            <td style="width: 3%;" class="bold">:</td>
            <td>
                <table style="width: 100%; border-collapse: collapse;">
                    @foreach($config['menimbang'] as $idx => $line)
                        <tr>
                            <td style="width: 18px; vertical-align: top; padding: 1px 0;">{{ $idx + 1 }}.</td>
                            <td style="vertical-align: top; padding: 1px 0;" class="justify">{{ $line }}</td>
                        </tr>
                    @endforeach
                </table>
            </td>
        </tr>
        <tr>
            <td class="bold">MENGINGAT</td>
            <td class="bold">:</td>
            <td>
                <table style="width: 100%; border-collapse: collapse;">
                    @foreach($config['mengingat'] as $idx => $line)
                        <tr>
                            <td style="width: 18px; vertical-align: top; padding: 1px 0;">{{ $idx + 1 }}.</td>
                            <td style="vertical-align: top; padding: 1px 0;">{{ $line }}</td>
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
                <td style="width: 24%;" class="bold">{{ $item['label'] ?? '' }}</td>
                <td style="width: 3%;" class="bold">{{ !empty($item['label']) ? ':' : '' }}</td>
                <td class="justify">{{ $item['text'] ?? '' }}</td>
            </tr>
        @endforeach
    </table>

    <div style="margin-top: 18px; width: 100%; text-align: right;">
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

    <!-- HALAMAN 2 DST: LAMPIRAN -->
    <div class="page-break"></div>

    <div class="center" style="margin-bottom: 12px;">
        <div class="bold" style="font-size: 12pt;">LAMPIRAN SURAT KEPUTUSAN</div>
        <div style="font-size: 9.5pt;">Nomor: {{ $config['sk_number'] }}</div>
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
                                <td class="bold">
                                    <div>{{ $row['school_name'] }}</div>
                                    @if(!empty($row['team_label']))
                                        <div style="font-size: 8.5pt; font-weight: normal; color: #334155; margin-top: 2px;">{{ $row['team_label'] }}</div>
                                    @endif
                                </td>
                                @if($config['show_members'])
                                    <td>
                                        @if(!empty($row['members']))
                                            @foreach($row['members'] as $idx => $memberName)
                                                <div class="member-item">{{ $idx + 1 }}. {{ $memberName }}</div>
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
</body>
</html>
