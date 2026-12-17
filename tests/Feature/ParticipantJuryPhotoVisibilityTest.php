<?php

namespace Tests\Feature;

use App\Auth\PmrUserProvider;
use App\Models\CompetitionCategory;
use App\Models\CompetitionEvent;
use App\Models\CompetitionParticipantTeam;
use App\Models\CompetitionRegistration;
use App\Models\CompetitionScorePhoto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParticipantJuryPhotoVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_toggle_jury_score_photo_visibility_on_participant_portal(): void
    {
        $admin = PmrUserProvider::createSuperUser();

        $event = CompetitionEvent::create([
            'title' => 'Sua Bhakti Berkarya IV 2026',
            'slug' => 'sbb-iv-photo-toggle',
            'is_active' => true,
            'is_jury_score_photo_visible' => true,
        ]);

        $category = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'name' => 'Pertolongan Pertama',
            'code' => 'LPP-WIRA-PA',
            'level' => 'Wira',
            'gender_category' => 'Putra',
            'scoring_type' => 'standard_time',
            'is_active' => true,
        ]);

        $registration = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'SBB-W87530N',
            'school_name' => 'MAN 4 BOGOR',
            'level' => 'Wira',
            'advisor_name' => 'Rayhan',
            'advisor_email' => 'rayhan@example.com',
            'advisor_phone' => '081234567890',
            'status' => 'verified',
        ]);

        $team = CompetitionParticipantTeam::create([
            'competition_registration_id' => $registration->id,
            'competition_category_id' => $category->id,
            'team_name' => 'MAN 4 BOGOR Regu A',
            'team_label' => 'Regu A',
            'order_number' => 11,
            'is_active' => true,
        ]);

        CompetitionScorePhoto::create([
            'competition_participant_team_id' => $team->id,
            'photo_path' => 'competition_evidences/1/1/bukti_lembar_juri.jpg',
            'caption' => 'Lembar Nilai Fisik',
            'file_size' => '120 KB',
        ]);

        // 1. Modul pengaturan tampil di Dashboard Admin
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Pengaturan Portal Peserta (/peserta): Foto Lembar Nilai Juri')
            ->assertSee('AKTIF (DITAMPILKAN)');

        // 2. Saat AKTIF: tulisan & foto tampil di /peserta dan live-data JSON
        $this->withSession(['participant_registration_id' => $registration->id])
            ->get(route('participant.portal'))
            ->assertOk()
            ->assertSee('Foto Lembar Nilai Juri:')
            ->assertSee('bukti_lembar_juri.jpg');

        $this->withSession(['participant_registration_id' => $registration->id])
            ->getJson(route('participant.live-data'))
            ->assertOk()
            ->assertJsonPath('show_jury_photos', true)
            ->assertJsonCount(1, 'teams.0.photos');

        // 3. Admin menonaktifkan fasilitas Foto Lembar Nilai Juri
        $this->actingAs($admin)
            ->post(route('admin.competition-event.toggle-button', $event->id), [
                'button' => 'jury_score_photo',
                'status' => '0',
            ])
            ->assertRedirect();

        $event->refresh();
        $this->assertFalse($event->isJuryScorePhotoVisible());

        // 4. Saat NONAKTIF: tulisan Foto Lembar Nilai Juri & foto tersembunyi total di HTML dan JSON
        $this->withSession(['participant_registration_id' => $registration->id])
            ->get(route('participant.portal'))
            ->assertOk()
            ->assertDontSee('Foto Lembar Nilai Juri:')
            ->assertDontSee('bukti_lembar_juri.jpg');

        $this->withSession(['participant_registration_id' => $registration->id])
            ->getJson(route('participant.live-data'))
            ->assertOk()
            ->assertJsonPath('show_jury_photos', false)
            ->assertJsonCount(0, 'teams.0.photos');

        // 5. Admin mengaktifkan kembali -> tampil lagi
        $this->actingAs($admin)
            ->post(route('admin.competition-event.toggle-button', $event->id), [
                'button' => 'jury_score_photo',
                'status' => '1',
            ])
            ->assertRedirect();

        $this->withSession(['participant_registration_id' => $registration->id])
            ->get(route('participant.portal'))
            ->assertOk()
            ->assertSee('Foto Lembar Nilai Juri:')
            ->assertSee('bukti_lembar_juri.jpg');
    }
}
