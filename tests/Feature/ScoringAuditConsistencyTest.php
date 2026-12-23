<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\CompetitionScoreController;
use App\Models\CompetitionCategory;
use App\Models\CompetitionEvent;
use App\Models\CompetitionParticipantTeam;
use App\Models\CompetitionRegistration;
use App\Models\CompetitionScore;
use App\Models\User;
use App\Services\CompetitionWinnerDecreeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScoringAuditConsistencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_olimpiade_desktop_and_mobile_use_same_official_juknis_rule_benar_minus_salah(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = CompetitionEvent::create(['title' => 'SBB IV', 'slug' => 'sbb-audit-olim', 'is_active' => true]);
        $cat = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'name' => 'Olimpiade Kepalangmerahan',
            'code' => 'OLIM-WIRA',
            'level' => 'Wira',
            'gender_category' => 'Umum',
            'scoring_type' => 'written_time',
            'point_tier' => 'tier_1',
            'is_active' => true,
        ]);

        $reg = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'SBB-AUD-1',
            'school_name' => 'SMAN 1 AUDIT',
            'level' => 'Wira',
            'advisor_name' => 'Pembina',
            'advisor_phone' => '081200001111',
            'status' => 'verified',
        ]);
        $teamDesktop = CompetitionParticipantTeam::create([
            'competition_registration_id' => $reg->id,
            'competition_category_id' => $cat->id,
            'team_name' => 'SMAN 1 AUDIT A',
            'order_number' => 'A-001',
            'is_active' => true,
        ]);
        $teamMobile = CompetitionParticipantTeam::create([
            'competition_registration_id' => $reg->id,
            'competition_category_id' => $cat->id,
            'team_name' => 'SMAN 1 AUDIT B',
            'order_number' => 'A-002',
            'is_active' => true,
        ]);

        // Desktop default (juknis): Benar 8, Salah 42 -> 8 - 42 = -34
        $this->actingAs($admin)->post(route('admin.competition-scores.olimpiade-save', $cat->id), [
            'benar' => [$teamDesktop->id => 8],
            'salah' => [$teamDesktop->id => 42],
            'waktu' => [$teamDesktop->id => '12:00'],
        ])->assertRedirect();

        // Mobile (juknis): Benar 8, Salah 42 -> 8 - 42 = -34
        $this->actingAs($admin)->post(route('jury.save-score', ['category' => $cat->id, 'team' => $teamMobile->id]), [
            'final_score' => -34,
            'minutes' => 12,
            'seconds' => 0,
            'rubric' => ['benar' => 8, 'salah' => 42, 'kosong' => 0],
        ])->assertRedirect();

        $sDesktop = CompetitionScore::where('competition_participant_team_id', $teamDesktop->id)->firstOrFail();
        $sMobile = CompetitionScore::where('competition_participant_team_id', $teamMobile->id)->firstOrFail();

        $this->assertSame(-34.0, (float) $sDesktop->final_score);
        $this->assertSame(-34.0, (float) $sMobile->final_score);
    }

    public function test_zero_time_00_00_never_beats_recorded_time_and_inactive_teams_are_excluded(): void
    {
        $event = CompetitionEvent::create(['title' => 'SBB IV', 'slug' => 'sbb-audit-time', 'is_active' => true]);
        $cat = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'name' => 'Pertolongan Pertama',
            'code' => 'LPP-MADYA-PA',
            'level' => 'Madya',
            'gender_category' => 'Putra',
            'scoring_type' => 'rubric_time',
            'point_tier' => 'tier_1',
            'is_active' => true,
        ]);

        $teams = [];
        foreach ([1 => 'SMPN TERCATAT', 2 => 'SMPN NOL WAKTU', 3 => 'SMPN MUNDUR'] as $idx => $school) {
            $reg = CompetitionRegistration::create([
                'competition_event_id' => $event->id,
                'registration_code' => 'SBB-T-00'.$idx,
                'school_name' => $school,
                'level' => 'Madya',
                'advisor_name' => 'Pembina',
                'advisor_phone' => '08120000222'.$idx,
                'status' => 'verified',
            ]);
            $teams[$idx] = CompetitionParticipantTeam::create([
                'competition_registration_id' => $reg->id,
                'competition_category_id' => $cat->id,
                'team_name' => $school.' A',
                'order_number' => 'A-00'.$idx,
                'is_active' => $idx !== 3,
            ]);
        }

        // Skor sama-sama 500: Tim 1 waktu 04:15 (valid), Tim 2 waktu 00:00 (lupa timer), Tim 3 skor 900 tapi nonaktif (mundur)
        CompetitionScore::create(['competition_category_id' => $cat->id, 'competition_participant_team_id' => $teams[1]->id, 'round_name' => 'Utama', 'final_score' => 500, 'time_recorded' => '04:15']);
        CompetitionScore::create(['competition_category_id' => $cat->id, 'competition_participant_team_id' => $teams[2]->id, 'round_name' => 'Utama', 'final_score' => 500, 'time_recorded' => '00:00']);
        CompetitionScore::create(['competition_category_id' => $cat->id, 'competition_participant_team_id' => $teams[3]->id, 'round_name' => 'Utama', 'final_score' => 900, 'time_recorded' => '03:00']);

        $this->assertSame(PHP_INT_MAX, CompetitionScoreController::parseTieBreakerSeconds('00:00'));
        $this->assertSame(255, CompetitionScoreController::parseTieBreakerSeconds('04:15'));

        $this->artisan('competition:recalculate-all-ranks')->assertSuccessful();

        $winners = $cat->getWinners();
        $this->assertCount(2, $winners);
        $this->assertSame($teams[1]->id, $winners->firstWhere('official_rank', 1)?->competition_participant_team_id);
        $this->assertSame($teams[2]->id, $winners->firstWhere('official_rank', 2)?->competition_participant_team_id);

        // Pastikan SK Pemenang Juara Umum sinkron dengan getPointsForRank() (bukan points_earned = 0)
        /** @var CompetitionWinnerDecreeService $decreeService */
        $decreeService = app(CompetitionWinnerDecreeService::class);
        $decree = $decreeService->buildDecreeData($event);
        $madyaJu = collect($decree['juara_umum'])->firstWhere('level', 'MADYA');
        $this->assertSame('SMPN TERCATAT', $madyaJu['school_name'] ?? null);
    }

    public function test_lktr_time_limits_match_juknis_per_level_and_gender(): void
    {
        // Juknis Hlm. 8: Mula 10:00 (600s), Madya Pa 05:30 (330s), Madya Pi 06:00 (360s), Wira Pa 05:00 (300s), Wira Pi 05:30 (330s)
        $this->assertSame(600, CompetitionScoreController::getLktrMaxSeconds('Mula', 'Umum'));
        $this->assertSame(330, CompetitionScoreController::getLktrMaxSeconds('Madya', 'Putra'));
        $this->assertSame(360, CompetitionScoreController::getLktrMaxSeconds('Madya', 'Putri'));
        $this->assertSame(300, CompetitionScoreController::getLktrMaxSeconds('Wira', 'Putra'));
        $this->assertSame(330, CompetitionScoreController::getLktrMaxSeconds('Wira', 'Putri'));

        // Putra Wira: 05:00 masih valid (0), 05:05 lewat batas => 0; 02:30 => 150 poin
        $this->assertSame(150, CompetitionScoreController::calculateLktrTimeScore('Wira', '02:30', 'Putra'));
        $this->assertSame(0, CompetitionScoreController::calculateLktrTimeScore('Wira', '05:05', 'Putra'));

        // Putra Madya & Putri Wira: 05:20 masih dapat poin (>0), 05:35 lewat batas => 0
        $this->assertGreaterThan(0, CompetitionScoreController::calculateLktrTimeScore('Madya', '05:20', 'Putra'));
        $this->assertSame(0, CompetitionScoreController::calculateLktrTimeScore('Madya', '05:35', 'Putra'));
        $this->assertGreaterThan(0, CompetitionScoreController::calculateLktrTimeScore('Wira', '05:20', 'Putri'));
        $this->assertSame(0, CompetitionScoreController::calculateLktrTimeScore('Wira', '05:35', 'Putri'));

        // Putri Madya: 05:45 masih dapat poin (>0), 06:05 lewat batas => 0
        $this->assertGreaterThan(0, CompetitionScoreController::calculateLktrTimeScore('Madya', '05:45', 'Putri'));
        $this->assertSame(0, CompetitionScoreController::calculateLktrTimeScore('Madya', '06:05', 'Putri'));
    }

    public function test_lkct_five_criteria_scoring_and_three_minute_tie_breaker(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = CompetitionEvent::create(['title' => 'SBB IV', 'slug' => 'sbb-iv-juknis', 'is_active' => true]);
        $cat = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'code' => 'LKCT-MULA',
            'name' => 'Ketangkasan Cuci Tangan',
            'level' => 'Mula',
            'gender_category' => 'Umum',
            'scoring_type' => 'standard_time',
            'point_tier' => 'tier_2',
            'is_active' => true,
        ]);

        $teams = [];
        foreach ([1 => 'SDN TEPAT WAKTU', 2 => 'SDN LEWAT WAKTU'] as $i => $school) {
            $reg = CompetitionRegistration::create([
                'competition_event_id' => $event->id,
                'registration_code' => 'SBB-LKCT-00'.$i,
                'school_name' => $school,
                'level' => 'Mula',
                'advisor_name' => 'Pembina',
                'advisor_phone' => '08120000333'.$i,
                'status' => 'verified',
            ]);
            $teams[$i] = CompetitionParticipantTeam::create([
                'competition_registration_id' => $reg->id,
                'competition_category_id' => $cat->id,
                'team_name' => $school.' A',
                'order_number' => 'A-00'.$i,
                'is_active' => true,
            ]);
        }

        // Kedua regu total 90 (30+18+14+9+19), tetapi regu 1 waktu 02:50 (patuh 3 mnt) dan regu 2 waktu 03:20 (lewat 3 mnt)
        $response = $this->actingAs($admin)->post(route('admin.competition-scores.save', $cat->id), [
            'round_name' => 'Utama',
            'scores' => [
                $teams[1]->id => [
                    'criteria_1' => 30, 'criteria_2' => 18, 'criteria_3' => 14, 'criteria_4' => 9, 'criteria_5' => 19,
                    'time_recorded' => '02:50',
                ],
                $teams[2]->id => [
                    'criteria_1' => 30, 'criteria_2' => 18, 'criteria_3' => 14, 'criteria_4' => 9, 'criteria_5' => 19,
                    'time_recorded' => '03:20',
                ],
            ],
        ]);
        $response->assertRedirect();

        $score1 = CompetitionScore::where('competition_participant_team_id', $teams[1]->id)->first();
        $score2 = CompetitionScore::where('competition_participant_team_id', $teams[2]->id)->first();

        $this->assertEquals(90.0, (float) $score1->final_score);
        $this->assertSame(1, $score1->rank);
        $this->assertSame(2, $score2->rank);
    }

    public function test_pmr_favorit_zero_points_and_juara_umum_total_trophies_tie_breaker(): void
    {
        $event = CompetitionEvent::create(['title' => 'SBB IV', 'slug' => 'sbb-iv-juknis', 'is_active' => true]);

        $fav = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'code' => 'FAV-MADYA',
            'name' => 'PMR Favorite',
            'level' => 'Madya',
            'gender_category' => 'Umum',
            'scoring_type' => 'social_engagement',
            'point_tier' => 'tier_3',
            'is_active' => true,
        ]);
        $this->assertSame(0, $fav->getPointsForRank(1));
        $this->assertSame(0, $fav->getPointsForRank(2));
        $this->assertSame(0, $fav->getPointsForRank(3));

        // Uji tie-breaker ke-4 Juara Umum (total perolehan juara terbanyak setelah Poin, J1, J2 sama):
        // Sekolah A: 1x Juara 3 Tier 1 (8 poin, 1 trofi)
        // Sekolah B: 2x Harapan 1 Tier 2 (4 + 4 = 8 poin, 2 trofi)
        // Keduanya 8 poin, 0 J1, 0 J2 -> Sekolah B menang karena total perolehan juara (2 > 1)!
        $catTier1 = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'code' => 'LPP-MADYA',
            'name' => 'Pertolongan Pertama',
            'level' => 'Madya',
            'gender_category' => 'Umum',
            'scoring_type' => 'rubric_time',
            'point_tier' => 'tier_1',
            'is_active' => true,
        ]);
        $catTier2a = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'code' => 'LKTR-MADYA',
            'name' => 'Ketangkasan Tandu Reguler',
            'level' => 'Madya',
            'gender_category' => 'Putri',
            'scoring_type' => 'standard_time',
            'point_tier' => 'tier_2',
            'is_active' => true,
        ]);
        $catTier2b = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'code' => 'LKCT-MADYA',
            'name' => 'Ketangkasan Cuci Tangan',
            'level' => 'Madya',
            'gender_category' => 'Umum',
            'scoring_type' => 'standard_time',
            'point_tier' => 'tier_2',
            'is_active' => true,
        ]);

        $regA = CompetitionRegistration::create(['competition_event_id' => $event->id, 'registration_code' => 'SBB-JU-A', 'school_name' => 'SMPN SATU TROFI', 'level' => 'Madya', 'advisor_name' => 'A', 'advisor_phone' => '08111', 'status' => 'verified']);
        $regB = CompetitionRegistration::create(['competition_event_id' => $event->id, 'registration_code' => 'SBB-JU-B', 'school_name' => 'SMPN DUA TROFI', 'level' => 'Madya', 'advisor_name' => 'B', 'advisor_phone' => '08112', 'status' => 'verified']);

        $tA = CompetitionParticipantTeam::create(['competition_registration_id' => $regA->id, 'competition_category_id' => $catTier1->id, 'team_name' => 'SMPN SATU TROFI A', 'order_number' => 'A-001', 'is_active' => true]);
        $tB1 = CompetitionParticipantTeam::create(['competition_registration_id' => $regB->id, 'competition_category_id' => $catTier2a->id, 'team_name' => 'SMPN DUA TROFI A', 'order_number' => 'A-002', 'is_active' => true]);
        $tB2 = CompetitionParticipantTeam::create(['competition_registration_id' => $regB->id, 'competition_category_id' => $catTier2b->id, 'team_name' => 'SMPN DUA TROFI B', 'order_number' => 'A-003', 'is_active' => true]);

        CompetitionScore::create(['competition_category_id' => $catTier1->id, 'competition_participant_team_id' => $tA->id, 'round_name' => 'Utama', 'final_score' => 800, 'rank' => 3]);
        CompetitionScore::create(['competition_category_id' => $catTier2a->id, 'competition_participant_team_id' => $tB1->id, 'round_name' => 'Utama', 'final_score' => 700, 'rank' => 4]);
        CompetitionScore::create(['competition_category_id' => $catTier2b->id, 'competition_participant_team_id' => $tB2->id, 'round_name' => 'Utama', 'final_score' => 70, 'rank' => 4]);

        /** @var CompetitionWinnerDecreeService $decreeService */
        $decreeService = app(CompetitionWinnerDecreeService::class);
        $decree = $decreeService->buildDecreeData($event);
        $madyaJu = collect($decree['juara_umum'])->firstWhere('level', 'MADYA');
        $this->assertSame('SMPN DUA TROFI', $madyaJu['school_name'] ?? null);
    }
}
