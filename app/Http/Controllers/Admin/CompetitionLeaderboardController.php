<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompetitionCategory;
use App\Models\CompetitionEvent;
use App\Models\CompetitionRegistration;
use App\Models\CompetitionScore;
use App\Services\CompetitionSpreadsheetService;
use App\Services\CompetitionWinnerDecreeService;
use App\Support\PublicStorageMirror;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CompetitionLeaderboardController extends Controller
{
    public function index(Request $request)
    {
        $allEvents = CompetitionEvent::orderByDesc('id')->get();
        $event = $this->resolveEvent($request, $allEvents);
        $level = $request->query('level', 'Madya');

        [$categories, $standings, $pendingJuryScores] = $this->calculateStandings($event, $level);
        $levelStats = $this->calculateLevelStats($event);

        return view('admin.competition.leaderboard.index', compact(
            'event',
            'allEvents',
            'level',
            'categories',
            'standings',
            'pendingJuryScores',
            'levelStats'
        ));
    }

    public function exportExcel(Request $request, CompetitionSpreadsheetService $spreadsheetService)
    {
        $allEvents = CompetitionEvent::orderByDesc('id')->get();
        $event = $this->resolveEvent($request, $allEvents);
        $level = $request->query('level', 'Madya');

        [$categories, $standings] = $this->calculateStandings($event, $level);

        $tempFilePath = $spreadsheetService->exportLeaderboardStandingsXlsx($event, $level, $categories, $standings);

        $safeLevel = strtolower(preg_replace('/[^A-Za-z0-9]/', '_', $level));
        $filename = 'Rekapitulasi_Klasemen_Juara_Umum_'.$safeLevel.'_'.date('Ymd_His').'.xlsx';

        return response()->download($tempFilePath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    protected function resolveEvent(Request $request, $allEvents): ?CompetitionEvent
    {
        $selectedEventId = $request->query('event_id');
        if ($selectedEventId) {
            return CompetitionEvent::find($selectedEventId) ?: (CompetitionEvent::where('is_active', true)->first() ?: $allEvents->first());
        }

        return CompetitionEvent::where('is_active', true)->first() ?: $allEvents->first();
    }

    protected function calculateStandings(?CompetitionEvent $event, string $level): array
    {
        $categories = CompetitionCategory::where('competition_event_id', $event?->id)
            ->where('level', $level)
            ->where('is_active', true)
            ->orderBy('order_position')
            ->get();

        $pendingJuryScores = CompetitionScore::whereIn('competition_category_id', $categories->modelKeys())
            ->where('round_name', 'Utama')
            ->get(['score_details'])
            ->filter(function (CompetitionScore $score): bool {
                $details = $score->score_details ?? [];

                return (int) ($details['jury_assigned_count'] ?? 0)
                    > (int) ($details['jury_submission_count'] ?? 0);
            })
            ->count();

        $matrix = [];

        $categoryScores = CompetitionScore::whereIn('competition_category_id', $categories->modelKeys())
            ->with('team.registration')
            ->orderBy('competition_category_id')
            ->orderBy('round_name')
            ->orderByDesc('final_score')
            ->get();

        foreach ($categoryScores as $score) {
            $team = $score->team;
            if (! $team) {
                continue;
            }

            $schoolName = $team->registration?->school_name ?? $team->team_name;
            $cleanSchool = preg_replace('/\s*\([A-Za-z0-9\s]+\)$/', '', $schoolName);
            $matrix[$cleanSchool] ??= $this->emptyStanding($cleanSchool);

            $details = $score->score_details ?? [];
            $shortRegu = $team->team_label
                ? 'Regu '.trim((string) $team->team_label)
                : (preg_match('/(Regu\s+[A-Za-z0-9]+)/i', (string) $team->team_name, $m) ? $m[1] : ($team->order_number ?: 'Regu'));

            $matrix[$cleanSchool]['category_scores'][$score->competition_category_id][] = [
                'team_name' => $team->team_name ?: 'Regu '.$team->team_label,
                'short_regu' => $shortRegu,
                'round_name' => $score->round_name,
                'final_score' => $score->final_score,
                'rank' => $score->rank,
                'jury_submission_count' => (int) ($details['jury_submission_count'] ?? 0),
                'jury_assigned_count' => (int) ($details['jury_assigned_count'] ?? 0),
                'jury_pending' => ! $score->isJuryAggregateComplete(),
            ];
        }

        foreach ($categories as $cat) {
            $topScores = $cat->getWinners();

            foreach ($topScores as $score) {
                $schoolName = $score->team?->registration?->school_name ?? $score->team?->team_name;
                $cleanSchool = preg_replace('/\s*\([A-Za-z0-9\s]+\)$/', '', $schoolName);

                $effectiveRank = $score->official_rank ?? $score->rank;
                $points = $cat->getPointsForRank($effectiveRank);

                $matrix[$cleanSchool] ??= $this->emptyStanding($cleanSchool);

                if ($points > 0) {
                    $matrix[$cleanSchool]['trophy_count']++;
                    if ($effectiveRank == 1) {
                        $matrix[$cleanSchool]['gold_count']++;
                    } elseif ($effectiveRank == 2) {
                        $matrix[$cleanSchool]['silver_count']++;
                    } elseif ($effectiveRank == 3) {
                        $matrix[$cleanSchool]['bronze_count']++;
                    }
                }

                $matrix[$cleanSchool]['categories'][$cat->id] = ($matrix[$cleanSchool]['categories'][$cat->id] ?? 0) + $points;
                $matrix[$cleanSchool]['total_points'] += $points;
            }
        }

        // Ambil sekolah yang terdaftar pada tingkatan ini
        $registeredSchools = CompetitionRegistration::where('competition_event_id', $event?->id)
            ->where('level', $level)
            ->pluck('school_name')
            ->unique();

        foreach ($registeredSchools as $rSchool) {
            $cleanSchool = preg_replace('/\s*\([A-Za-z0-9\s]+\)$/', '', $rSchool);
            $matrix[$cleanSchool] ??= $this->emptyStanding($cleanSchool);
        }

        // Urutkan sesuai Juknis hlm. 3: Poin tertinggi → Juara 1 terbanyak → Juara 2 terbanyak → Total perolehan juara terbanyak → Juara 3 terbanyak
        $standings = collect($matrix)->sort(function ($a, $b) {
            if ($b['total_points'] !== $a['total_points']) {
                return $b['total_points'] <=> $a['total_points'];
            }
            if ($b['gold_count'] !== $a['gold_count']) {
                return $b['gold_count'] <=> $a['gold_count'];
            }
            if ($b['silver_count'] !== $a['silver_count']) {
                return $b['silver_count'] <=> $a['silver_count'];
            }
            if ($b['trophy_count'] !== $a['trophy_count']) {
                return $b['trophy_count'] <=> $a['trophy_count'];
            }

            return $b['bronze_count'] <=> $a['bronze_count'];
        })->values()->map(function ($item, $index) {
            $item['rank'] = $index + 1;
            $item['participated_count'] = count($item['category_scores']);

            return $item;
        });

        return [$categories, $standings, $pendingJuryScores];
    }

    /**
     * Ringkasan jumlah cabang aktif dan sekolah terdaftar untuk setiap tab tingkatan.
     *
     * @return array<string, array{categories: int, schools: int}>
     */
    protected function calculateLevelStats(?CompetitionEvent $event): array
    {
        $levels = ['Mula', 'Madya', 'Wira'];
        $stats = [];

        foreach ($levels as $lvl) {
            $stats[$lvl] = [
                'categories' => CompetitionCategory::where('competition_event_id', $event?->id)
                    ->where('level', $lvl)
                    ->where('is_active', true)
                    ->count(),
                'schools' => CompetitionRegistration::where('competition_event_id', $event?->id)
                    ->where('level', $lvl)
                    ->pluck('school_name')
                    ->map(fn ($name) => preg_replace('/\s*\([A-Za-z0-9\s]+\)$/', '', (string) $name))
                    ->unique()
                    ->count(),
            ];
        }

        return $stats;
    }

    /**
     * @return array{
     *     school_name: string,
     *     categories: array<int, int>,
     *     category_scores: array<int, array<int, array<string, mixed>>>,
     *     gold_count: int,
     *     silver_count: int,
     *     bronze_count: int,
     *     trophy_count: int,
     *     total_points: int
     * }
     */
    private function emptyStanding(string $schoolName): array
    {
        return [
            'school_name' => $schoolName,
            'categories' => [],
            'category_scores' => [],
            'gold_count' => 0,
            'silver_count' => 0,
            'bronze_count' => 0,
            'trophy_count' => 0,
            'total_points' => 0,
        ];
    }

    /**
     * Halaman Preview & Pengaturan SK Pengesahan Pemenang Lomba (+ Lampiran).
     */
    public function winnerDecreePreview(Request $request, CompetitionWinnerDecreeService $decreeService): View
    {
        $allEvents = CompetitionEvent::orderByDesc('id')->get();
        $event = $this->resolveEvent($request, $allEvents);
        abort_unless($event !== null, 404, 'Event lomba tidak ditemukan.');

        $decree = $decreeService->buildDecreeData($event, $request->only([
            'sk_number', 'city', 'decree_date', 'advisor_name', 'advisor_nip', 'chair_name', 'chair_nis',
        ]));

        return view('admin.competition.leaderboard.winner-decree', [
            'decree' => $decree,
            'event' => $event,
            'allEvents' => $allEvents,
        ]);
    }

    /**
     * Simpan Template SK Pemenang permanen per edisi lomba (Multi-Tahun).
     */
    public function saveWinnerDecreeTemplate(Request $request, CompetitionWinnerDecreeService $decreeService): RedirectResponse
    {
        $allEvents = CompetitionEvent::orderByDesc('id')->get();
        $event = $this->resolveEvent($request, $allEvents);
        abort_unless($event !== null, 404, 'Event lomba tidak ditemukan.');

        $validated = $request->validate([
            'sk_number' => 'required|string|max:160',
            'title_lines' => 'required|string|max:1000',
            'city' => 'required|string|max:100',
            'decree_date' => 'required|string|max:100',
            'menimbang' => 'required|string|max:5000',
            'mengingat' => 'required|string|max:5000',
            'memperhatikan' => 'required|string|max:5000',
            'menetapkan' => 'required|string|max:5000',
            'signer_roles' => 'required|array|min:1|max:3',
            'signer_roles.*' => 'nullable|string|max:120',
            'signer_names' => 'required|array|min:1|max:3',
            'signer_names.*' => 'nullable|string|max:160',
            'signer_ids' => 'nullable|array|max:3',
            'signer_ids.*' => 'nullable|string|max:120',
            'max_rank' => 'required|in:3,5',
            'header_image' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:4096',
            'reset_header_image' => 'nullable|boolean',
        ]);

        $splitLines = static function (string $raw): array {
            $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
            $clean = [];
            foreach ($lines as $line) {
                $t = trim($line);
                if ($t !== '') {
                    $clean[] = $t;
                }
            }

            return $clean;
        };

        $menetapkanItems = [];
        foreach ($splitLines($validated['menetapkan']) as $line) {
            if (str_contains($line, ':')) {
                [$lbl, $txt] = explode(':', $line, 2);
                $menetapkanItems[] = [
                    'label' => trim($lbl),
                    'text' => trim($txt),
                ];
            } else {
                $menetapkanItems[] = [
                    'label' => '',
                    'text' => $line,
                ];
            }
        }

        $signers = [];
        foreach ($validated['signer_roles'] as $idx => $role) {
            $name = trim((string) ($validated['signer_names'][$idx] ?? ''));
            $roleClean = trim((string) $role);
            $idNumber = trim((string) ($validated['signer_ids'][$idx] ?? ''));
            if ($roleClean !== '' || $name !== '') {
                $signers[] = [
                    'role' => $roleClean,
                    'name' => $name,
                    'id_number' => $idNumber,
                ];
            }
        }

        $existingConfig = $decreeService->resolveConfig($event);
        $headerImagePath = $existingConfig['header_image_path'] ?? null;

        if ($request->boolean('reset_header_image')) {
            if ($headerImagePath && Storage::disk('public')->exists($headerImagePath)) {
                Storage::disk('public')->delete($headerImagePath);
            }
            $headerImagePath = null;
        }

        if ($request->hasFile('header_image')) {
            if ($headerImagePath && Storage::disk('public')->exists($headerImagePath)) {
                Storage::disk('public')->delete($headerImagePath);
            }
            $storedPath = $request->file('header_image')->store('competition/sk-headers', 'public');
            PublicStorageMirror::syncFromPublicDisk($storedPath);
            $headerImagePath = $storedPath;
        }

        $newConfig = [
            'header_image_path' => $headerImagePath,
            'sk_number' => trim($validated['sk_number']),
            'title_lines' => $splitLines($validated['title_lines']),
            'menimbang' => $splitLines($validated['menimbang']),
            'mengingat' => $splitLines($validated['mengingat']),
            'memperhatikan' => $splitLines($validated['memperhatikan']),
            'menetapkan' => $menetapkanItems,
            'city' => trim($validated['city']),
            'decree_date' => trim($validated['decree_date']),
            'signers' => $signers,
            'max_rank' => (int) $validated['max_rank'],
            'show_members' => $request->boolean('show_members'),
            'show_pmr_favorite' => $request->boolean('show_pmr_favorite'),
            'show_juara_umum' => $request->boolean('show_juara_umum'),
        ];

        $event->update(['winner_decree_config' => $newConfig]);

        return redirect()
            ->route('admin.competition-leaderboard.winner-decree', ['event_id' => $event->id])
            ->with('success', "Template SK Pemenang untuk edisi '{$event->title}' berhasil disimpan permanen!");
    }

    /**
     * Salin Template SK Pemenang dari edisi lomba lain (mis. dari 2026 ke 2027).
     */
    public function copyWinnerDecreeTemplate(Request $request, CompetitionWinnerDecreeService $decreeService): RedirectResponse
    {
        $validated = $request->validate([
            'event_id' => 'required|exists:competition_events,id',
            'source_event_id' => 'required|exists:competition_events,id',
        ]);

        $targetEvent = CompetitionEvent::findOrFail($validated['event_id']);
        $sourceEvent = CompetitionEvent::findOrFail($validated['source_event_id']);

        $sourceConfig = $decreeService->resolveConfig($sourceEvent);
        $targetEvent->update(['winner_decree_config' => $sourceConfig]);

        return redirect()
            ->route('admin.competition-leaderboard.winner-decree', ['event_id' => $targetEvent->id])
            ->with('success', "Template SK berhasil disalin dari '{$sourceEvent->title}' ke '{$targetEvent->title}'. Silakan sesuaikan Nomor SK, Tanggal, atau Penandatangan lalu klik Simpan.");
    }

    /**
     * Halaman Cetak A4 Mandiri (tanpa layout sidebar admin agar multi-halaman tercetak sempurna di browser).
     */
    public function winnerDecreePrint(Request $request, CompetitionWinnerDecreeService $decreeService): View
    {
        $allEvents = CompetitionEvent::orderByDesc('id')->get();
        $event = $this->resolveEvent($request, $allEvents);
        abort_unless($event !== null, 404, 'Event lomba tidak ditemukan.');

        $decree = $decreeService->buildDecreeData($event, $request->only([
            'sk_number', 'city', 'decree_date', 'advisor_name', 'advisor_nip', 'chair_name', 'chair_nis',
        ]));

        return view('admin.competition.leaderboard.winner-decree-print', [
            'decree' => $decree,
            'event' => $event,
        ]);
    }

    /**
     * Download PDF Resmi SK Pengesahan Pemenang Lomba (Header PMI Identik).
     */
    public function winnerDecreePdf(Request $request, CompetitionWinnerDecreeService $decreeService): Response
    {
        $allEvents = CompetitionEvent::orderByDesc('id')->get();
        $event = $this->resolveEvent($request, $allEvents);
        abort_unless($event !== null, 404, 'Event lomba tidak ditemukan.');

        $decree = $decreeService->buildDecreeData($event, $request->only([
            'sk_number', 'city', 'decree_date', 'advisor_name', 'advisor_nip', 'chair_name', 'chair_nis',
        ]));

        $headerImagePath = $decree['header']['path'] ?? public_path('images/sk_header_pmi_official.png');
        $headerMime = str_ends_with(strtolower($headerImagePath), '.jpg') || str_ends_with(strtolower($headerImagePath), '.jpeg')
            ? 'image/jpeg'
            : (str_ends_with(strtolower($headerImagePath), '.webp') ? 'image/webp' : 'image/png');
        $headerImageBase64 = file_exists($headerImagePath)
            ? 'data:'.$headerMime.';base64,'.base64_encode((string) file_get_contents($headerImagePath))
            : null;

        $pdf = Pdf::loadView('admin.competition.leaderboard.winner-decree-pdf', [
            'decree' => $decree,
            'headerImageBase64' => $headerImageBase64,
        ])->setPaper('a4', 'portrait');

        $filename = 'SK_PEMENANG_LOMBA_SBB_IV_'.date('Ymd_His').'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Download Word (.docx) Resmi SK Pengesahan Pemenang Lomba (Kloning Header DOCX Asli).
     */
    public function winnerDecreeDocx(Request $request, CompetitionWinnerDecreeService $decreeService): BinaryFileResponse
    {
        $allEvents = CompetitionEvent::orderByDesc('id')->get();
        $event = $this->resolveEvent($request, $allEvents);
        abort_unless($event !== null, 404, 'Event lomba tidak ditemukan.');

        $decree = $decreeService->buildDecreeData($event, $request->only([
            'sk_number', 'city', 'decree_date', 'advisor_name', 'advisor_nip', 'chair_name', 'chair_nis',
        ]));

        $filePath = $decreeService->generateDocx($decree);
        $filename = 'SK_PEMENANG_LOMBA_SBB_IV_'.date('Ymd_His').'.docx';

        return response()->download($filePath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }
}
