<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompetitionCategory;
use App\Models\CompetitionEvent;
use App\Models\CompetitionRegistration;
use App\Models\CompetitionScore;
use App\Services\CompetitionSpreadsheetService;
use App\Services\CompetitionWinnerDecreeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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

                if ($effectiveRank == 1) {
                    $matrix[$cleanSchool]['gold_count']++;
                } elseif ($effectiveRank == 2) {
                    $matrix[$cleanSchool]['silver_count']++;
                } elseif ($effectiveRank == 3) {
                    $matrix[$cleanSchool]['bronze_count']++;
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

        // Urutkan secara resmi: Poin tertinggi, lalu Emas, lalu Perak, lalu Perunggu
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
        ]);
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

        $headerImagePath = public_path('images/sk_header_pmi_official.png');
        $headerImageBase64 = file_exists($headerImagePath)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($headerImagePath))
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
