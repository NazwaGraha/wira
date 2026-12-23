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
}
