<?php

namespace Tests\Feature;

use App\Models\CompetitionCategory;
use App\Models\CompetitionEvent;
use App\Models\CompetitionParticipantTeam;
use App\Models\CompetitionRegistration;
use App\Models\CompetitionScore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WinnersAnnouncementPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_winners_announcement_page_renders_for_all_levels_even_without_scores(): void
    {
        CompetitionEvent::create([
            'title' => 'Sua Bhakti Berkarya IV 2026',
            'slug' => 'sbb-iv-winners-empty',
            'is_active' => true,
        ]);

        foreach (['Mula', 'Madya', 'Wira'] as $level) {
            $response = $this->get(route('lomba.winners', ['level' => $level]));

            $response->assertOk();
            $response->assertSee('Pengumuman Pemenang');
            $response->assertSee("PMR {$level}");
            $response->assertDontSee('https://tailwindcss.com');
        }
    }

    public function test_winners_announcement_displays_podium_standings_and_category_winners(): void
    {
        $event = CompetitionEvent::create([
            'title' => 'Sua Bhakti Berkarya IV 2026',
            'slug' => 'sbb-iv-winners-data',
            'is_active' => true,
        ]);

        $ppCategory = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'name' => 'Pertolongan Pertama',
            'code' => 'LPP-WIRA-PA',
            'level' => 'Wira',
            'gender_category' => 'Putra',
            'scoring_type' => 'rubric_time',
            'point_tier' => 'tier_1',
            'is_active' => true,
        ]);

        $tanduCategory = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'name' => 'Ketangkasan Tandu Reguler',
            'code' => 'LKTR-WIRA-PA',
            'level' => 'Wira',
            'gender_category' => 'Putra',
            'scoring_type' => 'rubric_time',
            'point_tier' => 'tier_1',
            'is_active' => true,
        ]);

        $makeTeam = function (string $school, CompetitionCategory $cat, string $orderNo) use ($event): CompetitionParticipantTeam {
            $reg = CompetitionRegistration::firstOrCreate(
                [
                    'competition_event_id' => $event->id,
                    'school_name' => $school,
                    'level' => 'Wira',
                ],
                [
                    'registration_code' => 'SBB-W'.str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT),
                    'advisor_name' => 'Pembina',
                    'advisor_phone' => '081234567890',
                    'status' => 'verified',
                ]
            );

            return CompetitionParticipantTeam::create([
                'competition_registration_id' => $reg->id,
                'competition_category_id' => $cat->id,
                'team_name' => "{$school} Regu A",
                'team_label' => 'Regu A',
                'order_number' => $orderNo,
                'is_active' => true,
            ]);
        };

        $sman1Pp = $makeTeam('SMAN 1 CIAWI', $ppCategory, 'A-01');
        $man4Pp = $makeTeam('MAN 4 BOGOR', $ppCategory, 'A-02');
        $smkn1Pp = $makeTeam('SMKN 1 BOGOR', $ppCategory, 'A-03');

        $sman1Tandu = $makeTeam('SMAN 1 CIAWI', $tanduCategory, 'A-01');
        $man4Tandu = $makeTeam('MAN 4 BOGOR', $tanduCategory, 'A-02');

        CompetitionScore::create([
            'competition_category_id' => $ppCategory->id,
            'competition_participant_team_id' => $sman1Pp->id,
            'final_score' => 98.50,
            'rank' => 1,
            'points_earned' => 12,
        ]);
        CompetitionScore::create([
            'competition_category_id' => $ppCategory->id,
            'competition_participant_team_id' => $man4Pp->id,
            'final_score' => 94.00,
            'rank' => 2,
            'points_earned' => 10,
        ]);
        CompetitionScore::create([
            'competition_category_id' => $ppCategory->id,
            'competition_participant_team_id' => $smkn1Pp->id,
            'final_score' => 90.00,
            'rank' => 3,
            'points_earned' => 8,
        ]);

        CompetitionScore::create([
            'competition_category_id' => $tanduCategory->id,
            'competition_participant_team_id' => $sman1Tandu->id,
            'final_score' => 96.00,
            'rank' => 1,
            'points_earned' => 12,
        ]);
        CompetitionScore::create([
            'competition_category_id' => $tanduCategory->id,
            'competition_participant_team_id' => $man4Tandu->id,
            'final_score' => 91.50,
            'rank' => 2,
            'points_earned' => 10,
        ]);

        $response = $this->get(route('lomba.winners', ['level' => 'Wira']));

        $response->assertOk();
        $response->assertSee('JUARA UMUM 1');
        $response->assertSee('SMAN 1 CIAWI');
        $response->assertSee('MAN 4 BOGOR');
        $response->assertSee('SMKN 1 BOGOR');
        $response->assertSee('Pertolongan Pertama');
        $response->assertSee('Ketangkasan Tandu Reguler');
        $response->assertSee('24'); // Total poin SMAN 1 CIAWI (12 + 12)
        $response->assertSee('20'); // Total poin MAN 4 BOGOR (10 + 10)
    }
}
