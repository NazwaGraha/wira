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

class PpKnowledgeRubricAdditionTest extends TestCase
{
    use RefreshDatabase;

    public function test_pp_desktop_and_mobile_grids_render_existing_and_new_knowledge_sections_for_all_levels(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = CompetitionEvent::create([
            'title' => 'Sua Bhakti Berkarya IV',
            'slug' => 'sbb-iv-pp-knowledge',
            'is_active' => true,
        ]);

        $cases = [
            'Mula' => [
                'code' => 'LPP-MULA-PA',
                'section' => 'SOAL PENGETAHUAN MULA',
                'q1' => 'Pengertian Pertolongan Pertama adalah ?',
                'q2' => 'Sebutkan jenis-jenis luka min 5',
                'max' => '/ 615',
            ],
            'Madya' => [
                'code' => 'LPP-MADYA-PA',
                'section' => 'SOAL PENGETAHUAN MADYA',
                'q1' => 'Pengertian Pingsan adalah',
                'q2' => 'Definisi luka, klasifikasi luka dan jenis-jenis luka min 5',
                'max' => '/ 910',
            ],
            'Wira' => [
                'code' => 'LPP-WIRA-PA',
                'section' => 'SOAL PENGETAHUAN WIRA',
                'q1' => 'Pengertian Syok adalah',
                'q2' => 'Sebutkan gejala &amp; tanda kedaruratan medis/ Penyakit mendadak (masing-masing 3)',
                'max' => '/ 830',
            ],
        ];

        foreach ($cases as $level => $cfg) {
            $category = CompetitionCategory::create([
                'competition_event_id' => $event->id,
                'name' => 'Pertolongan Pertama',
                'code' => $cfg['code'],
                'level' => $level,
                'gender_category' => 'Putra',
                'scoring_type' => 'rubric_time',
                'is_active' => true,
            ]);

            $reg = CompetitionRegistration::create([
                'competition_event_id' => $event->id,
                'registration_code' => 'SBB-'.strtoupper($level).'-9001',
                'school_name' => "SEKOLAH {$level}",
                'level' => $level,
                'advisor_name' => 'Pembina',
                'advisor_phone' => '081200009999',
                'status' => 'verified',
            ]);

            $team = CompetitionParticipantTeam::create([
                'competition_registration_id' => $reg->id,
                'competition_category_id' => $category->id,
                'team_name' => "SEKOLAH {$level} Regu A",
                'team_label' => 'Regu A',
                'order_number' => 'A-001',
                'is_active' => true,
            ]);

            // Desktop Grid Admin: existing checklist untouched + 0 option available + 4-column Soal Pengetahuan table
            $this->actingAs($admin)
                ->get(route('admin.competition-scores.grid', ['category' => $category->id, 'team_id' => $team->id]))
                ->assertOk()
                ->assertSee('PELAPORAN &amp; KERJASAMA', false)
                ->assertSee('PILIHAN NILAI CHECKLIST')
                ->assertSee("selectScoreOption('5_a', 0)", false)
                ->assertSee($cfg['section'])
                ->assertSee('PERTANYAAN')
                ->assertSee('JAWABAN YANG TEPAT')
                ->assertSee('NILAI MAX')
                ->assertSee($cfg['q1'])
                ->assertSee($cfg['q2'], false)
                ->assertSee($cfg['max']);

            // Mobile Portal Juri: existing checklist untouched + 0 option available + Jawaban yang tepat textarea
            $this->actingAs($admin)
                ->get(route('jury.scoring', ['category' => $category->id, 'team_id' => $team->id]))
                ->assertOk()
                ->assertSee('PELAPORAN &amp; KERJASAMA', false)
                ->assertSee("setPpScore('5_a', 0, 5, this)", false)
                ->assertSee($cfg['section'])
                ->assertSee('Jawaban yang tepat')
                ->assertSee($cfg['q1'])
                ->assertSee($cfg['q2'], false);
        }
    }

