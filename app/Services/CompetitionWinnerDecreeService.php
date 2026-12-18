<?php

namespace App\Services;

use App\Models\CompetitionCategory;
use App\Models\CompetitionEvent;
use App\Models\CompetitionParticipantTeam;
use Illuminate\Support\Collection;
use ZipArchive;

class CompetitionWinnerDecreeService
{
    /**
     * Susun seluruh data SK Pengesahan Pemenang & Lampiran dari database lomba.
     *
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    public function buildDecreeData(CompetitionEvent $event, array $meta = []): array
    {
        $skNumber = trim((string) ($meta['sk_number'] ?? '')) ?: '169/SK/SUABHAKTIBERKARYA/PMR/XII/2026';
        $city = trim((string) ($meta['city'] ?? '')) ?: 'Bogor';
        $decreeDate = trim((string) ($meta['decree_date'] ?? '')) ?: ($event->start_date ? $event->start_date->translatedFormat('d F Y') : '19 Desember 2026');
        $advisorName = trim((string) ($meta['advisor_name'] ?? '')) ?: 'Abdul Hamid Saputra, S.Hum., M.Pd.';
        $advisorNip = trim((string) ($meta['advisor_nip'] ?? '')) ?: 'NIP. 199805102025211039';
        $chairName = trim((string) ($meta['chair_name'] ?? '')) ?: 'Muhamad Fachri';
        $chairNis = trim((string) ($meta['chair_nis'] ?? '')) ?: 'NIS. 2526210316';

        $categories = CompetitionCategory::where('competition_event_id', $event->id)
            ->where('is_active', true)
            ->with([
                'assignedJuries',
                'scores' => fn ($q) => $q->with(['team.registration']),
            ])
            ->orderBy('order_position')
            ->orderBy('id')
            ->get();

        // Kumpulkan pemenang per kategori + hitung Juara Umum per tingkatan
        $categoryWinnersById = [];
        $schoolPointsByLevel = [
            'Mula' => [],
            'Madya' => [],
            'Wira' => [],
        ];

        foreach ($categories as $cat) {
            $officialScores = $cat->getWinners()
                ->filter(fn ($score) => $score->team && ($score->team->is_active !== false))
                ->sortBy(fn ($score) => $score->official_rank ?? $score->rank ?? 9999)
                ->values();

            $top5 = $officialScores
                ->filter(fn ($score) => $score->rank !== null && (int) $score->rank >= 1 && (int) $score->rank <= 5)
                ->take(5)
                ->values();

            $rows = [];
            for ($r = 1; $r <= 5; $r++) {
                $score = $top5->firstWhere('rank', $r);
                $team = $score?->team;
                $schoolName = $team?->registration?->school_name ?: ($team?->team_name ?: '');
                $members = $team ? $this->extractMemberNames($team) : [];

                $rows[] = [
                    'no' => $r,
                    'rank' => $r,
                    'rank_label' => match ($r) {
                        1 => 'Juara 1',
                        2 => 'Juara 2',
                        3 => 'Juara 3',
                        4 => 'Harapan 1',
                        5 => 'Harapan 2',
                        default => 'Peringkat '.$r,
                    },
                    'school_name' => $schoolName !== '' ? $schoolName : '-',
                    'team_label' => $team?->team_label ?: '',
                    'members' => $members,
                    'final_score' => $score?->final_score,
                ];
            }

            $categoryWinnersById[$cat->id] = [
                'category' => $cat,
                'rows' => $rows,
                'champion_school' => $rows[0]['school_name'] ?? '-',
            ];

            // Akumulasi poin Juara Umum per tingkatan
            $lvl = $cat->level;
            if (isset($schoolPointsByLevel[$lvl])) {
                foreach ($officialScores as $score) {
                    $pts = (int) ($score->points_earned ?? 0);
                    $rank = (int) ($score->rank ?? 0);
                    if ($pts <= 0 && ($rank < 1 || $rank > 5)) {
                        continue;
                    }
                    $school = $score->team?->registration?->school_name ?: ($score->team?->team_name ?: null);
                    if (! $school) {
                        continue;
                    }
                    $key = strtoupper(trim($school));
                    if (! isset($schoolPointsByLevel[$lvl][$key])) {
                        $schoolPointsByLevel[$lvl][$key] = [
                            'school_name' => $school,
                            'total_points' => 0,
                            'gold' => 0,
                            'silver' => 0,
                            'bronze' => 0,
                        ];
                    }
                    $schoolPointsByLevel[$lvl][$key]['total_points'] += $pts;
                    if ($rank === 1) {
                        $schoolPointsByLevel[$lvl][$key]['gold']++;
                    } elseif ($rank === 2) {
                        $schoolPointsByLevel[$lvl][$key]['silver']++;
                    } elseif ($rank === 3) {
                        $schoolPointsByLevel[$lvl][$key]['bronze']++;
                    }
                }
            }
        }

        // Susun grup lampiran persis urutan resmi SK PEMENANG LOMBA SBB IV.docx
        $usedCategoryIds = [];
        $attachmentSections = [];

        $groupDefinitions = [
            [
                'title' => 'LOMBA PERTOLONGAN PERTAMA PUTRA',
                'levels' => ['Mula', 'Madya', 'Wira'],
                'matcher' => fn (CompetitionCategory $c) => $this->matchesKeyword($c, ['pertolongan pertama', 'lpp']) && $c->gender_category === 'Putra',
            ],
            [
                'title' => 'LOMBA PERTOLONGAN PERTAMA PUTRI',
                'levels' => ['Mula', 'Madya', 'Wira'],
                'matcher' => fn (CompetitionCategory $c) => $this->matchesKeyword($c, ['pertolongan pertama', 'lpp']) && $c->gender_category === 'Putri',
            ],
            [
                'title' => 'LOMBA PENDIDIKAN REMAJA SEBAYA',
                'levels' => ['Madya', 'Wira'],
                'matcher' => fn (CompetitionCategory $c) => $this->matchesKeyword($c, ['pendidikan remaja sebaya', 'prs']),
            ],
            [
                'title' => 'LOMBA KETANGKASAN TANDU REGULER MULA',
                'levels' => ['Mula'],
                'matcher' => fn (CompetitionCategory $c) => $this->matchesKeyword($c, ['tandu', 'lktr']) && $c->level === 'Mula',
            ],
            [
                'title' => 'LOMBA KETANGKASAN TANDU REGULER PUTRA',
                'levels' => ['Madya', 'Wira'],
                'matcher' => fn (CompetitionCategory $c) => $this->matchesKeyword($c, ['tandu', 'lktr']) && $c->gender_category === 'Putra',
            ],
            [
                'title' => 'LOMBA KETANGKASAN TANDU REGULER PUTRI',
                'levels' => ['Madya', 'Wira'],
                'matcher' => fn (CompetitionCategory $c) => $this->matchesKeyword($c, ['tandu', 'lktr']) && $c->gender_category === 'Putri',
            ],
            [
                'title' => 'LOMBA OLIMPIADE KEPALANGMERAHAN',
                'levels' => ['Madya', 'Wira'],
                'matcher' => fn (CompetitionCategory $c) => $this->matchesKeyword($c, ['olimpiade', 'olympiade', 'olim']),
            ],
            [
                'title' => 'LOMBA CEPAT TEPAT',
                'levels' => ['Madya', 'Wira'],
                'matcher' => fn (CompetitionCategory $c) => $this->matchesKeyword($c, ['cepat tepat', 'cerdas cermat', 'lct']),
            ],
            [
                'title' => 'LOMBA MEWARNAI',
                'levels' => ['Mula'],
                'matcher' => fn (CompetitionCategory $c) => $this->matchesKeyword($c, ['mewarnai']),
            ],
            [
                'title' => 'LOMBA KETANGKASAN CUCI TANGAN',
                'levels' => ['Mula'],
                'matcher' => fn (CompetitionCategory $c) => $this->matchesKeyword($c, ['cuci tangan', 'lkct']),
            ],
        ];

        $sectionNo = 1;
        foreach ($groupDefinitions as $def) {
            $subTables = [];
            foreach ($def['levels'] as $lvl) {
                $cat = $categories->first(fn (CompetitionCategory $c) => $c->level === $lvl && ($def['matcher'])($c) && ! in_array($c->id, $usedCategoryIds, true));
                if ($cat) {
                    $usedCategoryIds[] = $cat->id;
                    $subTables[] = [
                        'level' => strtoupper($lvl),
                        'rows' => $categoryWinnersById[$cat->id]['rows'],
                    ];
                } else {
                    $subTables[] = [
                        'level' => strtoupper($lvl),
                        'rows' => $this->emptyWinnerRows(),
                    ];
                }
            }

            $attachmentSections[] = [
                'number' => $sectionNo++,
                'title' => $def['title'],
                'tables' => $subTables,
            ];
        }

        // PMR Favorit (Madya & Wira)
        $pmrFavoriteRows = [];
        $favNo = 1;
        foreach (['Madya', 'Wira'] as $lvl) {
            $favCat = $categories->first(fn (CompetitionCategory $c) => $c->level === $lvl && $this->matchesKeyword($c, ['favorite', 'favorit', 'fav']));
            if ($favCat) {
                $usedCategoryIds[] = $favCat->id;
                $winnerSchool = $categoryWinnersById[$favCat->id]['champion_school'] ?? '-';
            } else {
                $winnerSchool = '-';
            }
            $pmrFavoriteRows[] = [
                'no' => $favNo++,
                'level' => strtoupper($lvl),
                'school_name' => $winnerSchool,
            ];
        }

        // Cabang aktif lain (jika ada cabang tambahan di luar daftar standar)
        foreach ($categories as $cat) {
            if (in_array($cat->id, $usedCategoryIds, true)) {
                continue;
            }
            $attachmentSections[] = [
                'number' => $sectionNo++,
                'title' => strtoupper($cat->name.($cat->gender_category !== 'Umum' ? ' '.$cat->gender_category : '')),
                'tables' => [
                    [
                        'level' => strtoupper($cat->level),
                        'rows' => $categoryWinnersById[$cat->id]['rows'],
                    ],
                ],
            ];
        }

        // Juara Umum (Mula, Madya, Wira)
        $juaraUmumRows = [];
        $juNo = 1;
        foreach (['Mula', 'Madya', 'Wira'] as $lvl) {
            $ranked = Collection::make($schoolPointsByLevel[$lvl])
                ->sort(function (array $a, array $b): int {
                    if ($b['total_points'] !== $a['total_points']) {
                        return $b['total_points'] <=> $a['total_points'];
                    }
                    if ($b['gold'] !== $a['gold']) {
                        return $b['gold'] <=> $a['gold'];
                    }
                    if ($b['silver'] !== $a['silver']) {
                        return $b['silver'] <=> $a['silver'];
                    }

                    return $b['bronze'] <=> $a['bronze'];
                })
                ->values();

            $top = $ranked->first();
            $juaraUmumRows[] = [
                'no' => $juNo++,
                'level' => strtoupper($lvl),
                'school_name' => $top ? $top['school_name'] : '-',
                'total_points' => $top ? $top['total_points'] : 0,
            ];
        }

        return [
            'event' => $event,
            'meta' => [
                'sk_number' => $skNumber,
                'city' => $city,
                'decree_date' => $decreeDate,
                'advisor_name' => $advisorName,
                'advisor_nip' => $advisorNip,
                'chair_name' => $chairName,
                'chair_nis' => $chairNis,
            ],
            'sections' => $attachmentSections,
            'pmr_favorite' => $pmrFavoriteRows,
            'juara_umum' => $juaraUmumRows,
        ];
    }

    /**
     * Generate file Word (.docx) dengan header 100% identik dari public/SK PEMENANG LOMBA SBB IV.docx.
     *
     * @param  array<string, mixed>  $data
     */
    public function generateDocx(array $data): string
    {
        $templatePath = public_path('SK PEMENANG LOMBA SBB IV.docx');
        $tempPath = tempnam(sys_get_temp_dir(), 'sk_sbb_').'.docx';

        if (file_exists($templatePath)) {
            copy($templatePath, $tempPath);
        } else {
            throw new \RuntimeException('File template SK PEMENANG LOMBA SBB IV.docx tidak ditemukan.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tempPath) !== true) {
            throw new \RuntimeException('Gagal membuka arsip template DOCX.');
        }

        $origXml = $zip->getFromName('word/document.xml') ?: '';
        $headerRefId = 'rId8';
        if (preg_match('/<w:headerReference[^>]*r:id="([^"]+)"/', $origXml, $m)) {
            $headerRefId = $m[1];
        }

        $newDocumentXml = $this->buildWordDocumentXml($data, $headerRefId);
        $zip->addFromString('word/document.xml', $newDocumentXml);
        $zip->close();

        return $tempPath;
    }

    /**
     * Ekstrak daftar nama peserta dari kolom members_list regu.
     *
     * @return array<int, string>
     */
    protected function extractMemberNames(CompetitionParticipantTeam $team): array
    {
        $raw = $team->members_list;
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($raw)) {
            return [];
        }

        $names = [];
        foreach ($raw as $entry) {
            if (is_string($entry)) {
                $clean = trim($entry);
                if ($clean !== '') {
                    $names[] = $clean;
                }
            } elseif (is_array($entry)) {
                $clean = trim((string) ($entry['name'] ?? $entry['nama'] ?? $entry['full_name'] ?? ''));
                if ($clean !== '') {
                    $names[] = $clean;
                }
            }
        }

        return $names;
    }

