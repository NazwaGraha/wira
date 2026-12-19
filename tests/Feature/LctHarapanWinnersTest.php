<?php

namespace Tests\Feature;

use App\Models\CompetitionCategory;
use App\Models\CompetitionEvent;
use App\Models\CompetitionParticipantTeam;
use App\Models\CompetitionRegistration;
use App\Models\CompetitionScore;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LctHarapanWinnersTest extends TestCase
{
    use RefreshDatabase;

    public function test_lct_determines_juara_1_to_3_and_harapan_1_to_2_across_winners_master_sheet_and_live_screen(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = CompetitionEvent::create([
            'title' => 'Sua Bhakti Berkarya IV',
            'slug' => 'sbb-iv-lct-harapan',
            'is_active' => true,
        ]);

        $category = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'name' => 'Lomba Cepat Tepat (LCT)',
            'code' => 'LCT-MADYA',
            'level' => 'Madya',
            'gender_category' => 'Umum',
            'scoring_type' => 'rubric_time',
            'point_tier' => 'tier_1',
            'is_active' => true,
        ]);

        $teams = [];
        for ($i = 1; $i <= 6; $i++) {
            $reg = CompetitionRegistration::create([
                'competition_event_id' => $event->id,
                'registration_code' => 'SBB-LCT-00'.$i,
                'school_name' => "SMPN {$i} BOGOR",
                'level' => 'Madya',
                'advisor_name' => 'Pembina '.$i,
                'advisor_phone' => '08120000000'.$i,
                'status' => 'verified',
            ]);

            $teams[$i] = CompetitionParticipantTeam::create([
                'competition_registration_id' => $reg->id,
                'competition_category_id' => $category->id,
                'team_name' => "SMPN {$i} BOGOR Regu A",
                'team_label' => 'Regu A',
                'order_number' => sprintf('A-%03d', $i),
                'is_active' => true,
            ]);
        }

        // Semi Final: 3 Termin (1, 2, 3), tim 1,2,3 juara termin (finalis); tim 4 (850), tim 5 (700), tim 6 (0) non-finalis
        CompetitionScore::create([
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $teams[1]->id,
            'round_name' => 'Semi Final',
            'final_score' => 1000,
            'rank' => 1,
            'score_details' => ['termin' => 1, 'total' => 1000],
        ]);
        CompetitionScore::create([
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $teams[4]->id,
            'round_name' => 'Semi Final',
            'final_score' => 850,
            'rank' => 2,
            'score_details' => ['termin' => 1, 'total' => 850],
        ]);
        CompetitionScore::create([
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $teams[2]->id,
            'round_name' => 'Semi Final',
            'final_score' => 950,
            'rank' => 1,
            'score_details' => ['termin' => 2, 'total' => 950],
        ]);
        CompetitionScore::create([
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $teams[5]->id,
            'round_name' => 'Semi Final',
            'final_score' => 700,
            'rank' => 2,
            'score_details' => ['termin' => 2, 'total' => 700],
        ]);
        CompetitionScore::create([
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $teams[3]->id,
            'round_name' => 'Semi Final',
            'final_score' => 900,
            'rank' => 1,
            'score_details' => ['termin' => 3, 'total' => 900],
        ]);
        CompetitionScore::create([
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $teams[6]->id,
            'round_name' => 'Semi Final',
            'final_score' => 0,
            'rank' => 2,
            'score_details' => ['termin' => 3, 'total' => 0],
        ]);

        // Grand Final: Tim 2 (Juara 1), Tim 1 (Juara 2), Tim 3 (Juara 3)
        CompetitionScore::create([
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $teams[2]->id,
            'round_name' => 'Final',
            'final_score' => 1500,
            'rank' => 1,
            'score_details' => ['soal_amplop' => 500, 'rebutan_bertingkat' => 500, 'taruh_nilai' => 500, 'total' => 1500],
        ]);
        CompetitionScore::create([
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $teams[1]->id,
            'round_name' => 'Final',
            'final_score' => 1200,
            'rank' => 2,
            'score_details' => ['soal_amplop' => 400, 'rebutan_bertingkat' => 400, 'taruh_nilai' => 400, 'total' => 1200],
        ]);
        CompetitionScore::create([
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $teams[3]->id,
            'round_name' => 'Final',
            'final_score' => 900,
            'rank' => 3,
            'score_details' => ['soal_amplop' => 300, 'rebutan_bertingkat' => 300, 'taruh_nilai' => 300, 'total' => 900],
        ]);

        // 1. Cek getWinners() menghasilkan Juara 1, 2, 3, Harapan 1, Harapan 2
        $winners = $category->getWinners();
        $this->assertSame($teams[2]->id, $winners->firstWhere('official_rank', 1)?->competition_participant_team_id);
        $this->assertSame($teams[1]->id, $winners->firstWhere('official_rank', 2)?->competition_participant_team_id);
        $this->assertSame($teams[3]->id, $winners->firstWhere('official_rank', 3)?->competition_participant_team_id);
        $this->assertSame($teams[4]->id, $winners->firstWhere('official_rank', 4)?->competition_participant_team_id);
        $this->assertSame('Juara Harapan 1', $winners->firstWhere('official_rank', 4)?->award_title);
        $this->assertSame($teams[5]->id, $winners->firstWhere('official_rank', 5)?->competition_participant_team_id);
        $this->assertSame('Juara Harapan 2', $winners->firstWhere('official_rank', 5)?->award_title);

        // 2. Cek Master Sheet menampilkan TEPAT 1 badge untuk masing-masing Juara 1, 2, 3, Harapan 1, dan Harapan 2 (tidak boleh dobel!)
        // Tambahkan skor Penyisihan dengan rank=4 untuk Tim 6 (non-juara) agar dipastikan tidak memunculkan Harapan 1 kedua!
        CompetitionScore::create([
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $teams[6]->id,
            'round_name' => 'Penyisihan',
            'final_score' => 80,
            'rank' => 4,
            'score_details' => ['score' => 80],
        ]);

        $masterHtml = $this->actingAs($admin)
            ->get(route('admin.competition-scores.master-sheet', ['category_id' => $category->id]))
            ->assertOk()
            ->getContent();

        $this->assertSame(1, substr_count($masterHtml, 'title="Juara 1"'));
        $this->assertSame(1, substr_count($masterHtml, 'title="Juara 2"'));
        $this->assertSame(1, substr_count($masterHtml, 'title="Juara 3"'));
        $this->assertSame(1, substr_count($masterHtml, 'title="Juara Harapan 1"'));
        $this->assertSame(1, substr_count($masterHtml, 'title="Juara Harapan 2"'));

        // 3. Cek Layar Live Final LCT menampilkan Juara Harapan 1 & Juara Harapan 2
        $this->actingAs($admin)
            ->get(route('admin.competition-scores.lct-live', ['category' => $category->id, 'stage' => 3]))
            ->assertOk()
            ->assertSee('JUARA HARAPAN 1')
            ->assertSee('JUARA HARAPAN 2')
            ->assertSee('SMPN 4 BOGOR')
            ->assertSee('SMPN 5 BOGOR');

        // 4. Cek halaman Grid LCT (stage 1, 2, dan 3) langsung menampilkan Harapan 1 & Harapan 2
        foreach ([1, 2, 3] as $st) {
            $this->actingAs($admin)
                ->get(route('admin.competition-scores.lct', ['category' => $category->id, 'stage' => $st]))
                ->assertOk()
                ->assertSee('SMPN 4 BOGOR')
                ->assertSee('SMPN 5 BOGOR');
        }

        // 5. Cek halaman Mobile Portal Juri LCT (stage 1, 2, dan 3) juga menampilkan Harapan 1 & Harapan 2
        foreach ([1, 2, 3] as $st) {
            $this->actingAs($admin)
                ->get(route('jury.scoring', ['category' => $category->id, 'stage' => $st]))
                ->assertOk()
                ->assertSee('SMPN 4 BOGOR')
                ->assertSee('SMPN 5 BOGOR');
        }
    }

    public function test_lct_falls_back_to_penyisihan_for_harapan_1_and_2_when_semifinal_non_finalists_missing(): void
    {
        $event = CompetitionEvent::create([
            'title' => 'Sua Bhakti Berkarya IV',
            'slug' => 'sbb-iv-lct-fallback',
            'is_active' => true,
        ]);

        $category = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'name' => 'Lomba Cepat Tepat (LCT)',
            'code' => 'LCT-WIRA',
            'level' => 'Wira',
            'gender_category' => 'Umum',
            'scoring_type' => 'rubric_time',
            'point_tier' => 'tier_1',
            'is_active' => true,
        ]);

        $teams = [];
        for ($i = 1; $i <= 5; $i++) {
            $reg = CompetitionRegistration::create([
                'competition_event_id' => $event->id,
                'registration_code' => 'SBB-LCTW-00'.$i,
                'school_name' => "SMAN {$i} BOGOR",
                'level' => 'Wira',
                'advisor_name' => 'Pembina '.$i,
                'advisor_phone' => '08121111000'.$i,
                'status' => 'verified',
            ]);
            $teams[$i] = CompetitionParticipantTeam::create([
                'competition_registration_id' => $reg->id,
                'competition_category_id' => $category->id,
                'team_name' => "SMAN {$i} BOGOR Regu A",
                'team_label' => 'Regu A',
                'order_number' => sprintf('A-%03d', $i),
                'is_active' => true,
            ]);

            CompetitionScore::create([
                'competition_category_id' => $category->id,
                'competition_participant_team_id' => $teams[$i]->id,
                'round_name' => 'Penyisihan',
                'final_score' => 100 - ($i * 5),
                'rank' => $i,
                'score_details' => ['score' => 100 - ($i * 5)],
            ]);
        }

        // Hanya Final yang diisi untuk 3 tim teratas
        foreach ([1 => 1400, 2 => 1100, 3 => 800] as $idx => $pts) {
            CompetitionScore::create([
                'competition_category_id' => $category->id,
                'competition_participant_team_id' => $teams[$idx]->id,
                'round_name' => 'Final',
                'final_score' => $pts,
                'rank' => $idx,
                'score_details' => ['total' => $pts],
            ]);
        }

        $winners = $category->getWinners();
        $this->assertSame($teams[4]->id, $winners->firstWhere('official_rank', 4)?->competition_participant_team_id);
        $this->assertSame($teams[5]->id, $winners->firstWhere('official_rank', 5)?->competition_participant_team_id);
    }

    public function test_lct_end_to_end_scoring_tie_breakers_and_juara_umum_points_from_juara_1_to_harapan_2(): void
    {
        $event = CompetitionEvent::create([
            'title' => 'Sua Bhakti Berkarya IV',
            'slug' => 'sbb-iv-lct-e2e',
            'is_active' => true,
        ]);

        $category = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'name' => 'Lomba Cepat Tepat (LCT)',
            'code' => 'LCT-E2E',
            'level' => 'Madya',
            'gender_category' => 'Umum',
            'scoring_type' => 'rubric_time',
            'point_tier' => 'tier_1',
            'is_active' => true,
        ]);

        $teams = [];
        for ($i = 1; $i <= 6; $i++) {
            $reg = CompetitionRegistration::create([
                'competition_event_id' => $event->id,
                'registration_code' => 'SBB-E2E-00'.$i,
                'school_name' => "SMPN {$i} E2E",
                'level' => 'Madya',
                'advisor_name' => 'Pembina '.$i,
                'advisor_phone' => '08129999000'.$i,
                'status' => 'verified',
            ]);
            $teams[$i] = CompetitionParticipantTeam::create([
                'competition_registration_id' => $reg->id,
                'competition_category_id' => $category->id,
                'team_name' => "SMPN {$i} E2E Regu A",
                'team_label' => 'Regu A',
                'order_number' => sprintf('A-%03d', $i),
                'is_active' => true,
            ]);

            // Penyisihan: Tim 4 & Tim 5 sama-sama skor 80, tapi Tim 5 lebih cepat (08:00 vs 09:30)
            CompetitionScore::create([
                'competition_category_id' => $category->id,
                'competition_participant_team_id' => $teams[$i]->id,
                'round_name' => 'Penyisihan',
                'final_score' => $i <= 3 ? 90 : 80,
                'time_recorded' => $i === 5 ? '08:00' : '09:30',
                'score_details' => ['score' => $i <= 3 ? 90 : 80, 'time_seconds' => $i === 5 ? 480 : 570],
            ]);
        }

        // Semi-Final: Tim 1 (950), Tim 2 (1000), Tim 3 (850) juara termin;
        // Non-finalis: Tim 4 (700) & Tim 5 (700) seri -> Tim 5 menang tie-breaker waktu Penyisihan (Harapan 1), Tim 4 (Harapan 2)
        CompetitionScore::create(['competition_category_id' => $category->id, 'competition_participant_team_id' => $teams[1]->id, 'round_name' => 'Semi Final', 'final_score' => 950, 'rank' => 1, 'score_details' => ['termin' => 1, 'total' => 950]]);
        CompetitionScore::create(['competition_category_id' => $category->id, 'competition_participant_team_id' => $teams[4]->id, 'round_name' => 'Semi Final', 'final_score' => 700, 'rank' => 2, 'score_details' => ['termin' => 1, 'total' => 700]]);
        CompetitionScore::create(['competition_category_id' => $category->id, 'competition_participant_team_id' => $teams[2]->id, 'round_name' => 'Semi Final', 'final_score' => 1000, 'rank' => 1, 'score_details' => ['termin' => 2, 'total' => 1000]]);
        CompetitionScore::create(['competition_category_id' => $category->id, 'competition_participant_team_id' => $teams[5]->id, 'round_name' => 'Semi Final', 'final_score' => 700, 'rank' => 2, 'score_details' => ['termin' => 2, 'total' => 700]]);
        CompetitionScore::create(['competition_category_id' => $category->id, 'competition_participant_team_id' => $teams[3]->id, 'round_name' => 'Semi Final', 'final_score' => 850, 'rank' => 1, 'score_details' => ['termin' => 3, 'total' => 850]]);
        CompetitionScore::create(['competition_category_id' => $category->id, 'competition_participant_team_id' => $teams[6]->id, 'round_name' => 'Semi Final', 'final_score' => 500, 'rank' => 2, 'score_details' => ['termin' => 3, 'total' => 500]]);

        // Placeholder Final (belum dinilai: final_score = 0, rank = null) -> Juara 1-3 belum boleh disahkan!
        foreach ([1, 2, 3] as $fIdx) {
            CompetitionScore::create(['competition_category_id' => $category->id, 'competition_participant_team_id' => $teams[$fIdx]->id, 'round_name' => 'Final', 'final_score' => 0, 'score_details' => ['soal_amplop' => 0]]);
        }

        $beforeFinal = $category->getWinners();
        $this->assertNull($beforeFinal->firstWhere('official_rank', 1));
        $this->assertSame($teams[5]->id, $beforeFinal->firstWhere('official_rank', 4)?->competition_participant_team_id);
        $this->assertSame($teams[4]->id, $beforeFinal->firstWhere('official_rank', 5)?->competition_participant_team_id);

        // Grand Final: Tim 1 (1200) & Tim 2 (1200) seri -> Tim 2 menang tie-breaker skor Semi-Final (1000 vs 950), Tim 3 (900) Juara 3
        CompetitionScore::where('competition_participant_team_id', $teams[1]->id)->where('round_name', 'Final')->update(['final_score' => 1200, 'rank' => 2, 'score_details' => ['total' => 1200]]);
        CompetitionScore::where('competition_participant_team_id', $teams[2]->id)->where('round_name', 'Final')->update(['final_score' => 1200, 'rank' => 1, 'score_details' => ['total' => 1200]]);
        CompetitionScore::where('competition_participant_team_id', $teams[3]->id)->where('round_name', 'Final')->update(['final_score' => 900, 'rank' => 3, 'score_details' => ['total' => 900]]);

        $finalWinners = $category->getWinners();
        $this->assertCount(5, $finalWinners);
        $this->assertSame($teams[2]->id, $finalWinners->firstWhere('official_rank', 1)?->competition_participant_team_id);
        $this->assertSame($teams[1]->id, $finalWinners->firstWhere('official_rank', 2)?->competition_participant_team_id);
        $this->assertSame($teams[3]->id, $finalWinners->firstWhere('official_rank', 3)?->competition_participant_team_id);
        $this->assertSame($teams[5]->id, $finalWinners->firstWhere('official_rank', 4)?->competition_participant_team_id);
        $this->assertSame($teams[4]->id, $finalWinners->firstWhere('official_rank', 5)?->competition_participant_team_id);

        // Poin Juara Umum (Tier 1: 12, 10, 8, 6, 4)
        $this->assertSame(12, $category->getPointsForRank(1));
        $this->assertSame(10, $category->getPointsForRank(2));
        $this->assertSame(8, $category->getPointsForRank(3));
        $this->assertSame(6, $category->getPointsForRank(4));
        $this->assertSame(4, $category->getPointsForRank(5));

        // Simulasikan duplikat nama babak lama ('Babak 3 - Final' & 'Babak 2 - Semi Final') -> tidak boleh dobel regu!
        CompetitionScore::create(['competition_category_id' => $category->id, 'competition_participant_team_id' => $teams[2]->id, 'round_name' => 'Babak 3 - Final', 'final_score' => 1150, 'rank' => 1, 'score_details' => ['total' => 1150]]);
        CompetitionScore::create(['competition_category_id' => $category->id, 'competition_participant_team_id' => $teams[5]->id, 'round_name' => 'Babak 2 - Semi Final', 'final_score' => 680, 'rank' => 2, 'score_details' => ['termin' => 2, 'total' => 680]]);

        $dedupWinners = $category->getWinners();
        $this->assertCount(5, $dedupWinners);
        $this->assertCount(5, $dedupWinners->pluck('competition_participant_team_id')->unique());
    }
}