    public function test_pp_knowledge_answers_and_scores_save_accurately_on_desktop_and_mobile(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = CompetitionEvent::create([
            'title' => 'Sua Bhakti Berkarya IV',
            'slug' => 'sbb-iv-pp-knowledge-save',
            'is_active' => true,
        ]);

        $category = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'name' => 'Pertolongan Pertama',
            'code' => 'LPP-MADYA-PI',
            'level' => 'Madya',
            'gender_category' => 'Putri',
            'scoring_type' => 'rubric_time',
            'is_active' => true,
        ]);

        $reg = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'SBB-MADYA-9002',
            'school_name' => 'SMPN 1 CIAWI',
            'level' => 'Madya',
            'advisor_name' => 'Pembina',
            'advisor_phone' => '081200008888',
            'status' => 'verified',
        ]);

        $team = CompetitionParticipantTeam::create([
            'competition_registration_id' => $reg->id,
            'competition_category_id' => $category->id,
            'team_name' => 'SMPN 1 CIAWI Regu A',
            'team_label' => 'Regu A',
            'order_number' => 'B-001',
            'is_active' => true,
        ]);

        // 1. Desktop save with numeric scores + text answers starting with numbers
        $this->actingAs($admin)
            ->post(route('admin.competition-scores.grid-save', ['category' => $category->id]), [
                'competition_participant_team_id' => $team->id,
                'round_name' => 'Utama',
                'time_minutes' => 5,
                'time_seconds' => 30,
                'rubric' => [
                    '1_a' => '15',
                    '11_a' => '45',
                    '11_a_answer' => '100% pingsan adalah hilangnya kesadaran sementara',
                    '11_b' => '90',
                    '11_b_answer' => '5 jenis luka: robek, memar, lecet, tusuk, bakar',
                ],
                'subtotals' => [
                    '1' => '15',
                    '11' => '135',
                ],
            ])
            ->assertRedirect();

        $score = CompetitionScore::where('competition_category_id', $category->id)
            ->where('competition_participant_team_id', $team->id)
            ->firstOrFail();

        // Exact sum: 15 + 45 + 90 = 150 (NOT corrupted by "100%" or "5 jenis luka")
        $this->assertSame(150.0, (float) $score->final_score);
        $this->assertSame(
            '100% pingsan adalah hilangnya kesadaran sementara',
            $score->score_details['grid_rubric']['11_a_answer'] ?? null
        );
        $this->assertSame(
            '5 jenis luka: robek, memar, lecet, tusuk, bakar',
            $score->score_details['grid_rubric']['11_b_answer'] ?? null
        );

        // Reload Desktop form shows saved answers
        $this->actingAs($admin)
            ->get(route('admin.competition-scores.grid', ['category' => $category->id, 'team_id' => $team->id]))
            ->assertOk()
            ->assertSee('100% pingsan adalah hilangnya kesadaran sementara')
            ->assertSee('5 jenis luka: robek, memar, lecet, tusuk, bakar');

        // 2. Mobile save with numeric scores + text answers
        $this->actingAs($admin)
            ->post(route('jury.save-score', ['category' => $category->id, 'team' => $team->id]), [
                'final_score' => 165,
                'minutes' => 4,
                'seconds' => 45,
                'rubric' => [
                    '1_a' => '15',
                    '11_a' => '50',
                    '11_a_answer' => '200 definisi pingsan versi mobile',
                    '11_b' => '100',
                    '11_b_answer' => '5 jenis luka mobile lengkap',
                ],
                'subtotals' => [
                    '1' => '15',
                    '11' => '150',
                ],
            ])
            ->assertRedirect();

        $score->refresh();
        $this->assertSame(165.0, (float) $score->final_score);
        $this->assertSame(
            '200 definisi pingsan versi mobile',
            $score->score_details['grid_rubric']['11_a_answer'] ?? null
        );
        $this->assertSame(
            '5 jenis luka mobile lengkap',
            $score->score_details['grid_rubric']['11_b_answer'] ?? null
        );
    }
}
