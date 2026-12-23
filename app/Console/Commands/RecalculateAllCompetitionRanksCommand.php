<?php

namespace App\Console\Commands;

use App\Http\Controllers\Admin\CompetitionScoreController;
use App\Models\CompetitionCategory;
use App\Models\CompetitionScore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RecalculateAllCompetitionRanksCommand extends Command
{
    protected $signature = 'competition:recalculate-all-ranks';

    protected $description = 'Hitung ulang & sinkronkan seluruh peringkat (rank 1..N) pada semua cabang lomba aktif secara seragam (tie-breaker waktu valid & filter regu aktif)';

    public function handle(): int
    {
        $categories = CompetitionCategory::where('is_active', true)->get();
        $updatedCategories = 0;

        foreach ($categories as $category) {
            if ($category->isMultiStageLct()) {
                continue;
            }

            DB::transaction(function () use ($category, &$updatedCategories): void {
                // Kosongkan rank untuk regu nonaktif atau diskualifikasi
                CompetitionScore::where('competition_category_id', $category->id)
                    ->where(function ($q): void {
                        $q->where('is_disqualified', true)
                            ->orWhereHas('team', fn ($tq) => $tq->where('is_active', false));
                    })
                    ->update(['rank' => null]);

                $scores = CompetitionScore::where('competition_category_id', $category->id)
                    ->where('is_disqualified', false)
                    ->whereHas('team', fn ($q) => $q->where('is_active', true))
                    ->orderByRaw("CASE WHEN round_name = 'Utama' THEN 0 ELSE 1 END ASC")
                    ->orderByDesc('updated_at')
                    ->get()
                    ->unique('competition_participant_team_id')
                    ->sort(function (CompetitionScore $a, CompetitionScore $b): int {
                        if ((float) $a->final_score !== (float) $b->final_score) {
                            return (float) $b->final_score <=> (float) $a->final_score;
                        }

                        $secA = CompetitionScoreController::parseTieBreakerSeconds($a->time_recorded, $a->score_details['time_seconds'] ?? null);
                        $secB = CompetitionScoreController::parseTieBreakerSeconds($b->time_recorded, $b->score_details['time_seconds'] ?? null);

                        return $secA <=> $secB;
                    })
                    ->values();

                foreach ($scores as $idx => $score) {
                    $score->rank = $idx + 1;
                    $score->save();
                }

                if ($scores->isNotEmpty()) {
                    $updatedCategories++;
                }
            });
        }

        $this->info("✅ Sinkronisasi peringkat selesai untuk {$updatedCategories} cabang lomba aktif.");

        return Command::SUCCESS;
    }
}
