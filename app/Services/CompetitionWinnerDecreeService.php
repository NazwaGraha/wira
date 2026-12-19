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
     * Default konfigurasi SK persis sesuai dokumen public/SK PEMENANG LOMBA SBB IV.docx.
     *
     * @return array<string, mixed>
     */
    public function defaultConfig(CompetitionEvent $event): array
    {
        $year = $event->start_date ? $event->start_date->format('Y') : '2026';
        $eventTitleUpper = strtoupper($event->title ?: 'LOMBA SUA BHAKTI BERKARYA IV');

        return [
            'header_image_path' => null,
            'sk_number' => "169/SK/SUABHAKTIBERKARYA/PMR/XII/{$year}",
            'title_lines' => [
                'PENGESAHAN PEMENANG',
                str_starts_with($eventTitleUpper, 'LOMBA ') ? $eventTitleUpper : 'LOMBA '.$eventTitleUpper,
                "PMR UNIT SMAN 1 CIAWI PERIODE {$year}",
            ],
            'menimbang' => [
                "Bahwa Hasil penilaian dewan juri pada kegiatan Lomba Sua Bhakti Berkarya IV Palang Merah Remaja Wira Unit SMAN 1 Ciawi Tahun {$year}.",
                'Bahwa untuk memberikan penghargaan kepada peserta yang telah mengikuti dan memperoleh prestasi pada kegiatan Lomba Sua Bhakti Berkarya IV.',
                "Bahwa untuk menetapkan peserta terbaik sebagai pemenang Lomba Sua Bhakti Berkarya IV Palang Merah Remaja Wira Unit SMAN 1 Ciawi Tahun {$year}.",
            ],
            'mengingat' => [
                'AD-ART dan Renstra PMI Tahun 2019-2024',
                'Pedoman Manajemen Palang Merah Remaja tahun 2008',
                'Rapat pengurus PMR WIRA UNIT SMAN 1 CIAWI',
                'PPUO dan GBHO',
            ],
            'memperhatikan' => [
                "Hasil penilaian dewan juri dalam Lomba Sua Bhakti Berkarya IV Palang Merah Remaja Wira Unit SMAN 1 Ciawi Tahun {$year}.",
            ],
            'menetapkan' => [
                ['label' => 'Pertama', 'text' => "Nama-nama peserta yang tercantum dalam lampiran Surat Keputusan ini sebagai Pemenang Lomba Sua Bhakti Berkarya IV Tahun {$year}."],
                ['label' => 'Kedua', 'text' => 'Keputusan pemenang ditetapkan berdasarkan hasil penilaian dewan juri dan bersifat final serta tidak dapat diganggu gugat.'],
                ['label' => 'Ketiga', 'text' => 'Surat Keputusan ini berlaku sejak tanggal ditetapkan dan akan ditinjau kembali apabila di kemudian hari terdapat kekeliruan dalam penetapannya.'],
            ],
            'city' => 'Bogor',
            'decree_date' => $event->start_date ? $event->start_date->translatedFormat('d F Y') : '19 Desember 2026',
            'signers' => [
                [
                    'role' => 'Pembina PMR,',
                    'name' => 'Abdul Hamid Saputra, S.Hum., M.Pd.',
                    'id_number' => 'NIP. 199805102025211039',
                ],
                [
                    'role' => 'Ketua Pelaksana,',
                    'name' => 'Muhamad Fachri',
                    'id_number' => 'NIS. 2526210316',
                ],
            ],
            'max_rank' => 5,
            'show_members' => true,
            'show_pmr_favorite' => true,
            'show_juara_umum' => true,
        ];
    }

    /**
     * Gabungkan konfigurasi tersimpan pada event dengan default & override query opsional.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public function resolveConfig(CompetitionEvent $event, array $overrides = []): array
    {
        $defaults = $this->defaultConfig($event);
        $saved = is_array($event->winner_decree_config) ? $event->winner_decree_config : [];
        $config = array_merge($defaults, $saved);

        // Dukungan override cepat dari query parameter (kompatibel dengan tautan lama)
        if (! empty($overrides['sk_number'])) {
            $config['sk_number'] = trim((string) $overrides['sk_number']);
        }
        if (! empty($overrides['city'])) {
            $config['city'] = trim((string) $overrides['city']);
        }
        if (! empty($overrides['decree_date'])) {
            $config['decree_date'] = trim((string) $overrides['decree_date']);
        }

        $signers = is_array($config['signers'] ?? null) && count($config['signers']) > 0
            ? array_values($config['signers'])
            : $defaults['signers'];

        if (! empty($overrides['advisor_name']) && isset($signers[0])) {
            $signers[0]['name'] = trim((string) $overrides['advisor_name']);
        }
        if (! empty($overrides['advisor_nip']) && isset($signers[0])) {
            $signers[0]['id_number'] = trim((string) $overrides['advisor_nip']);
        }
        if (! empty($overrides['chair_name']) && isset($signers[1])) {
            $signers[1]['name'] = trim((string) $overrides['chair_name']);
        }
        if (! empty($overrides['chair_nis']) && isset($signers[1])) {
            $signers[1]['id_number'] = trim((string) $overrides['chair_nis']);
        }

        $config['signers'] = $signers;
        $config['max_rank'] = in_array((int) ($config['max_rank'] ?? 5), [3, 5], true) ? (int) $config['max_rank'] : 5;
        $config['show_members'] = (bool) ($config['show_members'] ?? true);
        $config['show_pmr_favorite'] = (bool) ($config['show_pmr_favorite'] ?? true);
        $config['show_juara_umum'] = (bool) ($config['show_juara_umum'] ?? true);

        return $config;
    }

    /**
     * Dapatkan URL dan path absolut gambar Header Resmi PMI (custom atau default identik DOCX).
     *
     * @param  array<string, mixed>  $config
     * @return array{url: string, path: string, is_custom: bool}
     */
    public function resolveHeaderImage(array $config): array
    {
        $customRel = trim((string) ($config['header_image_path'] ?? ''));
        if ($customRel !== '') {
            $publicMirror = public_path('storage/'.ltrim($customRel, '/'));
            $storagePath = storage_path('app/public/'.ltrim($customRel, '/'));

            if (file_exists($publicMirror)) {
                return [
                    'url' => asset('storage/'.ltrim($customRel, '/')),
                    'path' => $publicMirror,
                    'is_custom' => true,
                ];
            }
            if (file_exists($storagePath)) {
                return [
                    'url' => asset('storage/'.ltrim($customRel, '/')),
                    'path' => $storagePath,
                    'is_custom' => true,
                ];
            }
        }

        return [
            'url' => asset('images/sk_header_pmi_official.png'),
            'path' => public_path('images/sk_header_pmi_official.png'),
            'is_custom' => false,
        ];
    }

    /**
     * Susun seluruh data SK Pengesahan Pemenang & Lampiran dari database lomba.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public function buildDecreeData(CompetitionEvent $event, array $overrides = []): array
    {
        $config = $this->resolveConfig($event, $overrides);
        $headerInfo = $this->resolveHeaderImage($config);
        $maxRank = (int) $config['max_rank'];

        $categories = CompetitionCategory::where('competition_event_id', $event->id)
            ->where('is_active', true)
            ->with([
                'assignedJuries',
                'scores' => fn ($q) => $q->with(['team.registration']),
            ])
            ->orderBy('order_position')
            ->orderBy('id')
            ->get();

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

            $topRanked = $officialScores
                ->filter(function ($score) use ($maxRank): bool {
                    $resolvedRank = (int) ($score->official_rank ?? $score->rank ?? 0);

                    return $resolvedRank >= 1 && $resolvedRank <= $maxRank;
                })
                ->take($maxRank)
                ->values();

            $rows = [];
            for ($r = 1; $r <= $maxRank; $r++) {
                $score = $topRanked->first(fn ($s) => (int) ($s->official_rank ?? $s->rank ?? 0) === $r);
                $team = $score?->team;
                $schoolName = trim((string) ($team?->registration?->school_name ?: ($team?->team_name ?: '')));
                $teamLabel = trim((string) ($team?->team_label ?? ''));
                if ($teamLabel === '' && $team) {
                    $rawTeamName = trim((string) ($team->team_name ?? ''));
                    if ($rawTeamName !== '' && strcasecmp($rawTeamName, $schoolName) !== 0) {
                        if ($schoolName !== '' && stripos($rawTeamName, $schoolName) === 0) {
                            $teamLabel = trim(ltrim(substr($rawTeamName, strlen($schoolName)), ' -–—•|/()'));
                        } else {
                            $teamLabel = $rawTeamName;
                        }
                    }
                }
                $members = ($team && $config['show_members']) ? $this->extractMemberNames($team) : [];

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
                    'team_label' => $teamLabel,
                    'members' => $members,
                    'final_score' => $score?->final_score,
                ];
            }

            $categoryWinnersById[$cat->id] = [
                'category' => $cat,
                'rows' => $rows,
                'champion_school' => $rows[0]['school_name'] ?? '-',
            ];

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
                        'rows' => $this->emptyWinnerRows($maxRank),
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

        // Cabang aktif tambahan di edisi tahun baru otomatis ikut masuk Lampiran!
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

        $signers = $config['signers'];
        $attachmentPages = $this->paginateAttachmentBlocks(
            $attachmentSections,
            $config['show_pmr_favorite'] ? $pmrFavoriteRows : [],
            $config['show_juara_umum'] ? $juaraUmumRows : []
        );

        return [
            'event' => $event,
            'config' => $config,
            'header' => $headerInfo,
            'meta' => [
                'sk_number' => $config['sk_number'],
                'city' => $config['city'],
                'decree_date' => $config['decree_date'],
                'advisor_name' => $signers[0]['name'] ?? '',
                'advisor_nip' => $signers[0]['id_number'] ?? '',
                'chair_name' => $signers[1]['name'] ?? '',
                'chair_nis' => $signers[1]['id_number'] ?? '',
            ],
            'sections' => $attachmentSections,
            'attachment_pages' => $attachmentPages,
            'pmr_favorite' => $pmrFavoriteRows,
            'juara_umum' => $juaraUmumRows,
        ];
    }

    /**
     * Bagi blok-blok tabel lampiran menjadi halaman-halaman A4 terpisah agar tidak menyambung panjang
     * dan tidak ada tabel yang terpotong di tengah halaman.
     *
     * @param  array<int, array<string, mixed>>  $sections
     * @param  array<int, array<string, mixed>>  $pmrFavoriteRows
     * @param  array<int, array<string, mixed>>  $juaraUmumRows
     * @return array<int, array<int, array<string, mixed>>>
     */
    protected function paginateAttachmentBlocks(array $sections, array $pmrFavoriteRows, array $juaraUmumRows): array
    {
        $blocks = [];

        foreach ($sections as $section) {
            foreach ($section['tables'] as $subIndex => $sub) {
                $rowUnits = 4; // header judul + header tabel
                foreach ($sub['rows'] as $row) {
                    $memberCount = is_array($row['members'] ?? null) ? count($row['members']) : 0;
                    $rowUnits += max(1.3, $memberCount * 0.95);
                }

                $blocks[] = [
                    'type' => 'category',
                    'section_title' => $subIndex === 0 ? ($section['number'].'. '.$section['title']) : null,
                    'level' => $sub['level'],
                    'rows' => $sub['rows'],
                    'units' => $rowUnits,
                ];
            }
        }

        if (! empty($pmrFavoriteRows)) {
            $blocks[] = [
                'type' => 'summary',
                'title' => 'PMR FAVORIT',
                'rows' => $pmrFavoriteRows,
                'units' => 6,
            ];
        }

        if (! empty($juaraUmumRows)) {
            $blocks[] = [
                'type' => 'summary',
                'title' => 'JUARA UMUM',
                'rows' => $juaraUmumRows,
                'units' => 7,
            ];
        }

        $pages = [];
        $currentPage = [];
        $currentUnits = 0.0;
        $firstPageLimit = 26.0; // Halaman Lampiran pertama punya judul "LAMPIRAN SURAT KEPUTUSAN"
        $nextPageLimit = 29.0;

        foreach ($blocks as $block) {
            $limit = empty($pages) ? $firstPageLimit : $nextPageLimit;
            if (! empty($currentPage) && ($currentUnits + $block['units']) > $limit) {
                $pages[] = $currentPage;
                $currentPage = [];
                $currentUnits = 0.0;
            }
            $currentPage[] = $block;
            $currentUnits += $block['units'];
        }

        if (! empty($currentPage)) {
            $pages[] = $currentPage;
        }

        return $pages;
    }

    /**
     * Generate file Word (.docx) dengan header & format persis public/SK PEMENANG LOMBA SBB IV.docx.
     *
     * @param  array<string, mixed>  $data
     */
    public function generateDocx(array $data): string
    {
        $templatePath = public_path('SK PEMENANG LOMBA SBB IV.docx');
        $tempPath = tempnam(sys_get_temp_dir(), 'sk_sbb_').'.docx';

        if (! file_exists($templatePath)) {
            throw new \RuntimeException('File template SK PEMENANG LOMBA SBB IV.docx tidak ditemukan.');
        }

        copy($templatePath, $tempPath);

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
    protected function emptyWinnerRows(int $maxRank = 5): array
    {
        $rows = [];
        for ($r = 1; $r <= $maxRank; $r++) {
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
     * @param  array<string, mixed>  $data
     */
    protected function buildWordDocumentXml(array $data, string $headerRefId): string
    {
        $config = $data['config'];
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
        $body .= $p('No: '.$config['sk_number'], true, 'center', 22, 120);
        $body .= $p('TENTANG', true, 'center', 22, 40);
        foreach ($config['title_lines'] as $tIdx => $tLine) {
            $isLast = ($tIdx === count($config['title_lines']) - 1);
            $body .= $p((string) $tLine, true, 'center', 22, $isLast ? 200 : 40);
        }

        $body .= $p('MENIMBANG:', true, 'left', 21, 60);
        foreach ($config['menimbang'] as $idx => $line) {
            $body .= $p(($idx + 1).'. '.$line, false, 'both', 21, $idx === count($config['menimbang']) - 1 ? 140 : 60);
        }

        $body .= $p('MENGINGAT:', true, 'left', 21, 60);
        foreach ($config['mengingat'] as $idx => $line) {
            $body .= $p(($idx + 1).'. '.$line, false, 'left', 21, $idx === count($config['mengingat']) - 1 ? 140 : 40);
        }

        $body .= $p('MEMPERHATIKAN:', true, 'left', 21, 60);
        foreach ($config['memperhatikan'] as $idx => $line) {
            $body .= $p((string) $line, false, 'both', 21, $idx === count($config['memperhatikan']) - 1 ? 160 : 60);
        }

        $body .= $p('MEMUTUSKAN', true, 'center', 23, 80);
        $body .= $p('MENETAPKAN:', true, 'left', 21, 60);
        foreach ($config['menetapkan'] as $idx => $item) {
            $lbl = trim((string) ($item['label'] ?? ''));
            $txt = trim((string) ($item['text'] ?? ''));
            $prefix = $lbl !== '' ? $lbl.': ' : '';
            $body .= $p($prefix.$txt, false, 'both', 21, $idx === count($config['menetapkan']) - 1 ? 200 : 60);
        }

        $body .= $p('Ditetapkan di: '.$config['city'], false, 'right', 21, 40);
        $body .= $p('Tanggal: '.$config['decree_date'], false, 'right', 21, 160);
        $body .= $p('Menyetujui,', true, 'center', 21, 100);

        // Tabel Tanda Tangan Fleksibel (2 atau 3 Pejabat)
        $signers = $config['signers'];
        $signerCount = max(1, count($signers));
        $colWidth = (int) floor(9600 / $signerCount);
        $sigCells = '';
        foreach ($signers as $signer) {
            $sigCells .= '<w:tc><w:tcPr><w:tcW w:w="'.$colWidth.'" w:type="dxa"/></w:tcPr>'
                .$p((string) ($signer['role'] ?? ''), false, 'center', 21, 560)
                .$p((string) ($signer['name'] ?? ''), true, 'center', 21, 40)
                .$p((string) ($signer['id_number'] ?? ''), false, 'center', 20, 40)
                .'</w:tc>';
        }
        $body .= '<w:tbl><w:tblPr><w:tblW w:w="9600" w:type="dxa"/><w:tblBorders>'
            .'<w:top w:val="none"/><w:left w:val="none"/><w:bottom w:val="none"/><w:right w:val="none"/><w:insideH w:val="none"/><w:insideV w:val="none"/>'
            .'</w:tblBorders></w:tblPr><w:tr>'.$sigCells.'</w:tr></w:tbl>';

        // PAGE BREAK ke Lampiran
        $body .= '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';
        $body .= $p('LAMPIRAN SURAT KEPUTUSAN', true, 'center', 25, 40);
        $body .= $p('Nomor: '.$config['sk_number'], true, 'center', 20, 180);

        foreach ($data['sections'] as $section) {
            $body .= $p($section['number'].'. '.$section['title'], true, 'left', 22, 80);
            foreach ($section['tables'] as $sub) {
                $body .= $p($sub['level'], true, 'left', 20, 60);
                if ($config['show_members']) {
                    $rowsXml = '<w:tr><w:trPr><w:tblHeader/><w:cantSplit/></w:trPr>'
                        .$cell(['No'], 700, true, 'center', true)
                        .$cell(['Peringkat'], 1500, true, 'center', true)
                        .$cell(['Nama Sekolah'], 3400, true, 'left', true)
                        .$cell(['Nama Peserta'], 4000, true, 'left', true)
                        .'</w:tr>';
                } else {
                    $rowsXml = '<w:tr><w:trPr><w:tblHeader/><w:cantSplit/></w:trPr>'
                        .$cell(['No'], 800, true, 'center', true)
                        .$cell(['Peringkat'], 2200, true, 'center', true)
                        .$cell(['Nama Sekolah'], 6600, true, 'left', true)
                        .'</w:tr>';
                }

                foreach ($sub['rows'] as $row) {
                    $schoolLines = [$row['school_name']];
                    if (! empty($row['team_label'])) {
                        $schoolLines[] = $row['team_label'];
                    }

                    if ($config['show_members']) {
                        $memberLines = ! empty($row['members'])
                            ? array_map(fn ($name, $idx) => ($idx + 1).'. '.$name, $row['members'], array_keys($row['members']))
                            : ['-'];

                        $rowsXml .= '<w:tr><w:trPr><w:cantSplit/></w:trPr>'
                            .$cell([$row['no'].'.'], 700, false, 'center', false)
                            .$cell([$row['rank_label']], 1500, true, 'center', false)
                            .$cell($schoolLines, 3400, false, 'left', false)
                            .$cell($memberLines, 4000, false, 'left', false)
                            .'</w:tr>';
                    } else {
                        $rowsXml .= '<w:tr><w:trPr><w:cantSplit/></w:trPr>'
                            .$cell([$row['no'].'.'], 800, false, 'center', false)
                            .$cell([$row['rank_label']], 2200, true, 'center', false)
                            .$cell($schoolLines, 6600, false, 'left', false)
                            .'</w:tr>';
                    }
                }
                $body .= $tableWrap($rowsXml);
                $body .= $p('', false, 'left', 16, 100);
            }
        }

        if ($config['show_pmr_favorite']) {
            $body .= $p('PMR FAVORIT', true, 'left', 22, 80);
            $favRowsXml = '<w:tr><w:trPr><w:tblHeader/><w:cantSplit/></w:trPr>'
                .$cell(['No'], 800, true, 'center', true)
                .$cell(['Tingkatan'], 2400, true, 'center', true)
                .$cell(['Nama Sekolah'], 6400, true, 'left', true)
                .'</w:tr>';
            foreach ($data['pmr_favorite'] as $fav) {
                $favRowsXml .= '<w:tr><w:trPr><w:cantSplit/></w:trPr>'
                    .$cell([$fav['no'].'.'], 800, false, 'center', false)
                    .$cell([$fav['level']], 2400, true, 'center', false)
                    .$cell([$fav['school_name']], 6400, false, 'left', false)
                    .'</w:tr>';
            }
            $body .= $tableWrap($favRowsXml);
            $body .= $p('', false, 'left', 16, 120);
        }

        if ($config['show_juara_umum']) {
            $body .= $p('JUARA UMUM', true, 'left', 22, 80);
            $juRowsXml = '<w:tr><w:trPr><w:tblHeader/><w:cantSplit/></w:trPr>'
                .$cell(['No'], 800, true, 'center', true)
                .$cell(['Tingkatan'], 2400, true, 'center', true)
                .$cell(['Nama Sekolah'], 6400, true, 'left', true)
                .'</w:tr>';
            foreach ($data['juara_umum'] as $ju) {
                $juRowsXml .= '<w:tr><w:trPr><w:cantSplit/></w:trPr>'
                    .$cell([$ju['no'].'.'], 800, false, 'center', false)
                    .$cell([$ju['level']], 2400, true, 'center', false)
                    .$cell([$ju['school_name']], 6400, false, 'left', false)
                    .'</w:tr>';
            }
            $body .= $tableWrap($juRowsXml);
        }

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
