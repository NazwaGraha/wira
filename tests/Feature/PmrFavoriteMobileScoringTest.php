<?php

namespace Tests\Feature;

use App\Models\CompetitionCategory;
use App\Models\CompetitionEvent;
use App\Models\CompetitionParticipantTeam;
use App\Models\CompetitionRegistration;
use App\Models\CompetitionScore;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PmrFavoriteMobileScoringTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{admin: User, jury: User, category: CompetitionCategory, team: CompetitionParticipantTeam}
     */
    private function seedFavoriteContext(): array
    {
        $admin = User::create([
            'name' => 'Admin Favorite',
            'username' => 'admin_fav_test',
            'email' => 'admin_fav@example.com',
            'password' => Hash::make('secret123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $jury = User::create([
            'name' => 'Juri Favorite',
            'username' => 'juri_fav_test',
            'email' => 'juri_fav@example.com',
            'password' => Hash::make('secret123'),
            'role' => 'jury',
            'is_active' => true,
        ]);

        $event = CompetitionEvent::create([
            'title' => 'Sua Bhakti Berkarya IV 2026',
            'slug' => 'sbb-fav-test',
            'is_active' => true,
        ]);

        $category = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'name' => 'PMR Favorite',
            'code' => 'FAV-MADYA',
            'level' => 'Madya',
            'gender_category' => 'Umum',
            'scoring_type' => 'social_engagement',
            'point_tier' => 'tier_3',
            'is_active' => true,
        ]);

        $jury->assignedCategories()->attach($category->id);

        $registration = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'REG-FAV-001',
            'school_name' => 'SMPN 1 Ciawi',
            'level' => 'Madya',
            'advisor_name' => 'Pembina Favorit',
            'advisor_phone' => '081234567890',
            'status' => 'verified',
        ]);

        $team = CompetitionParticipantTeam::create([
            'competition_registration_id' => $registration->id,
            'competition_category_id' => $category->id,
            'team_name' => 'SMPN 1 Ciawi Regu A',
            'team_label' => 'Regu A',
            'order_number' => 1,
            'is_active' => true,
        ]);

        return compact('admin', 'jury', 'category', 'team');
    }

    public function test_mobile_pmr_favorite_renders_desktop_formula_and_saves_likes_and_stickers(): void
    {
        ['admin' => $admin, 'jury' => $jury, 'category' => $category, 'team' => $team] = $this->seedFavoriteContext();

        // 1. Render halaman mobile juri untuk PMR Favorite
        $pageRes = $this->actingAs($jury)
            ->get(route('jury.scoring', ['category' => $category->id, 'team_id' => $team->id]));

        $pageRes->assertOk()
            ->assertSee('Formula PMR Favorit')
            ->assertSee('Jumlah Likes')
            ->assertSee('Jumlah Stiker')
            ->assertSee('name="rubric[likes]"', false)
            ->assertSee('name="rubric[stickers]"', false);

        // 2. Simpan nilai dari mobile (termasuk total > 2500 agar bebas batas artificial)
        $saveRes = $this->actingAs($jury)
            ->postJson(route('jury.save-score', ['category' => $category->id, 'team' => $team->id]), [
                'final_score' => 2850,
                'rubric' => [
                    'likes' => 1250,
                    'stickers' => 800,
                ],
                'notes' => 'Engagement Instagram resmi',
            ]);

        $saveRes->assertOk()->assertJsonPath('success', true);

        $score = CompetitionScore::where('competition_category_id', $category->id)
            ->where('competition_participant_team_id', $team->id)
            ->first();

        $this->assertNotNull($score);
        $this->assertEquals(2850.0, (float) $score->final_score);
        $this->assertEquals(1250, (int) ($score->score_details['likes'] ?? 0));
        $this->assertEquals(800, (int) ($score->score_details['stickers'] ?? 0));

        // 3. Verifikasi sinkronisasi tampil kembali di Desktop
        $desktopRes = $this->actingAs($admin)
            ->get(route('admin.competition-scores.input', ['category' => $category->id]));

        $desktopRes->assertOk()
            ->assertSee('value="1250"', false)
            ->assertSee('value="800"', false)
            ->assertSee('2850');
    }

    public function test_desktop_pmr_favorite_score_loads_cleanly_on_mobile(): void
    {
        ['admin' => $admin, 'category' => $category, 'team' => $team] = $this->seedFavoriteContext();

        CompetitionScore::create([
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $team->id,
            'round_name' => 'Utama',
            'final_score' => 620,
            'score_details' => [
                'likes' => 320,
                'stickers' => 150,
            ],
        ]);

        $mobileRes = $this->actingAs($admin)
            ->get(route('jury.scoring', ['category' => $category->id, 'team_id' => $team->id]));

        $mobileRes->assertOk()
            ->assertSee('value="320"', false)
            ->assertSee('value="150"', false)
            ->assertSee('620');
    }
}
