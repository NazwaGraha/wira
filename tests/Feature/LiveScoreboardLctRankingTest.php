<?php

namespace Tests\Feature;

use App\Models\CompetitionCategory;
use App\Models\CompetitionEvent;
use App\Models\CompetitionParticipantTeam;
use App\Models\CompetitionRegistration;
use App\Models\CompetitionScore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveScoreboardLctRankingTest extends TestCase
{
    use RefreshDatabase;

    public function test_lct_live_scoreboard_never_mixes_rounds_or_duplicates_rank_one_even_when_has_rounds_is_false(): void
    {
        $event = CompetitionEvent::create([
            'title' => 'Sua Bhakti Berkarya IV 2026',
            'slug' => 'sbb-lct-scoreboard-test',
            'is_active' => true,
        ]);

        // Simulasikan kondisi persis di server: bracket_quiz tetapi has_rounds = false
        $category = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'name' => 'Cepat Tepat',
            'code' => 'LCT-MADYA',
            'level' => 'Madya',
            'gender_category' => 'Umum',
            'scoring_type' => 'bracket_quiz',
            'has_rounds' => false,
            'point_tier' => 'tier_1',
            'is_active' => true,
        ]);

        $makeTeam = function (string $school, string $label, string $orderNo) use ($event, $category): CompetitionParticipantTeam {
            $reg = CompetitionRegistration::create([
                'competition_event_id' => $event->id,
                'registration_code' => 'REG-'.str_replace(' ', '-', $orderNo).'-'.uniqid(),
                'school_name' => $school,
                'level' => 'Madya',
                'advisor_name' => 'Pembina',
                'advisor_phone' => '081234567890',
                'status' => 'verified',
            ]);

            return CompetitionParticipantTeam::create([
                'competition_registration_id' => $reg->id,
                'competition_category_id' => $category->id,
                'team_name' => "{$school} {$label}",
                'team_label' => $label,
                'order_number' => $orderNo,
                'is_active' => true,
            ]);
        };

        $bogorB = $makeTeam('SMPN 1 BOGOR', 'Regu B', 'B-01');
        $depokA = $makeTeam('SMPN 1 DEPOK', 'Regu A', 'A-05');
        $bogorA = $makeTeam('SMPN 1 BOGOR', 'Regu A', 'A-02');
        $cimahiA = $makeTeam('SMPN 1 CIMAHI', 'Regu A', 'A-01');
        $juaraB = $makeTeam('SMPN 1 JUARA', 'Regu B', 'B-02');
        $cibinongA = $makeTeam('SMPN 1 CIBINONG', 'Regu A', 'A-07');

        // Tahap 1: Penyisihan (masing-masing punya rank 1..6)
        CompetitionScore::create([
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $cibinongA->id,
            'round_name' => 'Penyisihan',
            'final_score' => 98,
            'rank' => 1,
            'time_recorded' => '46:16',
        ]);
        CompetitionScore::create([
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $bogorA->id,
            'round_name' => 'Penyisihan',
            'final_score' => 92,
            'rank' => 2,
            'time_recorded' => '47:00',
        ]);

        // Tahap 2: Semifinal (Termin 1, 2, 3 — masing-masing punya rank 1!)
        CompetitionScore::create([
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $bogorB->id,
            'round_name' => 'Semifinal',
            'final_score' => 1500,
            'rank' => 1,
            'score_details' => ['termin' => 1, 'score' => 1500],
        ]);
        CompetitionScore::create([
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $cimahiA->id,
            'round_name' => 'Semifinal',
            'final_score' => 1150,
            'rank' => 2,
            'score_details' => ['termin' => 1, 'score' => 1150],
        ]);
        CompetitionScore::create([
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $depokA->id,
            'round_name' => 'Semifinal',
            'final_score' => 1300,
            'rank' => 1,
            'score_details' => ['termin' => 2, 'score' => 1300],
        ]);
        CompetitionScore::create([
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $juaraB->id,
            'round_name' => 'Semifinal',
            'final_score' => 1050,
            'rank' => 2,
            'score_details' => ['termin' => 2, 'score' => 1050],
        ]);
        CompetitionScore::create([
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $bogorA->id,
            'round_name' => 'Semifinal',
            'final_score' => 1200,
            'rank' => 1,
            'score_details' => ['termin' => 3, 'score' => 1200],
        ]);

        // Tahap 3: Final (Juara 1, 2, 3)
        CompetitionScore::create([
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $bogorB->id,
            'round_name' => 'Final',
            'final_score' => 1700,
            'rank' => 1,
            'score_details' => ['score' => 1700],
        ]);
        CompetitionScore::create([
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $depokA->id,
            'round_name' => 'Final',
            'final_score' => 1600,
            'rank' => 2,
            'score_details' => ['score' => 1600],
        ]);
        CompetitionScore::create([
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $bogorA->id,
            'round_name' => 'Final',
            'final_score' => 1400,
            'rank' => 3,
            'score_details' => ['score' => 1400],
        ]);

        // 1. Default view (Klasemen Resmi Juara)
        $res = $this->get(route('lomba.scoreboard', ['level' => 'Madya', 'category_id' => $category->id]));
        $res->assertOk()
            ->assertSee('Klasemen Resmi Juara')
            ->assertSee('Tahap 1: Penyisihan')
            ->assertSee('Tahap 2: Semifinal')
            ->assertSee('Tahap 3: Final')
            ->assertSee('SMPN 1 BOGOR Regu B')
            ->assertSee('SMPN 1 DEPOK Regu A')
            ->assertSee('SMPN 1 BOGOR Regu A')
            ->assertSee('SMPN 1 CIMAHI Regu A')
            ->assertSee('SMPN 1 JUARA Regu B')
            ->assertSee('Harapan 1')
            ->assertSee('Harapan 2')
            ->assertDontSee('SMPN 1 CIBINONG Regu A');

        // Pastikan hanya ada TEPAT 1 badge Juara 1 (bukan 5 seperti bug sebelumnya)
        $html = $res->getContent();
        $this->assertSame(1, substr_count($html, 'title="Juara 1"'));
        $this->assertSame(1, substr_count($html, 'title="Juara 2"'));
        $this->assertSame(1, substr_count($html, 'title="Juara 3"'));
        $this->assertSame(1, substr_count($html, 'title="Juara Harapan 1"'));
        $this->assertSame(1, substr_count($html, 'title="Juara Harapan 2"'));

        // 2. Filter per tahap (Penyisihan, Semifinal, Final)
        $this->get(route('lomba.scoreboard', ['level' => 'Madya', 'category_id' => $category->id, 'round' => 'Penyisihan']))
            ->assertOk()
            ->assertSee('SMPN 1 CIBINONG Regu A')
            ->assertDontSee('1700.00');

        $this->get(route('lomba.scoreboard', ['level' => 'Madya', 'category_id' => $category->id, 'round' => 'Final']))
            ->assertOk()
            ->assertSee('SMPN 1 BOGOR Regu B')
            ->assertSee('1700.00')
            ->assertDontSee('SMPN 1 CIBINONG Regu A');
    }
}
