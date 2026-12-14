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

class LctThreeStageAutoUnlockTest extends TestCase
{
    use RefreshDatabase;

    private function createLctScenario(int $teamCount = 6): array
    {
        $event = CompetitionEvent::create([
            'title' => 'Sua Bhakti Berkarya IV 2026',
            'slug' => 'sbb-lct-2026',
            'is_active' => true,
        ]);

        $category = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'code' => 'LCT-WIRA',
            'name' => 'Lomba Cepat Tepat',
            'level' => 'Wira',
            'gender_category' => 'Umum',
            'scoring_type' => 'standard_time',
            'point_tier' => 'tier_1',
            'has_rounds' => true,
            'order_position' => 1,
            'is_active' => true,
        ]);

        $teams = [];
        for ($i = 1; $i <= $teamCount; $i++) {
            $reg = CompetitionRegistration::create([
                'competition_event_id' => $event->id,
                'registration_code' => "REG-LCT-{$i}",
                'school_name' => "SMAN {$i} Bogor",
                'level' => 'Wira',
                'status' => 'verified',
                'advisor_name' => "Pembina {$i}",
                'advisor_phone' => '081234567890',
            ]);

            $teams[] = CompetitionParticipantTeam::create([
                'competition_registration_id' => $reg->id,
                'competition_category_id' => $category->id,
                'school_name' => "SMAN {$i} Bogor",
                'level' => 'Wira',
                'team_name' => "SMAN {$i} Bogor - Regu A",
                'team_label' => 'A',
                'order_number' => sprintf('A-%02d', $i),
                'is_active' => true,
            ]);
        }

        $admin = User::create([
            'name' => 'Admin LCT',
            'username' => 'admin_lct_test',
            'email' => 'admin_lct@pmr.test',
            'password' => Hash::make('secret123'),
            'role' => 'admin',
        ]);

        $jury = User::create([
            'name' => 'Juri LCT',
            'username' => 'juri_lct_test',
            'email' => 'juri_lct@pmr.test',
            'password' => Hash::make('123456'),
            'role' => 'jury',
        ]);
        $jury->assignedCategories()->attach($category->id);

        return [$event, $category, $teams, $admin, $jury];
    }

    public function test_desktop_lct_enforces_auto_unlock_from_stage_1_to_stage_2_and_stage_3(): void
    {
        [$event, $category, $teams, $admin] = $this->createLctScenario(6);

        $this->actingAs($admin);

        // Stage 2 & Stage 3 terkunci sebelum Stage 1 selesai
        $this->get(route('admin.competition-scores.lct', ['category' => $category->id, 'stage' => 2]))
            ->assertRedirect(route('admin.competition-scores.lct', ['category' => $category->id, 'stage' => 1]))
            ->assertSessionHas('info');

        $this->get(route('admin.competition-scores.lct', ['category' => $category->id, 'stage' => 3]))
            ->assertRedirect(route('admin.competition-scores.lct', ['category' => $category->id, 'stage' => 1]))
            ->assertSessionHas('info');

        // Simpan nilai Penyisihan seluruh 6 peserta -> otomatis generate bagan & buka Stage 2
        $prelimScores = [];
        $prelimTimes = [];
        foreach ($teams as $idx => $team) {
            $prelimScores[$team->id] = 100 - ($idx * 5);
            $prelimTimes[$team->id] = sprintf('12:%02d', $idx * 5);
        }

        $this->post(route('admin.competition-scores.lct-save-prelim', $category->id), [
            'prelim_scores' => $prelimScores,
            'prelim_times' => $prelimTimes,
        ])->assertRedirect(route('admin.competition-scores.lct', ['category' => $category->id, 'stage' => 2]));

        // Stage 2 kini terbuka, Stage 3 masih terkunci
        $this->get(route('admin.competition-scores.lct', ['category' => $category->id, 'stage' => 2]))
            ->assertOk();
        $this->get(route('admin.competition-scores.lct', ['category' => $category->id, 'stage' => 3]))
            ->assertRedirect(route('admin.competition-scores.lct', ['category' => $category->id, 'stage' => 2]));

        // Ambil pembagian termin dari DB dan simpan nilai Semifinal -> otomatis buka Stage 3
        $semiRecords = CompetitionScore::where('competition_category_id', $category->id)
            ->where('round_name', 'Semi Final')
            ->get();
        $this->assertCount(6, $semiRecords);

        $semiAmplop = [];
        $semiRebutan = [];
        $semiBalon = [];
        $semiTermin = [];
        foreach ($semiRecords as $i => $sc) {
            $semiAmplop[$sc->competition_participant_team_id] = 200 + ($i * 20);
            $semiRebutan[$sc->competition_participant_team_id] = 150;
            $semiBalon[$sc->competition_participant_team_id] = 100;
            $semiTermin[$sc->competition_participant_team_id] = $sc->score_details['termin'];
        }

        $this->post(route('admin.competition-scores.lct-save-semifinal', $category->id), [
            'semi_amplop' => $semiAmplop,
            'semi_rebutan' => $semiRebutan,
            'semi_balon' => $semiBalon,
            'semi_termin' => $semiTermin,
        ])->assertRedirect(route('admin.competition-scores.lct', ['category' => $category->id, 'stage' => 3]));

        // Stage 3 kini terbuka dengan 3 finalis
        $this->get(route('admin.competition-scores.lct', ['category' => $category->id, 'stage' => 3]))
            ->assertOk();

        $finalRecords = CompetitionScore::where('competition_category_id', $category->id)
            ->where('round_name', 'Final')
            ->get();
        $this->assertCount(3, $finalRecords);

        $finalAmplop = [];
        $finalRebutan = [];
        $finalTaruh = [];
        foreach ($finalRecords as $i => $sc) {
            $finalAmplop[$sc->competition_participant_team_id] = 300 - ($i * 50);
            $finalRebutan[$sc->competition_participant_team_id] = 200;
            $finalTaruh[$sc->competition_participant_team_id] = 100;
        }

        $this->post(route('admin.competition-scores.lct-save-final', $category->id), [
            'final_amplop' => $finalAmplop,
            'final_rebutan' => $finalRebutan,
            'final_taruh' => $finalTaruh,
        ])->assertRedirect(route('admin.competition-scores.lct', ['category' => $category->id, 'stage' => 3]));

        // Verifikasi Juara 1-3 (Final) + Harapan 1-2 (Non-Finalis Semifinal) otomatis terbaca di getWinners()
        $winners = $category->fresh()->getWinners();
        $this->assertGreaterThanOrEqual(5, $winners->count());
        $this->assertSame(1, $winners[0]->official_rank);
        $this->assertSame(2, $winners[1]->official_rank);
        $this->assertSame(3, $winners[2]->official_rank);
        $this->assertSame(4, $winners[3]->official_rank);
        $this->assertSame(5, $winners[4]->official_rank);
    }

    public function test_mobile_jury_portal_lct_auto_unlocks_stage_2_and_stage_3_in_sequence(): void
    {
        [$event, $category, $teams, , $jury] = $this->createLctScenario(6);

        $this->actingAs($jury);

        // Buka halaman LCT mobile -> tampil Tahap 1, Tahap 2 & 3 terkunci
        $this->get(route('jury.scoring', $category->id))
            ->assertOk()
            ->assertSee('LCT 3 TAHAP')
            ->assertSee('1. Penyisihan');

        $this->get(route('jury.scoring', ['category' => $category->id, 'stage' => 2]))
            ->assertRedirect(route('jury.scoring', ['category' => $category->id, 'stage' => 1]));

        // Juri input Penyisihan satu per satu dari HP; tim terakhir otomatis membuka Tahap 2!
        foreach ($teams as $idx => $team) {
            $resp = $this->post(route('jury.lct.save-prelim', ['category' => $category->id, 'team' => $team->id]), [
                'prelim_score' => 95 - ($idx * 4),
                'minutes' => 12,
                'seconds' => $idx * 5,
            ]);

            if ($idx === count($teams) - 1) {
                $resp->assertRedirect(route('jury.scoring', ['category' => $category->id, 'stage' => 2, 'termin' => 1]));
            } else {
                $resp->assertRedirect();
            }
        }

        // Tahap 2 kini terbuka di mobile
        $this->get(route('jury.scoring', ['category' => $category->id, 'stage' => 2, 'termin' => 1]))
            ->assertOk()
            ->assertSee('Termin 1');

        // Juri input nilai tiap Termin (1, 2, 3); termin terakhir otomatis membuka Tahap 3!
        $semiByTermin = CompetitionScore::where('competition_category_id', $category->id)
            ->where('round_name', 'Semi Final')
            ->get()
            ->groupBy(fn ($sc) => (int) ($sc->score_details['termin'] ?? 1));

        foreach ([1, 2, 3] as $tNum) {
            $group = $semiByTermin->get($tNum, collect());
            $amp = [];
            $reb = [];
            $bal = [];
            foreach ($group as $gIdx => $sc) {
                $amp[$sc->competition_participant_team_id] = 300 - ($gIdx * 50);
                $reb[$sc->competition_participant_team_id] = 150;
                $bal[$sc->competition_participant_team_id] = 100;
            }

            $resp = $this->post(route('jury.lct.save-semifinal', $category->id), [
                'termin' => $tNum,
                'semi_amplop' => $amp,
                'semi_rebutan' => $reb,
                'semi_balon' => $bal,
            ]);

            if ($tNum === 3) {
                $resp->assertRedirect(route('jury.scoring', ['category' => $category->id, 'stage' => 3]));
            } else {
                $resp->assertRedirect(route('jury.scoring', ['category' => $category->id, 'stage' => 2, 'termin' => $tNum + 1]));
            }
        }

        // Tahap 3 (Grand Final) kini terbuka di mobile
        $this->get(route('jury.scoring', ['category' => $category->id, 'stage' => 3]))
            ->assertOk()
            ->assertSee('Meja 1');

        $finalRecords = CompetitionScore::where('competition_category_id', $category->id)
            ->where('round_name', 'Final')
            ->get();
        $this->assertCount(3, $finalRecords);

        $fAmp = [];
        $fReb = [];
        $fTar = [];
        foreach ($finalRecords as $i => $sc) {
            $fAmp[$sc->competition_participant_team_id] = 350 - ($i * 40);
            $fReb[$sc->competition_participant_team_id] = 200;
            $fTar[$sc->competition_participant_team_id] = 150;
        }

        $this->post(route('jury.lct.save-final', $category->id), [
            'final_amplop' => $fAmp,
            'final_rebutan' => $fReb,
            'final_taruh' => $fTar,
        ])->assertRedirect(route('jury.scoring', ['category' => $category->id, 'stage' => 3]))
            ->assertSessionHas('success');

        $winners = $category->fresh()->getWinners();
        $this->assertGreaterThanOrEqual(5, $winners->count());
        $this->assertSame(1, $winners[0]->official_rank);
        $this->assertSame(2, $winners[1]->official_rank);
        $this->assertSame(3, $winners[2]->official_rank);
        $this->assertSame(4, $winners[3]->official_rank);
        $this->assertSame(5, $winners[4]->official_rank);
    }

    public function test_legacy_utama_lct_scores_appear_on_stage_1_desktop_and_mobile_and_can_unlock_stage_2(): void
    {
        [$event, $category, $teams, $admin, $jury] = $this->createLctScenario(4);

        foreach ($teams as $idx => $team) {
            CompetitionScore::create([
                'competition_category_id' => $category->id,
                'competition_participant_team_id' => $team->id,
                'round_name' => 'Utama',
                'final_score' => 98 - ($idx * 5),
                'time_recorded' => sprintf('10:%02d', $idx * 10),
                'score_details' => ['score' => 98 - ($idx * 5)],
            ]);
        }

        // Desktop Stage 1 harus langsung menampilkan nilai dari round 'Utama'
        $this->actingAs($admin)
            ->get(route('admin.competition-scores.lct', ['category' => $category->id, 'stage' => 1]))
            ->assertOk()
            ->assertSee('4 / 4 Regu Dinilai')
            ->assertSee('98');

        // Mobile Stage 1 harus langsung menampilkan nilai dari round 'Utama'
        $this->actingAs($jury)
            ->get(route('jury.scoring', ['category' => $category->id, 'stage' => 1]))
            ->assertOk()
            ->assertSee('4 / 4 DINILAI')
            ->assertSee('98');

        // Unlock Stage 2 dari skor 'Utama' juga harus berhasil
        $this->actingAs($jury)
            ->post(route('jury.lct.unlock-stage2', $category->id))
            ->assertRedirect(route('jury.scoring', ['category' => $category->id, 'stage' => 2, 'termin' => 1]));
    }

    public function test_mewarnai_and_olimpiade_scores_sync_bidirectionally_between_mobile_and_desktop(): void
    {
        [$event, , , $admin] = $this->createLctScenario(1);

        $mewarnai = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'code' => 'MEWARNAI-MULA',
            'name' => 'Lomba Mewarnai',
            'level' => 'Mula',
            'gender_category' => 'Umum',
            'scoring_type' => 'multi_criteria',
            'criteria_schema' => ['Kerapihan', 'Warna', 'Kreativitas'],
            'order_position' => 5,
            'is_active' => true,
        ]);

        $reg = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'REG-AUDIT-SYNC',
            'school_name' => 'SDN Sinkron 01',
            'level' => 'Mula',
            'status' => 'verified',
            'advisor_name' => 'Pembina Audit',
            'advisor_phone' => '081234567890',
        ]);

        $team = CompetitionParticipantTeam::create([
            'competition_registration_id' => $reg->id,
            'competition_category_id' => $mewarnai->id,
            'school_name' => 'SDN Sinkron 01',
            'level' => 'Mula',
            'team_name' => 'SDN Sinkron 01 - Regu A',
            'team_label' => 'A',
            'order_number' => 'A-01',
            'is_active' => true,
        ]);

        // Simulasikan skor Mewarnai yang disimpan dari Mobile (hanya ada di grid_rubric)
        CompetitionScore::create([
            'competition_category_id' => $mewarnai->id,
            'competition_participant_team_id' => $team->id,
            'round_name' => 'Utama',
            'final_score' => 86,
            'score_details' => [
                'practical_score' => 86,
                'grid_rubric' => [
                    'criteria_1' => 34,
                    'criteria_2' => 35,
                    'criteria_3' => 17,
                ],
            ],
        ]);

        // Desktop Grid Mewarnai & Desktop Input harus menampilkan 34, 35, 17
        $this->actingAs($admin)
            ->get(route('admin.competition-scores.grid', $mewarnai->id))
            ->assertOk()
            ->assertSee('value="34"', false)
            ->assertSee('value="35"', false)
            ->assertSee('value="17"', false);

        $this->actingAs($admin)
            ->get(route('admin.competition-scores.input', $mewarnai->id))
            ->assertOk()
            ->assertSee('value="34"', false)
            ->assertSee('value="35"', false)
            ->assertSee('value="17"', false);

        // Simulasikan skor Olimpiade yang disimpan dari Desktop (top-level benar/salah/kosong)
        $olim = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'code' => 'OLIM-MADYA',
            'name' => 'Olimpiade Kepalangmerahan',
            'level' => 'Madya',
            'gender_category' => 'Umum',
            'scoring_type' => 'written_time',
            'order_position' => 6,
            'is_active' => true,
        ]);

        $olimTeam = CompetitionParticipantTeam::create([
            'competition_registration_id' => $reg->id,
            'competition_category_id' => $olim->id,
            'school_name' => 'SMPN Sinkron 01',
            'level' => 'Madya',
            'team_name' => 'SMPN Sinkron 01 - Regu A',
            'team_label' => 'A',
            'order_number' => 'A-01',
            'is_active' => true,
        ]);

        CompetitionScore::create([
            'competition_category_id' => $olim->id,
            'competition_participant_team_id' => $olimTeam->id,
            'round_name' => 'Penyisihan',
            'final_score' => 76,
            'time_recorded' => '18:30',
            'score_details' => [
                'benar' => 42,
                'salah' => 4,
                'kosong' => 4,
            ],
        ]);

        // Mobile Portal Juri (dibuka admin) harus menampilkan Benar=42, Salah=4 dari Desktop
        $this->actingAs($admin)
            ->get(route('jury.scoring', ['category' => $olim->id, 'team_id' => $olimTeam->id]))
            ->assertOk()
            ->assertSee('value="42"', false)
            ->assertSee('value="4"', false);
    }
}
