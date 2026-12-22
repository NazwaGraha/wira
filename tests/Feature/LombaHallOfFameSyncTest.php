<?php

namespace Tests\Feature;

use App\Models\CompetitionCategory;
use App\Models\CompetitionEvent;
use App\Models\CompetitionParticipantTeam;
use App\Models\CompetitionRegistration;
use App\Models\CompetitionScore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LombaHallOfFameSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_lomba_kilas_balik_shows_edition_label_and_exact_real_winners_matching_pengumuman_juara(): void
    {
        $event = CompetitionEvent::create([
            'title' => 'SUA BHAKTI BERKARYA IV',
            'slug' => 'sua-bhakti-berkarya-iv-2026',
            'theme' => 'Muda Berkarya Untuk Kemanusiaan',
            'start_date' => '2026-12-19',
            'end_date' => '2026-12-19',
            'location' => 'SMAN 1 Ciawi Bogor',
            'is_active' => true,
            'is_registration_open' => false,
            'display_mode' => 'completed',
        ]);

        $category = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'name' => 'Pertolongan Pertama',
            'code' => 'LPP-WIRA-PA',
            'level' => 'Wira',
            'gender_category' => 'Putra',
            'scoring_type' => 'rubric_time',
            'point_tier' => 'tier_1',
            'is_active' => true,
        ]);

        $reg = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'SBB-HOF-001',
            'school_name' => 'SMAN 1 CIAWI JUARA ASLI',
            'level' => 'Wira',
            'advisor_name' => 'Pembina',
            'advisor_phone' => '081200001111',
            'status' => 'verified',
        ]);

        $team = CompetitionParticipantTeam::create([
            'competition_registration_id' => $reg->id,
            'competition_category_id' => $category->id,
            'team_name' => 'SMAN 1 CIAWI JUARA ASLI Regu A',
            'team_label' => 'Regu A',
            'order_number' => 'A-001',
            'is_active' => true,
        ]);

        CompetitionScore::create([
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $team->id,
            'round_name' => 'Utama',
            'final_score' => 780,
            'rank' => 1,
            'score_details' => ['practical_score' => 780],
        ]);

        // 1. Halaman /lomba (Mode Kilas Balik) wajib tampilkan edisi, tahun, dan pemenang ASLI (tanpa dummy!)
        $this->get(route('lomba.index'))
            ->assertOk()
            ->assertSee('SUA BHAKTI BERKARYA IV')
            ->assertSee('Tahun 2026')
            ->assertSee('SMAN 1 CIAWI JUARA ASLI')
            ->assertDontSee('SMAN 2 CIBINONG')
            ->assertDontSee('SMAN 1 KOTA BOGOR')
            ->assertDontSee('SMPN 1 CARINGIN')
            ->assertDontSee('SDN HARAPAN BANGSA');

        // 2. Halaman /lomba/pengumuman-juara menampilkan pemenang yang 100% sama
        $this->get(route('lomba.winners', ['level' => 'Wira']))
            ->assertOk()
            ->assertSee('SMAN 1 CIAWI JUARA ASLI');
    }
}
