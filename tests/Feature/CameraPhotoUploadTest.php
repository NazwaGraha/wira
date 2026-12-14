<?php

namespace Tests\Feature;

use App\Models\CompetitionCategory;
use App\Models\CompetitionEvent;
use App\Models\CompetitionParticipantTeam;
use App\Models\CompetitionRegistration;
use App\Models\CompetitionScorePhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CameraPhotoUploadTest extends TestCase
{
    use RefreshDatabase;

    private string $samplePngBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private string $sampleJpegBase64 = 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/wAALCAABAAEBAREA/8QAFAABAAAAAAAAAAAAAAAAAAAACf/EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAD8AVN//2Q==';

    /**
     * @return array{admin: User, jury: User, category: CompetitionCategory, team: CompetitionParticipantTeam}
     */
    private function seedCompetitionContext(): array
    {
        $admin = User::create([
            'name' => 'Admin Test',
            'username' => 'admin_cam_test',
            'email' => 'admin_cam@example.com',
            'password' => Hash::make('secret123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $jury = User::create([
            'name' => 'Juri Test',
            'username' => 'juri_cam_test',
            'email' => 'juri_cam@example.com',
            'password' => Hash::make('secret123'),
            'role' => 'jury',
            'is_active' => true,
        ]);

        $event = CompetitionEvent::create([
            'title' => 'Sua Bhakti Berkarya Test',
            'slug' => 'sbb-cam-test',
            'is_active' => true,
        ]);

        $category = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'name' => 'Pertolongan Pertama',
            'code' => 'LPP-MADYA-PA',
            'level' => 'Madya',
            'gender_category' => 'Putra',
            'scoring_type' => 'standard_time',
            'is_active' => true,
        ]);

        $jury->assignedCategories()->attach($category->id);

        $registration = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'REG-CAM-001',
            'school_name' => 'SMPN 1 Ciawi',
            'level' => 'Madya',
            'advisor_name' => 'Pembina Test',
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

    public function test_mobile_jury_can_save_front_and_back_camera_base64_and_file_uploads(): void
    {
        Storage::fake('public');
        ['jury' => $jury, 'team' => $team] = $this->seedCompetitionContext();

        // 1. Kamera Belakang (Base64 JPEG)
        $backRes = $this->actingAs($jury)
            ->postJson(route('jury.upload-photo'), [
                'team_id' => $team->id,
                'image_base64' => $this->sampleJpegBase64,
                'caption' => 'Kamera Belakang HP',
            ]);

        $backRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('photo.caption', 'Kamera Belakang HP');

        $backPhoto = CompetitionScorePhoto::find($backRes->json('photo.id'));
        $this->assertNotNull($backPhoto);
        Storage::disk('public')->assertExists($backPhoto->photo_path);

        // 2. Kamera Depan (Base64 PNG)
        $frontRes = $this->actingAs($jury)
            ->postJson(route('jury.upload-photo'), [
                'team_id' => $team->id,
                'image_base64' => $this->samplePngBase64,
                'caption' => 'Kamera Depan HP',
            ]);

        $frontRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('photo.caption', 'Kamera Depan HP');

        $frontPhoto = CompetitionScorePhoto::find($frontRes->json('photo.id'));
        $this->assertNotNull($frontPhoto);
        Storage::disk('public')->assertExists($frontPhoto->photo_path);

        // 3. Kamera Bawaan HP Jadul (Multipart photo_file)
        $fileRes = $this->actingAs($jury)
            ->postJson(route('jury.upload-photo'), [
                'team_id' => $team->id,
                'photo_file' => UploadedFile::fake()->image('hp_jadul_front.jpg', 640, 480),
                'caption' => 'Kamera Depan HP Jadul',
            ]);

        $fileRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('photo.caption', 'Kamera Depan HP Jadul');

        $filePhoto = CompetitionScorePhoto::find($fileRes->json('photo.id'));
        $this->assertNotNull($filePhoto);
        Storage::disk('public')->assertExists($filePhoto->photo_path);

        // 4. Hapus foto berhasil membersihkan storage & DB
        $deleteRes = $this->actingAs($jury)
            ->deleteJson(url("/juri/foto/{$filePhoto->id}"));

        $deleteRes->assertOk()->assertJsonPath('success', true);
        Storage::disk('public')->assertMissing($filePhoto->photo_path);
        $this->assertDatabaseMissing('competition_score_photos', ['id' => $filePhoto->id]);
    }

    public function test_desktop_admin_can_save_front_and_back_camera_base64_and_file_uploads(): void
    {
        Storage::fake('public');
        ['admin' => $admin, 'team' => $team] = $this->seedCompetitionContext();

        // 1. Kamera Belakang (Base64 JPEG)
        $backRes = $this->actingAs($admin)
            ->postJson(route('admin.competition-scores.upload-photo'), [
                'team_id' => $team->id,
                'image_base64' => $this->sampleJpegBase64,
                'caption' => 'Lembar Nilai Fisik - Kamera Belakang',
            ]);

        $backRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('photo.caption', 'Lembar Nilai Fisik - Kamera Belakang');

        $backPhoto = CompetitionScorePhoto::find($backRes->json('photo.id'));
        $this->assertNotNull($backPhoto);
        Storage::disk('public')->assertExists($backPhoto->photo_path);

        // 2. Kamera Depan (Base64 PNG)
        $frontRes = $this->actingAs($admin)
            ->postJson(route('admin.competition-scores.upload-photo'), [
                'team_id' => $team->id,
                'image_base64' => $this->samplePngBase64,
                'caption' => 'Foto Kamera Depan',
            ]);

        $frontRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('photo.caption', 'Foto Kamera Depan');

        $frontPhoto = CompetitionScorePhoto::find($frontRes->json('photo.id'));
        $this->assertNotNull($frontPhoto);
        Storage::disk('public')->assertExists($frontPhoto->photo_path);

        // 3. Upload File (Galeri / Kamera Bawaan)
        $fileRes = $this->actingAs($admin)
            ->postJson(route('admin.competition-scores.upload-photo'), [
                'team_id' => $team->id,
                'photo_file' => UploadedFile::fake()->image('scan_grid.jpg', 800, 600),
                'caption' => 'Scan Lembar Nilai',
            ]);

        $fileRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('photo.is_pdf', false);

        $filePhoto = CompetitionScorePhoto::find($fileRes->json('photo.id'));
        $this->assertNotNull($filePhoto);
        Storage::disk('public')->assertExists($filePhoto->photo_path);

        // 4. Hapus foto berhasil membersihkan storage & DB
        $deleteRes = $this->actingAs($admin)
            ->deleteJson(url("/admin/competition-scores/photo/{$filePhoto->id}"));

        $deleteRes->assertOk()->assertJsonPath('success', true);
        Storage::disk('public')->assertMissing($filePhoto->photo_path);
        $this->assertDatabaseMissing('competition_score_photos', ['id' => $filePhoto->id]);
    }

    public function test_invalid_camera_base64_returns_422_without_creating_broken_record(): void
    {
        Storage::fake('public');
        ['admin' => $admin, 'jury' => $jury, 'team' => $team] = $this->seedCompetitionContext();

        $this->actingAs($jury)
            ->postJson(route('jury.upload-photo'), [
                'team_id' => $team->id,
                'image_base64' => 'not-a-valid-base64-image',
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->actingAs($admin)
            ->postJson(route('admin.competition-scores.upload-photo'), [
                'team_id' => $team->id,
                'image_base64' => 'not-a-valid-base64-image',
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertDatabaseCount('competition_score_photos', 0);
    }
}
