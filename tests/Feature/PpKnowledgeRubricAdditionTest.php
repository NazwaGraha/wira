<?php

namespace Tests\Feature;

use App\Models\CompetitionCategory;
use App\Models\CompetitionEvent;
use App\Models\CompetitionParticipantTeam;
use App\Models\CompetitionRegistration;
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

            // Desktop Grid Admin
            $this->actingAs($admin)
                ->get(route('admin.competition-scores.grid', ['category' => $category->id, 'team_id' => $team->id]))
                ->assertOk()
                ->assertSee('PELAPORAN &amp; KERJASAMA', false)
                ->assertSee($cfg['section'])
                ->assertSee($cfg['q1'])
                ->assertSee($cfg['q2'], false)
                ->assertSee($cfg['max']);

            // Mobile Portal Juri
            $this->actingAs($admin)
                ->get(route('jury.scoring', ['category' => $category->id, 'team_id' => $team->id]))
                ->assertOk()
                ->assertSee('PELAPORAN &amp; KERJASAMA', false)
                ->assertSee($cfg['section'])
                ->assertSee($cfg['q1'])
                ->assertSee($cfg['q2'], false);
        }
    }
}
