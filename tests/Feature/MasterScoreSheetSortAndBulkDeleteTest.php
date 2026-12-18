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

class MasterScoreSheetSortAndBulkDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_sheet_supports_sorting_by_order_level_school_and_category(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = CompetitionEvent::create([
            'title' => 'Sua Bhakti Berkarya IV',
            'slug' => 'sbb-iv-master-sort',
            'is_active' => true,
        ]);

        $catMula = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'name' => 'Pertolongan Pertama',
            'code' => 'LPP-MULA',
            'level' => 'Mula',
            'gender_category' => 'Umum',
            'scoring_type' => 'rubric_time',
            'is_active' => true,
        ]);

        $catWira = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'name' => 'Cepat Tepat',
            'code' => 'LCT-WIRA',
            'level' => 'Wira',
            'gender_category' => 'Umum',
            'scoring_type' => 'bracket_quiz',
            'is_active' => true,
        ]);

        $regZebra = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'SBB-M0001',
            'school_name' => 'SDN ZEBRA',
            'level' => 'Mula',
            'advisor_name' => 'Pembina A',
            'advisor_phone' => '081200001111',
            'status' => 'verified',
        ]);

        $regAlpha = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'SBB-W0001',
            'school_name' => 'SMAN ALPHA',
            'level' => 'Wira',
            'advisor_name' => 'Pembina B',
            'advisor_phone' => '081200002222',
            'status' => 'verified',
        ]);

        CompetitionParticipantTeam::create([
            'competition_registration_id' => $regZebra->id,
            'competition_category_id' => $catMula->id,
            'team_name' => 'SDN ZEBRA Regu A',
            'team_label' => 'Regu A',
            'order_number' => 'A-010',
            'is_active' => true,
        ]);

        CompetitionParticipantTeam::create([
            'competition_registration_id' => $regAlpha->id,
            'competition_category_id' => $catWira->id,
            'team_name' => 'SMAN ALPHA Regu A',
            'team_label' => 'Regu A',
            'order_number' => 'A-002',
            'is_active' => true,
        ]);

        // Sort by order_number asc -> A-002 (SMAN ALPHA) sebelum A-010 (SDN ZEBRA)
        $this->actingAs($admin)
            ->get(route('admin.competition-scores.master-sheet', ['level' => 'all', 'sort_by' => 'order_number', 'sort_dir' => 'asc']))
            ->assertOk()
            ->assertSee('select-all-master-teams')
            ->assertSeeInOrder(['A-002', 'A-010']);

        // Sort by level desc -> Wira (SMAN ALPHA) sebelum Mula (SDN ZEBRA)
        $this->actingAs($admin)
            ->get(route('admin.competition-scores.master-sheet', ['level' => 'all', 'sort_by' => 'level', 'sort_dir' => 'desc']))
            ->assertOk()
            ->assertSeeInOrder(['SMAN ALPHA', 'SDN ZEBRA']);

        // Sort by school_name asc -> SDN ZEBRA sebelum SMAN ALPHA
        $this->actingAs($admin)
            ->get(route('admin.competition-scores.master-sheet', ['level' => 'all', 'sort_by' => 'school_name', 'sort_dir' => 'asc']))
            ->assertOk()
            ->assertSeeInOrder(['SDN ZEBRA', 'SMAN ALPHA']);

        // Sort by category asc -> Cepat Tepat sebelum Pertolongan Pertama
        $this->actingAs($admin)
            ->get(route('admin.competition-scores.master-sheet', ['level' => 'all', 'sort_by' => 'category', 'sort_dir' => 'asc']))
            ->assertOk()
            ->assertSeeInOrder(['Cepat Tepat', 'Pertolongan Pertama']);
    }

    public function test_admin_can_bulk_delete_teams_and_related_scores_from_master_sheet(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = CompetitionEvent::create([
            'title' => 'Sua Bhakti Berkarya IV',
            'slug' => 'sbb-iv-master-bulk-del',
            'is_active' => true,
        ]);

        $category = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'name' => 'Olimpiade Kepalangmerahan',
            'code' => 'OLIM-WIRA',
            'level' => 'Wira',
            'gender_category' => 'Umum',
            'scoring_type' => 'rubric_time',
            'is_active' => true,
        ]);

        $reg = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'SBB-W7777',
            'school_name' => 'SMAN 1 TEST',
            'level' => 'Wira',
            'advisor_name' => 'Pembina',
            'advisor_phone' => '081200003333',
            'status' => 'verified',
        ]);

        $team1 = CompetitionParticipantTeam::create([
            'competition_registration_id' => $reg->id,
            'competition_category_id' => $category->id,
            'team_name' => 'SMAN 1 TEST Regu A',
            'team_label' => 'Regu A',
            'order_number' => 'A-001',
            'is_active' => true,
        ]);

        $team2 = CompetitionParticipantTeam::create([
            'competition_registration_id' => $reg->id,
            'competition_category_id' => $category->id,
            'team_name' => 'SMAN 1 TEST Regu B',
            'team_label' => 'Regu B',
            'order_number' => 'B-001',
            'is_active' => true,
        ]);

        $score1 = CompetitionScore::create([
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $team1->id,
            'final_score' => 95,
            'rank' => 1,
        ]);

        $response = $this->actingAs($admin)
            ->delete(route('admin.competition-scores.master-sheet.destroy-multiple'), [
                'team_ids' => [$team1->id],
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('competition_participant_teams', ['id' => $team1->id]);
        $this->assertDatabaseMissing('competition_scores', ['id' => $score1->id]);
        $this->assertDatabaseHas('competition_participant_teams', ['id' => $team2->id]);
    }
}