    /**
     * @param  array<int, string>  $keywords
     */
    protected function matchesKeyword(CompetitionCategory $category, array $keywords): bool
    {
        $haystack = strtolower(($category->name ?? '').' '.($category->code ?? ''));
        foreach ($keywords as $kw) {
            if (str_contains($haystack, strtolower($kw))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function emptyWinnerRows(): array
    {
        $rows = [];
        for ($r = 1; $r <= 5; $r++) {
            $rows[] = [
                'no' => $r,
                'rank' => $r,
                'rank_label' => match ($r) {
                    1 => 'Juara 1',
                    2 => 'Juara 2',
                    3 => 'Juara 3',
                    4 => 'Harapan 1',
                    5 => 'Harapan 2',
                    default => 'Peringkat '.$r,
                },
                'school_name' => '-',
                'team_label' => '',
                'members' => [],
                'final_score' => null,
            ];
        }

        return $rows;
    }

    /**
     * Bangun XML isi word/document.xml resmi dengan mempertahankan headerReference asli.
     *
     * @param  array<string, mixed>  $data
     */
    protected function buildWordDocumentXml(array $data, string $headerRefId): string
    {
        $meta = $data['meta'];
        $e = fn (string $text): string => htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $p = function (string $text, bool $bold = false, string $align = 'left', int $sizeHalfPt = 22, int $spaceAfter = 80) use ($e): string {
            $bTag = $bold ? '<w:b/>' : '';
            $jc = '<w:jc w:val="'.$align.'"/>';

            return '<w:p><w:pPr>'.$jc.'<w:spacing w:after="'.$spaceAfter.'" w:line="260" w:lineRule="auto"/></w:pPr>'
                .'<w:r><w:rPr><w:rFonts w:ascii="Arial" w:hAnsi="Arial"/>'.$bTag.'<w:sz w:val="'.$sizeHalfPt.'"/></w:rPr>'
                .'<w:t xml:space="preserve">'.$e($text).'</w:t></w:r></w:p>';
        };

        $cell = function (array $lines, int $widthDxa, bool $bold = false, string $align = 'left', bool $shaded = false) use ($e): string {
            $shd = $shaded ? '<w:shd w:val="clear" w:color="auto" w:fill="F1F5F9"/>' : '';
            $bTag = $bold ? '<w:b/>' : '';
            $paragraphs = '';
            foreach ($lines as $line) {
                $paragraphs .= '<w:p><w:pPr><w:jc w:val="'.$align.'"/><w:spacing w:after="40" w:line="240" w:lineRule="auto"/></w:pPr>'
                    .'<w:r><w:rPr><w:rFonts w:ascii="Arial" w:hAnsi="Arial"/>'.$bTag.'<w:sz w:val="19"/></w:rPr>'
                    .'<w:t xml:space="preserve">'.$e((string) $line).'</w:t></w:r></w:p>';
            }
            if ($paragraphs === '') {
                $paragraphs = '<w:p/>';
            }

            return '<w:tc><w:tcPr><w:tcW w:w="'.$widthDxa.'" w:type="dxa"/>'.$shd
                .'<w:tcMar><w:top w:w="70" w:type="dxa"/><w:bottom w:w="70" w:type="dxa"/><w:left w:w="100" w:type="dxa"/><w:right w:w="100" w:type="dxa"/></w:tcMar>'
                .'</w:tcPr>'.$paragraphs.'</w:tc>';
        };

        $tableWrap = function (string $rowsXml): string {
            return '<w:tbl><w:tblPr><w:tblW w:w="9600" w:type="dxa"/><w:tblBorders>'
                .'<w:top w:val="single" w:sz="6" w:space="0" w:color="334155"/>'
                .'<w:left w:val="single" w:sz="6" w:space="0" w:color="334155"/>'
                .'<w:bottom w:val="single" w:sz="6" w:space="0" w:color="334155"/>'
                .'<w:right w:val="single" w:sz="6" w:space="0" w:color="334155"/>'
                .'<w:insideH w:val="single" w:sz="4" w:space="0" w:color="94A3B8"/>'
                .'<w:insideV w:val="single" w:sz="4" w:space="0" w:color="94A3B8"/>'
                .'</w:tblBorders></w:tblPr>'.$rowsXml.'</w:tbl>';
        };

        $body = '';
        // HALAMAN 1: SURAT KEPUTUSAN
        $body .= $p('SURAT KEPUTUSAN', true, 'center', 28, 40);
        $body .= $p('No: '.$meta['sk_number'], true, 'center', 22, 120);
        $body .= $p('TENTANG', true, 'center', 22, 40);
        $body .= $p('PENGESAHAN PEMENANG', true, 'center', 22, 40);
        $body .= $p('LOMBA SUA BHAKTI BERKARYA IV', true, 'center', 22, 40);
        $body .= $p('PMR UNIT SMAN 1 CIAWI PERIODE 2026', true, 'center', 22, 200);

        $body .= $p('MENIMBANG:', true, 'left', 21, 60);
        $body .= $p('1. Bahwa Hasil penilaian dewan juri pada kegiatan Lomba Sua Bhakti Berkarya IV Palang Merah Remaja Wira Unit SMAN 1 Ciawi Tahun 2026.', false, 'both', 21, 60);
        $body .= $p('2. Bahwa untuk memberikan penghargaan kepada peserta yang telah mengikuti dan memperoleh prestasi pada kegiatan Lomba Sua Bhakti Berkarya IV.', false, 'both', 21, 60);
        $body .= $p('3. Bahwa untuk menetapkan peserta terbaik sebagai pemenang Lomba Sua Bhakti Berkarya IV Palang Merah Remaja Wira Unit SMAN 1 Ciawi Tahun 2026.', false, 'both', 21, 140);

        $body .= $p('MENGINGAT:', true, 'left', 21, 60);
        $body .= $p('1. AD-ART dan Renstra PMI Tahun 2019-2024', false, 'left', 21, 40);
        $body .= $p('2. Pedoman Manajemen Palang Merah Remaja tahun 2008', false, 'left', 21, 40);
        $body .= $p('3. Rapat pengurus PMR WIRA UNIT SMAN 1 CIAWI', false, 'left', 21, 40);
        $body .= $p('4. PPUO dan GBHO', false, 'left', 21, 140);

        $body .= $p('MEMPERHATIKAN:', true, 'left', 21, 60);
        $body .= $p('Hasil penilaian dewan juri dalam Lomba Sua Bhakti Berkarya IV Palang Merah Remaja Wira Unit SMAN 1 Ciawi Tahun 2026.', false, 'both', 21, 160);

        $body .= $p('MEMUTUSKAN', true, 'center', 23, 80);
        $body .= $p('MENETAPKAN:', true, 'left', 21, 60);
        $body .= $p('Pertama: Nama-nama peserta yang tercantum dalam lampiran Surat Keputusan ini sebagai Pemenang Lomba Sua Bhakti Berkarya IV Tahun 2026.', false, 'both', 21, 60);
        $body .= $p('Kedua: Keputusan pemenang ditetapkan berdasarkan hasil penilaian dewan juri dan bersifat final serta tidak dapat diganggu gugat.', false, 'both', 21, 60);
        $body .= $p('Ketiga: Surat Keputusan ini berlaku sejak tanggal ditetapkan dan akan ditinjau kembali apabila di kemudian hari terdapat kekeliruan dalam penetapannya.', false, 'both', 21, 200);

        $body .= $p('Ditetapkan di: '.$meta['city'], false, 'right', 21, 40);
        $body .= $p('Tanggal: '.$meta['decree_date'], false, 'right', 21, 160);
        $body .= $p('Menyetujui,', true, 'center', 21, 100);

        // Tabel Tanda Tangan Tanpa Border
        $sigRow = '<w:tr>'
            .'<w:tc><w:tcPr><w:tcW w:w="4800" w:type="dxa"/></w:tcPr>'
            .$p('Pembina PMR,', false, 'center', 21, 560)
            .$p($meta['advisor_name'], true, 'center', 21, 40)
            .$p($meta['advisor_nip'], false, 'center', 20, 40)
            .'</w:tc>'
            .'<w:tc><w:tcPr><w:tcW w:w="4800" w:type="dxa"/></w:tcPr>'
            .$p('Ketua Pelaksana,', false, 'center', 21, 560)
            .$p($meta['chair_name'], true, 'center', 21, 40)
            .$p($meta['chair_nis'], false, 'center', 20, 40)
            .'</w:tc>'
            .'</w:tr>';
        $body .= '<w:tbl><w:tblPr><w:tblW w:w="9600" w:type="dxa"/><w:tblBorders>'
            .'<w:top w:val="none"/><w:left w:val="none"/><w:bottom w:val="none"/><w:right w:val="none"/><w:insideH w:val="none"/><w:insideV w:val="none"/>'
            .'</w:tblBorders></w:tblPr>'.$sigRow.'</w:tbl>';

        // PAGE BREAK ke Lampiran
        $body .= '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';
        $body .= $p('LAMPIRAN SURAT KEPUTUSAN', true, 'center', 25, 40);
        $body .= $p('Nomor: '.$meta['sk_number'], true, 'center', 20, 180);

        // Tabel Lampiran per Cabang Lomba
        foreach ($data['sections'] as $section) {
            $body .= $p($section['number'].'. '.$section['title'], true, 'left', 22, 80);
            foreach ($section['tables'] as $sub) {
                $body .= $p($sub['level'], true, 'left', 20, 60);
                $rowsXml = '<w:tr><w:trPr><w:tblHeader/><w:cantSplit/></w:trPr>'
                    .$cell(['No'], 700, true, 'center', true)
                    .$cell(['Peringkat'], 1500, true, 'center', true)
                    .$cell(['Nama Sekolah'], 3400, true, 'left', true)
                    .$cell(['Nama Peserta'], 4000, true, 'left', true)
                    .'</w:tr>';

                foreach ($sub['rows'] as $row) {
                    $memberLines = ! empty($row['members'])
                        ? array_map(fn ($name, $idx) => ($idx + 1).'. '.$name, $row['members'], array_keys($row['members']))
                        : ['-'];

                    $rowsXml .= '<w:tr><w:trPr><w:cantSplit/></w:trPr>'
                        .$cell([$row['no'].'.'], 700, false, 'center', false)
                        .$cell([$row['rank_label']], 1500, true, 'center', false)
                        .$cell([$row['school_name']], 3400, false, 'left', false)
                        .$cell($memberLines, 4000, false, 'left', false)
                        .'</w:tr>';
                }
                $body .= $tableWrap($rowsXml);
                $body .= $p('', false, 'left', 16, 100);
            }
        }

        // PMR FAVORIT
        $body .= $p('PMR FAVORIT', true, 'left', 22, 80);
        $favRowsXml = '<w:tr>'
            .$cell(['No'], 800, true, 'center', true)
            .$cell(['Tingkatan'], 2400, true, 'center', true)
            .$cell(['Nama Sekolah'], 6400, true, 'left', true)
            .'</w:tr>';
        foreach ($data['pmr_favorite'] as $fav) {
            $favRowsXml .= '<w:tr>'
                .$cell([$fav['no'].'.'], 800, false, 'center', false)
                .$cell([$fav['level']], 2400, true, 'center', false)
                .$cell([$fav['school_name']], 6400, false, 'left', false)
                .'</w:tr>';
        }
        $body .= $tableWrap($favRowsXml);
        $body .= $p('', false, 'left', 16, 120);

        // JUARA UMUM
        $body .= $p('JUARA UMUM', true, 'left', 22, 80);
        $juRowsXml = '<w:tr>'
            .$cell(['No'], 800, true, 'center', true)
            .$cell(['Tingkatan'], 2400, true, 'center', true)
            .$cell(['Nama Sekolah'], 6400, true, 'left', true)
            .'</w:tr>';
        foreach ($data['juara_umum'] as $ju) {
            $juRowsXml .= '<w:tr>'
                .$cell([$ju['no'].'.'], 800, false, 'center', false)
                .$cell([$ju['level']], 2400, true, 'center', false)
                .$cell([$ju['school_name']], 6400, true, 'left', false)
                .'</w:tr>';
        }
        $body .= $tableWrap($juRowsXml);

        $sectPr = '<w:sectPr><w:headerReference w:type="default" r:id="'.$e($headerRefId).'"/>'
            .'<w:pgSz w:w="11910" w:h="16840"/>'
            .'<w:pgMar w:top="1750" w:right="1134" w:bottom="1134" w:left="1134" w:header="0" w:footer="720" w:gutter="0"/>'
            .'</w:sectPr>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<w:body>'.$body.$sectPr.'</w:body></w:document>';
    }
}
