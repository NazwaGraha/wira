<?php

namespace Tests\Feature;

use App\Models\CompetitionCategory;
use App\Models\CompetitionEvent;
use App\Models\CompetitionParticipantTeam;
use App\Models\CompetitionRegistration;
use App\Models\CompetitionScore;
use App\Models\CompetitionScorePhoto;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class JuryPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function createEventAndCategories(): array
    {
        $event = CompetitionEvent::create([
            'title' => 'Sua Bhakti Berkarya IV 2026',
            'slug' => 'sbb-iv-2026',
            'is_active' => true,
        ]);

        $catTanduMula = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'code' => 'LKTR-Mula',
            'name' => 'Ketangkasan Tandu Reguler',
            'level' => 'Mula',
            'gender_category' => 'Umum',
            'scoring_type' => 'time_and_penalty',
            'order_position' => 1,
            'is_active' => true,
        ]);

        $catTanduMadya = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'code' => 'LKTR-Madya-PA',
            'name' => 'Ketangkasan Tandu Reguler',
            'level' => 'Madya',
            'gender_category' => 'Putra',
            'scoring_type' => 'time_and_penalty',
            'order_position' => 2,
            'is_active' => true,
        ]);

        $catOlimpiade = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'code' => 'OK-Wira',
            'name' => 'Olimpiade Kepalangmerahan',
            'level' => 'Wira',
            'gender_category' => 'Umum',
            'scoring_type' => 'numeric_score',
            'order_position' => 3,
            'is_active' => true,
        ]);

        return [$event, $catTanduMula, $catTanduMadya, $catOlimpiade];
    }

    public function test_admin_can_create_jury_and_map_categories(): void
    {
        [$event, $catTanduMula, $catTanduMadya, $catOlimpiade] = $this->createEventAndCategories();

        // Login sebagai admin
        $this->post('/admin/login', [
            'login_id' => 'admin',
            'password' => 'pmrwirasmanic',
        ]);

        $response = $this->post('/admin/competition-juries', [
            'name' => 'Kak Hendra Kusuma',
            'username' => 'juri_tandu1',
            'password' => '123456',
            'phone' => '081234567890',
            'category_ids' => [$catTanduMula->id, $catTanduMadya->id],
        ]);

        $response->assertRedirect('/admin/competition-juries');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'name' => 'Kak Hendra Kusuma',
            'username' => 'juri_tandu1',
            'role' => 'jury',
            'phone' => '081234567890',
        ]);

        $jury = User::where('username', 'juri_tandu1')->first();
        $this->assertNotNull($jury);
        $this->assertTrue(Hash::check('123456', $jury->password));
        $this->assertCount(2, $jury->assignedCategories);
        $this->assertTrue($jury->assignedCategories->contains('id', $catTanduMula->id));
        $this->assertTrue($jury->assignedCategories->contains('id', $catTanduMadya->id));
        $this->assertFalse($jury->assignedCategories->contains('id', $catOlimpiade->id));
    }

    public function test_admin_can_update_jury_without_duplicate_username_error(): void
    {
        [$event, $catTanduMula, $catTanduMadya, $catOlimpiade] = $this->createEventAndCategories();

        $jury = User::create([
            'name' => 'Kak Hendra Kusuma',
            'username' => 'juri_tandu1',
            'email' => 'juri_tandu1@juri.pmr',
            'password' => Hash::make('123456'),
            'role' => 'jury',
            'phone' => '081234567890',
            'must_change_password' => false,
        ]);
        $jury->assignedCategories()->sync([$catTanduMula->id]);

        // Login sebagai admin
        $this->post('/admin/login', [
            'login_id' => 'admin',
            'password' => 'pmrwirasmanic',
        ]);

        // Update juri dengan username YANG SAMA persis
        $response = $this->put("/admin/competition-juries/{$jury->id}", [
            'name' => 'Kak Hendra Kusuma (Updated)',
            'username' => 'juri_tandu1', // username sama
            'phone' => '089999999999',
            'category_ids' => [$catTanduMula->id, $catOlimpiade->id],
        ]);

        $response->assertRedirect('/admin/competition-juries');
        $response->assertSessionHas('success');
        $response->assertSessionDoesntHaveErrors();

        $jury->refresh();
        $this->assertEquals('Kak Hendra Kusuma (Updated)', $jury->name);
        $this->assertEquals('juri_tandu1', $jury->username);
        $this->assertEquals('089999999999', $jury->phone);
        $this->assertCount(2, $jury->assignedCategories);
        $this->assertTrue($jury->assignedCategories->contains('id', $catOlimpiade->id));
    }

    public function test_jury_can_login_via_jury_portal(): void
    {
        [$event, $catTanduMula] = $this->createEventAndCategories();

        $jury = User::create([
            'name' => 'Kak Hendra Kusuma',
            'username' => 'juri_tandu1',
            'email' => 'juri_tandu1@juri.pmr',
            'password' => Hash::make('123456'),
            'role' => 'jury',
            'must_change_password' => false,
        ]);
        $jury->assignedCategories()->attach($catTanduMula->id);

        // Akses halaman login juri
        $loginPage = $this->get('/juri/login');
        $loginPage->assertOk();
        $loginPage->assertSee('Portal Khusus Juri');

        // Submit login
        $response = $this->post('/juri/login', [
            'username' => 'JURI_TANDU1',
            'password' => '123456',
        ]);

        $response->assertRedirect('/juri/dashboard');
        $this->assertAuthenticated();
        $this->assertTrue(auth()->user()->is($jury));
    }

    public function test_jury_session_is_not_hijacked_by_member_with_same_id(): void
    {
        [$event, $catTanduMula] = $this->createEventAndCategories();

        $member = Member::factory()->create(['name' => 'Anggota Bentrok ID']);

        $jury = User::create([
            'name' => 'Kak Hendra Kusuma',
            'username' => 'juri_tandu1',
            'email' => 'juri_tandu1@juri.pmr',
            'password' => Hash::make('123456'),
            'role' => 'jury',
            'must_change_password' => false,
        ]);
        $jury->assignedCategories()->attach($catTanduMula->id);
        $this->assertSame($member->id, $jury->id);

        $this->post('/juri/login', [
            'username' => 'juri_tandu1',
            'password' => '123456',
        ])->assertRedirect('/juri/dashboard');

        $this->app['auth']->forgetGuards();

        $dashboard = $this->get('/juri/dashboard');
        $dashboard->assertOk();
        $dashboard->assertSee('Kak Hendra Kusuma');
        $dashboard->assertDontSee('Anggota Bentrok ID');
        $this->assertTrue(auth()->user()->is($jury));
    }

    public function test_jury_must_change_password_on_first_login_and_then_can_login_with_new_password(): void
    {
        [$event, $catTanduMula] = $this->createEventAndCategories();

        $jury = User::create([
            'name' => 'Kak Hendra Kusuma',
            'username' => 'juri_tandu1',
            'email' => 'juri_tandu1@juri.pmr',
            'password' => Hash::make('123456'),
            'role' => 'jury',
            'must_change_password' => true,
        ]);
        $jury->assignedCategories()->attach($catTanduMula->id);

        // 1. Submit login pertama kali dengan password lama
        $response = $this->post('/juri/login', [
            'username' => 'juri_tandu1',
            'password' => '123456',
        ]);

        // Juri diarahkan ke halaman wajib ubah password
        $response->assertRedirect(route('jury.first-password-change'));
        $this->assertGuest();
        $this->assertEquals($jury->id, session('jury_password_change_user_id'));

        // 2. Buka form ganti password pertama
        $formPage = $this->get(route('jury.first-password-change'));
        $formPage->assertOk();
        $formPage->assertSee('Buat Kata Sandi / PIN Baru');
        $formPage->assertSee('Kak Hendra Kusuma');

        // 3. Submit ganti password baru (misal: 'pin9999')
        $changeResponse = $this->post(route('jury.first-password-change.submit'), [
            'password' => 'pin9999',
            'password_confirmation' => 'pin9999',
        ]);

        // Diarahkan kembali ke halaman login juri dengan pesan sukses
        $changeResponse->assertRedirect(route('jury.login'));
        $changeResponse->assertSessionHas('success');

        // Verifikasi database: must_change_password menjadi false dan password terupdate
        $jury->refresh();
        $this->assertFalse($jury->must_change_password);
        $this->assertTrue(Hash::check('pin9999', $jury->password));

        // 4. Juri login kembali menggunakan username dan password baru
        $secondLogin = $this->post('/juri/login', [
            'username' => 'juri_tandu1',
            'password' => 'pin9999',
        ]);

        $secondLogin->assertRedirect('/juri/dashboard');
        $this->assertAuthenticated();
        $this->assertTrue(auth()->user()->is($jury));
    }

    public function test_jury_dashboard_only_shows_assigned_categories(): void
    {
        [$event, $catTanduMula, $catTanduMadya, $catOlimpiade] = $this->createEventAndCategories();

        $jury = User::create([
            'name' => 'Kak Hendra Kusuma',
            'username' => 'juri_tandu1',
            'email' => 'juri_tandu1@juri.pmr',
            'password' => Hash::make('123456'),
            'role' => 'jury',
        ]);
        $jury->assignedCategories()->sync([$catTanduMula->id, $catTanduMadya->id]);

        $this->actingAs($jury);

        $response = $this->get('/juri/dashboard');
        $response->assertOk();
        $response->assertSee('Kak Hendra Kusuma');
        $response->assertSee('Ketangkasan Tandu Reguler');
        $response->assertSee('LKTR-Mula');
        $response->assertSee('LKTR-Madya-PA');
        // Kategori Olimpiade Wira tidak ditugaskan, jadi tidak boleh muncul
        $response->assertDontSee('OK-Wira');
    }

    public function test_jury_cannot_access_unassigned_category(): void
    {
        [$event, $catTanduMula, $catTanduMadya, $catOlimpiade] = $this->createEventAndCategories();

        $jury = User::create([
            'name' => 'Kak Hendra Kusuma',
            'username' => 'juri_tandu1',
            'email' => 'juri_tandu1@juri.pmr',
            'password' => Hash::make('123456'),
            'role' => 'jury',
        ]);
        // Hanya ditugaskan ke Tandu Mula
        $jury->assignedCategories()->attach($catTanduMula->id);

        $this->actingAs($jury);

        // Akses kategori yang tidak ditugaskan harus ditolak 403
        $response = $this->get("/juri/kategori/{$catOlimpiade->id}");
        $response->assertStatus(403);

        $registration = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'REG-UNASSIGNED',
            'school_name' => 'SMA Olimpiade',
            'level' => 'Wira',
            'status' => 'verified',
            'advisor_name' => 'Pembina',
            'advisor_phone' => '08123456789',
        ]);

        $team = CompetitionParticipantTeam::create([
            'competition_registration_id' => $registration->id,
            'competition_category_id' => $catOlimpiade->id,
            'order_number' => 'O-01',
            'team_name' => 'Regu Olimpiade',
            'is_active' => true,
        ]);

        $this->post("/juri/kategori/{$catOlimpiade->id}/regu/{$team->id}/simpan", [
            'final_score' => 80,
        ])->assertForbidden();

        $this->assertDatabaseMissing('competition_jury_scores', [
            'competition_participant_team_id' => $team->id,
            'jury_user_id' => $jury->id,
        ]);
    }

    public function test_non_jury_account_cannot_access_jury_portal(): void
    {
        $member = Member::factory()->create();

        $this->actingAs($member)
            ->get('/juri/dashboard')
            ->assertForbidden();
    }

    public function test_jury_scoring_form_displays_team_and_camera_buttons(): void
    {
        [$event, $catTanduMula] = $this->createEventAndCategories();

        $reg = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'REG-001',
            'school_name' => 'SMPN 1 CIAWI',
            'level' => 'Mula',
            'status' => 'verified',
            'advisor_name' => 'Pembina A',
            'advisor_phone' => '08123456789',
        ]);

        $team = CompetitionParticipantTeam::create([
            'competition_registration_id' => $reg->id,
            'competition_category_id' => $catTanduMula->id,
            'order_number' => 'A-01',
            'team_name' => 'Regu A',
            'team_label' => 'A',
            'members_list' => [
                ['name' => 'Fajar Pratama'],
                ['name' => 'Dimas Anggara'],
            ],
            'is_active' => true,
        ]);

        $jury = User::create([
            'name' => 'Kak Hendra Kusuma',
            'username' => 'juri_tandu1',
            'email' => 'juri_tandu1@juri.pmr',
            'password' => Hash::make('123456'),
            'role' => 'jury',
        ]);
        $jury->assignedCategories()->attach($catTanduMula->id);

        $this->actingAs($jury);

        $response = $this->get("/juri/kategori/{$catTanduMula->id}");
        $response->assertOk();
        $response->assertSee('SMPN 1 CIAWI');
        $response->assertSee('A-01');
        $response->assertSee('Buka Kamera');
        $response->assertSee('Pilih Galeri');
        $response->assertSee('I. KETEPATAN');
        $response->assertSee('II. KEKUATAN');
    }

    public function test_jury_can_upload_photo_via_base64_from_camera(): void
    {
        [$event, $catTanduMula] = $this->createEventAndCategories();

        $reg = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'REG-002',
            'school_name' => 'SDN Ciawi 01',
            'level' => 'Mula',
            'status' => 'verified',
            'advisor_name' => 'Pembina B',
            'advisor_phone' => '08123456789',
        ]);

        $team = CompetitionParticipantTeam::create([
            'competition_registration_id' => $reg->id,
            'competition_category_id' => $catTanduMula->id,
            'order_number' => 'A-02',
            'team_name' => 'Regu Putra',
            'team_label' => 'A',
            'is_active' => true,
        ]);

        $jury = User::create([
            'name' => 'Kak Hendra Kusuma',
            'username' => 'juri_tandu1',
            'email' => 'juri_tandu1@juri.pmr',
            'password' => Hash::make('123456'),
            'role' => 'jury',
        ]);
        $jury->assignedCategories()->attach($catTanduMula->id);

        $this->actingAs($jury);

        // 1x1 transparent pixel GIF/PNG as base64
        $fakeBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        $response = $this->postJson('/juri/upload-foto', [
            'team_id' => $team->id,
            'image_base64' => $fakeBase64,
            'caption' => 'Foto Hasil Simpul Tandu',
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'message' => 'Foto berhasil disimpan sebagai dokumentasi.',
        ]);

        $photo = CompetitionScorePhoto::where('competition_participant_team_id', $team->id)
            ->where('caption', 'Foto Hasil Simpul Tandu')
            ->firstOrFail();
        $this->assertDatabaseHas('competition_score_photos', [
            'id' => $photo->id,
            'competition_participant_team_id' => $team->id,
            'caption' => 'Foto Hasil Simpul Tandu',
        ]);
        Storage::disk('public')->assertExists($photo->photo_path);
    }

    public function test_jury_can_save_score_and_advance(): void
    {
        [$event, $catTanduMula] = $this->createEventAndCategories();

        $reg = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'REG-003',
            'school_name' => 'SDN Harapan 01',
            'level' => 'Mula',
            'status' => 'verified',
            'advisor_name' => 'Pembina C',
            'advisor_phone' => '08123456789',
        ]);

        $teamA = CompetitionParticipantTeam::create([
            'competition_registration_id' => $reg->id,
            'competition_category_id' => $catTanduMula->id,
            'order_number' => 'A-01',
            'team_name' => 'Regu A',
            'is_active' => true,
        ]);

        $teamB = CompetitionParticipantTeam::create([
            'competition_registration_id' => $reg->id,
            'competition_category_id' => $catTanduMula->id,
            'order_number' => 'A-02',
            'team_name' => 'Regu B',
            'is_active' => true,
        ]);

        $jury = User::create([
            'name' => 'Kak Hendra Kusuma',
            'username' => 'juri_tandu1',
            'email' => 'juri_tandu1@juri.pmr',
            'password' => Hash::make('123456'),
            'role' => 'jury',
        ]);
        $jury->assignedCategories()->attach($catTanduMula->id);

        $this->actingAs($jury);

        $response = $this->post("/juri/kategori/{$catTanduMula->id}/regu/{$teamA->id}/simpan", [
            'final_score' => 88.5,
            'minutes' => 3,
            'seconds' => 45,
            'notes' => 'Tandu kuat dan simpul rapi',
        ]);

        // Harus redirect ke regu berikutnya (Team B)
        $response->assertRedirect(route('jury.scoring', ['category' => $catTanduMula->id, 'team_id' => $teamB->id]));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('competition_scores', [
            'competition_category_id' => $catTanduMula->id,
            'competition_participant_team_id' => $teamA->id,
            'jury_user_id' => $jury->id,
            'final_score' => 88.50,
            'time_recorded' => '03:45',
            'notes' => 'Tandu kuat dan simpul rapi',
        ]);

        $this->assertDatabaseHas('competition_jury_scores', [
            'competition_category_id' => $catTanduMula->id,
            'competition_participant_team_id' => $teamA->id,
            'jury_user_id' => $jury->id,
            'round_name' => 'Utama',
            'final_score' => 88.50,
            'notes' => 'Tandu kuat dan simpul rapi',
        ]);
    }

    public function test_jury_can_save_lkct_practice_score_and_manual_time_without_javascript_sync(): void
    {
        [$event] = $this->createEventAndCategories();
        $category = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'code' => 'LKCT-MULA',
            'name' => 'Ketangkasan Cuci Tangan',
            'level' => 'Mula',
            'gender_category' => 'Umum',
            'scoring_type' => 'standard_time',
            'order_position' => 5,
            'is_active' => true,
        ]);
        $registration = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'REG-LKCT-SAVE',
            'school_name' => 'SDN Cuci Tangan',
            'level' => 'Mula',
            'status' => 'verified',
            'advisor_name' => 'Pembina LKCT',
            'advisor_phone' => '08123456789',
        ]);
        $team = CompetitionParticipantTeam::create([
            'competition_registration_id' => $registration->id,
            'competition_category_id' => $category->id,
            'order_number' => 'C-01',
            'team_name' => 'Regu Cuci Tangan',
            'is_active' => true,
        ]);
        $nextTeam = CompetitionParticipantTeam::create([
            'competition_registration_id' => $registration->id,
            'competition_category_id' => $category->id,
            'order_number' => 'C-02',
            'team_name' => 'Regu Cuci Tangan Berikutnya',
            'is_active' => true,
        ]);
        $jury = User::create([
            'name' => 'Juri LKCT',
            'username' => 'juri_lkct',
            'email' => 'juri_lkct@juri.pmr',
            'password' => Hash::make('123456'),
            'role' => 'jury',
        ]);
        $jury->assignedCategories()->attach($category->id);

        $this->actingAs($jury);

        $this->get(route('jury.scoring', ['category' => $category->id, 'team_id' => $team->id]))
            ->assertOk()
            ->assertSee('Nilai / Poin')
            ->assertDontSee('value="85.0"', false)
            ->assertSee('value="0"', false)
            ->assertSee('name="fallback_score"', false)
            ->assertSee('name="manual_minutes"', false)
            ->assertSee('name="manual_seconds"', false)
            ->assertSee('novalidate', false)
            ->assertDontSee('Nilai Praktik (0 - 100)');

        $this->from(route('jury.scoring', ['category' => $category->id, 'team_id' => $team->id]))
            ->followingRedirects()
            ->post(route('jury.save-score', ['category' => $category->id, 'team' => $team->id]), [
                'fallback_score' => 83.5,
                'manual_minutes' => 2,
                'manual_seconds' => 60,
            ])
            ->assertOk()
            ->assertSee('Nilai belum tersimpan. Periksa kembali input berikut:')
            ->assertSee('value="83.5"', false)
            ->assertSee('value="2"', false)
            ->assertSee('value="60"', false);

        $this->assertDatabaseMissing('competition_jury_scores', [
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $team->id,
            'jury_user_id' => $jury->id,
        ]);

        $this->postJson(route('jury.save-score', ['category' => $category->id, 'team' => $team->id]), [
            'fallback_score' => 83.5,
            'manual_minutes' => 2,
            'manual_seconds' => 35,
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('next_team_id', $nextTeam->id)
            ->assertJsonPath('next_url', route('jury.scoring', ['category' => $category->id, 'team_id' => $nextTeam->id]));

        $this->assertDatabaseHas('competition_jury_scores', [
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $team->id,
            'jury_user_id' => $jury->id,
            'final_score' => 83.5,
            'time_recorded' => '02:35',
        ]);
        $this->assertDatabaseHas('competition_scores', [
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $team->id,
            'final_score' => 83.5,
            'time_recorded' => '02:35',
        ]);

        $this->get(route('jury.scoring', ['category' => $category->id, 'team_id' => $nextTeam->id]))
            ->assertOk()
            ->assertSee('Regu Cuci Tangan Berikutnya')
            ->assertDontSee('value="85.0"', false);
    }

    public function test_jury_can_save_every_supported_grid_score(): void
    {
        [$event] = $this->createEventAndCategories();

        $categories = [
            CompetitionCategory::create([
                'competition_event_id' => $event->id,
                'code' => 'LKTR-GRID',
                'name' => 'Ketangkasan Tandu Reguler',
                'level' => 'Mula',
                'gender_category' => 'Umum',
                'scoring_type' => 'time_and_penalty',
                'order_position' => 10,
                'is_active' => true,
            ]),
            CompetitionCategory::create([
                'competition_event_id' => $event->id,
                'code' => 'PRS-GRID',
                'name' => 'Pendidikan Remaja Sebaya',
                'level' => 'Madya',
                'gender_category' => 'Umum',
                'scoring_type' => 'numeric_score',
                'order_position' => 11,
                'is_active' => true,
            ]),
            CompetitionCategory::create([
                'competition_event_id' => $event->id,
                'code' => 'MEWARNAI-GRID',
                'name' => 'Lomba Mewarnai',
                'level' => 'Mula',
                'gender_category' => 'Umum',
                'scoring_type' => 'numeric_score',
                'order_position' => 12,
                'is_active' => true,
            ]),
            CompetitionCategory::create([
                'competition_event_id' => $event->id,
                'code' => 'PP-GRID',
                'name' => 'Pertolongan Pertama',
                'level' => 'Madya',
                'gender_category' => 'Umum',
                'scoring_type' => 'numeric_score',
                'order_position' => 13,
                'is_active' => true,
            ]),
            CompetitionCategory::create([
                'competition_event_id' => $event->id,
                'code' => 'GENERAL-GRID',
                'name' => 'Lomba Umum',
                'level' => 'Madya',
                'gender_category' => 'Umum',
                'scoring_type' => 'numeric_score',
                'order_position' => 14,
                'is_active' => true,
            ]),
        ];

        $jury = User::create([
            'name' => 'Juri Semua Grid',
            'username' => 'juri_semua_grid',
            'email' => 'juri_semua_grid@juri.pmr',
            'password' => Hash::make('123456'),
            'role' => 'jury',
        ]);
        $jury->assignedCategories()->sync(collect($categories)->pluck('id'));

        $payloads = [
            [
                'final_score' => 0,
                'minutes' => 1,
                'seconds' => 30,
                'rubric' => ['ketepatan_1' => 43, 'kekuatan_1' => 133],
                'expected_score' => 431,
            ],
            [
                'final_score' => 0,
                'rubric' => ['prs_1' => 100, 'prs_2' => 80],
                'expected_score' => 180,
            ],
            [
                'final_score' => 0,
                'rubric' => ['criteria_1' => 40, 'criteria_2' => 36, 'criteria_3' => 18],
                'manual_minutes' => '00',
                'manual_seconds' => '01',
                'expected_time' => '00:01',
                'expected_score' => 94,
            ],
            [
                'final_score' => 0,
                'rubric' => ['1_a' => 10, '2_a' => 5],
                'subtotals' => ['1' => 10, '2' => 5],
                'expected_score' => 15,
            ],
            [
                'final_score' => 82.5,
                'expected_score' => 82.5,
            ],
        ];

        $this->actingAs($jury);

        foreach ($categories as $index => $category) {
            $registration = CompetitionRegistration::create([
                'competition_event_id' => $event->id,
                'registration_code' => 'REG-GRID-'.$index,
                'school_name' => 'SMP Grid '.$index,
                'level' => $category->level,
                'status' => 'verified',
                'advisor_name' => 'Pembina Grid',
                'advisor_phone' => '08123456789',
            ]);
            $team = CompetitionParticipantTeam::create([
                'competition_registration_id' => $registration->id,
                'competition_category_id' => $category->id,
                'order_number' => 'G-'.($index + 1),
                'team_name' => 'Regu Grid '.$index,
                'is_active' => true,
            ]);
            $payload = $payloads[$index];
            $expectedScore = $payload['expected_score'];
            $expectedTime = $payload['expected_time'] ?? null;
            unset($payload['expected_score']);
            unset($payload['expected_time']);

            if ($category->code === 'MEWARNAI-GRID') {
                CompetitionParticipantTeam::create([
                    'competition_registration_id' => $registration->id,
                    'competition_category_id' => $category->id,
                    'order_number' => 'A-002',
                    'team_name' => 'Regu Grid Berikutnya',
                    'is_active' => true,
                ]);

                $this->get(route('jury.scoring', ['category' => $category->id, 'team_id' => $team->id]))
                    ->assertOk()
                    ->assertSee('type="number" name="rubric[criteria_1]"', false)
                    ->assertSee('name="manual_minutes"', false)
                    ->assertSee('name="manual_seconds"', false)
                    ->assertSee('grid-cols-6 sm:grid-cols-8 md:grid-cols-10 lg:grid-cols-12', false)
                    ->assertSee('font-mono text-sm font-black leading-tight', false)
                    ->assertSee('A-002');

                $this->from(route('jury.scoring', ['category' => $category->id, 'team_id' => $team->id]))
                    ->followingRedirects()
                    ->post(route('jury.save-score', ['category' => $category->id, 'team' => $team->id]), [
                        'final_score' => 0,
                        'rubric' => ['criteria_1' => 41, 'criteria_2' => 36, 'criteria_3' => 18],
                        'manual_minutes' => 1,
                        'manual_seconds' => 20,
                    ])
                    ->assertOk()
                    ->assertSee('Nilai belum tersimpan. Periksa kembali input berikut:');

                $this->assertDatabaseMissing('competition_jury_scores', [
                    'competition_category_id' => $category->id,
                    'competition_participant_team_id' => $team->id,
                    'jury_user_id' => $jury->id,
                ]);
            }

            $this->post("/juri/kategori/{$category->id}/regu/{$team->id}/simpan", $payload)
                ->assertRedirect(route('jury.scoring', ['category' => $category->id, 'team_id' => $team->id]));

            $this->assertDatabaseHas('competition_jury_scores', [
                'competition_category_id' => $category->id,
                'competition_participant_team_id' => $team->id,
                'jury_user_id' => $jury->id,
                'final_score' => $expectedScore,
                ...($expectedTime !== null ? ['time_recorded' => $expectedTime] : []),
            ]);
        }
    }

    public function test_each_jury_score_is_saved_separately_and_official_result_uses_average(): void
    {
        [$event, $category] = $this->createEventAndCategories();

        $registration = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'REG-MULTI-JURY',
            'school_name' => 'SMP Garuda',
            'level' => 'Mula',
            'status' => 'verified',
            'advisor_name' => 'Pembina Garuda',
            'advisor_phone' => '08123456789',
        ]);

        $team = CompetitionParticipantTeam::create([
            'competition_registration_id' => $registration->id,
            'competition_category_id' => $category->id,
            'order_number' => 'A-01',
            'team_name' => 'Regu Garuda',
            'is_active' => true,
        ]);

        $firstJury = User::create([
            'name' => 'Juri Pertama',
            'username' => 'juri_pertama',
            'email' => 'juri_pertama@juri.pmr',
            'password' => Hash::make('123456'),
            'role' => 'jury',
        ]);
        $secondJury = User::create([
            'name' => 'Juri Kedua',
            'username' => 'juri_kedua',
            'email' => 'juri_kedua@juri.pmr',
            'password' => Hash::make('123456'),
            'role' => 'jury',
        ]);
        $firstJury->assignedCategories()->attach($category->id);
        $secondJury->assignedCategories()->attach($category->id);

        $this->actingAs($firstJury)
            ->post("/juri/kategori/{$category->id}/regu/{$team->id}/simpan", [
                'final_score' => 80,
                'notes' => 'Penilaian pertama',
            ])
            ->assertRedirect(route('jury.scoring', ['category' => $category->id, 'team_id' => $team->id]));

        $provisionalScore = CompetitionScore::where('competition_category_id', $category->id)
            ->where('competition_participant_team_id', $team->id)
            ->firstOrFail();
        $this->assertSame(1, $provisionalScore->score_details['jury_submission_count']);
        $this->assertSame(2, $provisionalScore->score_details['jury_assigned_count']);
        $this->assertSame(1, $provisionalScore->rank);
        $this->assertCount(1, $category->fresh()->getWinners());

        $this->actingAs($secondJury)
            ->get('/juri/dashboard')
            ->assertOk()
            ->assertSee('0 / 1 Selesai');

        $this->actingAs($secondJury)
            ->post("/juri/kategori/{$category->id}/regu/{$team->id}/simpan", [
                'final_score' => 100,
                'notes' => 'Penilaian kedua',
            ])
            ->assertRedirect(route('jury.scoring', ['category' => $category->id, 'team_id' => $team->id]));

        $this->get('/juri/dashboard')
            ->assertOk()
            ->assertSee('1 / 1 Selesai');

        $this->actingAs($firstJury)
            ->post("/juri/kategori/{$category->id}/regu/{$team->id}/simpan", [
                'final_score' => 60,
                'notes' => 'Penilaian pertama diperbarui',
            ])
            ->assertRedirect(route('jury.scoring', ['category' => $category->id, 'team_id' => $team->id]));

        $this->assertDatabaseCount('competition_jury_scores', 2);
        $this->assertDatabaseHas('competition_jury_scores', [
            'competition_participant_team_id' => $team->id,
            'jury_user_id' => $firstJury->id,
            'final_score' => 60,
            'notes' => 'Penilaian pertama diperbarui',
        ]);
        $this->assertDatabaseHas('competition_jury_scores', [
            'competition_participant_team_id' => $team->id,
            'jury_user_id' => $secondJury->id,
            'final_score' => 100,
            'notes' => 'Penilaian kedua',
        ]);

        $officialScore = CompetitionScore::where('competition_category_id', $category->id)
            ->where('competition_participant_team_id', $team->id)
            ->where('round_name', 'Utama')
            ->firstOrFail();

        $this->assertSame('80.00', $officialScore->final_score);
        $this->assertSame(1, $officialScore->rank);
        $this->assertNull($officialScore->jury_user_id);
        $this->assertSame(2, $officialScore->score_details['jury_submission_count']);
        $this->assertSame(2, $officialScore->score_details['jury_assigned_count']);
        $this->assertCount(1, $category->fresh()->getWinners());

        $this->actingAs($firstJury)
            ->get(route('jury.scoring', ['category' => $category->id, 'team_id' => $team->id]))
            ->assertOk()
            ->assertSee('Penilaian pertama diperbarui')
            ->assertDontSee('Penilaian kedua');
    }

    public function test_jury_can_save_scores_for_multiple_assigned_categories(): void
    {
        [$event, $firstCategory, $secondCategory] = $this->createEventAndCategories();

        $firstRegistration = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'REG-MULTI-CAT-1',
            'school_name' => 'SMP Garuda',
            'level' => 'Mula',
            'status' => 'verified',
            'advisor_name' => 'Pembina Garuda',
            'advisor_phone' => '08123456789',
        ]);
        $secondRegistration = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'REG-MULTI-CAT-2',
            'school_name' => 'SMA Rajawali',
            'level' => 'Wira',
            'status' => 'verified',
            'advisor_name' => 'Pembina Rajawali',
            'advisor_phone' => '08123456780',
        ]);

        $firstTeam = CompetitionParticipantTeam::create([
            'competition_registration_id' => $firstRegistration->id,
            'competition_category_id' => $firstCategory->id,
            'order_number' => 'A-01',
            'team_name' => 'Regu Garuda',
            'is_active' => true,
        ]);
        $secondTeam = CompetitionParticipantTeam::create([
            'competition_registration_id' => $secondRegistration->id,
            'competition_category_id' => $secondCategory->id,
            'order_number' => 'B-01',
            'team_name' => 'Regu Rajawali',
            'is_active' => true,
        ]);

        $jury = User::create([
            'name' => 'Juri Multi Lomba',
            'username' => 'juri_multi_lomba',
            'email' => 'juri_multi_lomba@juri.pmr',
            'password' => Hash::make('123456'),
            'role' => 'jury',
        ]);
        $jury->assignedCategories()->sync([$firstCategory->id, $secondCategory->id]);

        $this->actingAs($jury)
            ->post("/juri/kategori/{$firstCategory->id}/regu/{$firstTeam->id}/simpan", [
                'final_score' => 85,
            ])
            ->assertRedirect(route('jury.scoring', ['category' => $firstCategory->id, 'team_id' => $firstTeam->id]));

        $this->post("/juri/kategori/{$secondCategory->id}/regu/{$secondTeam->id}/simpan", [
            'final_score' => 92,
        ])->assertRedirect(route('jury.scoring', ['category' => $secondCategory->id, 'team_id' => $secondTeam->id]));

        $this->assertDatabaseCount('competition_jury_scores', 2);
        $this->assertDatabaseHas('competition_jury_scores', [
            'competition_category_id' => $firstCategory->id,
            'competition_participant_team_id' => $firstTeam->id,
            'jury_user_id' => $jury->id,
            'final_score' => 85,
        ]);
        $this->assertDatabaseHas('competition_jury_scores', [
            'competition_category_id' => $secondCategory->id,
            'competition_participant_team_id' => $secondTeam->id,
            'jury_user_id' => $jury->id,
            'final_score' => 92,
        ]);
        $this->assertDatabaseHas('competition_scores', [
            'competition_category_id' => $firstCategory->id,
            'competition_participant_team_id' => $firstTeam->id,
            'rank' => 1,
        ]);
        $this->assertDatabaseHas('competition_scores', [
            'competition_category_id' => $secondCategory->id,
            'competition_participant_team_id' => $secondTeam->id,
            'rank' => 1,
        ]);
    }

    public function test_jury_score_for_code_identified_olympiad_is_calculated_and_saved(): void
    {
        [$event] = $this->createEventAndCategories();

        $category = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'code' => 'OLIM-Wira',
            'name' => 'Cerdas Cermat Kepalangmerahan',
            'level' => 'Wira',
            'gender_category' => 'Umum',
            'scoring_type' => 'numeric_score',
            'order_position' => 4,
            'is_active' => true,
        ]);

        $registration = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'REG-OLIM-001',
            'school_name' => 'SMA Harapan',
            'level' => 'Wira',
            'status' => 'verified',
            'advisor_name' => 'Pembina Olimpiade',
            'advisor_phone' => '08123456789',
        ]);

        $team = CompetitionParticipantTeam::create([
            'competition_registration_id' => $registration->id,
            'competition_category_id' => $category->id,
            'order_number' => 'A-01',
            'team_name' => 'Regu Olimpiade',
            'is_active' => true,
        ]);

        $jury = User::create([
            'name' => 'Juri Olimpiade',
            'username' => 'juri_olim',
            'email' => 'juri_olim@juri.pmr',
            'password' => Hash::make('123456'),
            'role' => 'jury',
        ]);
        $jury->assignedCategories()->attach($category->id);

        $this->actingAs($jury)
            ->post("/juri/kategori/{$category->id}/regu/{$team->id}/simpan", [
                'final_score' => 0,
                'minutes' => 1,
                'seconds' => 10,
                'rubric' => [
                    'benar' => 30,
                    'salah' => 3,
                    'kosong' => 17,
                ],
                'notes' => 'Nilai cerdas cermat',
            ])
            ->assertRedirect(route('jury.scoring', ['category' => $category->id, 'team_id' => $team->id]));

        $score = CompetitionScore::where('competition_category_id', $category->id)
            ->where('competition_participant_team_id', $team->id)
            ->firstOrFail();

        $this->assertSame('54.00', $score->final_score);
        $this->assertSame($jury->id, $score->jury_user_id);
        $this->assertSame([
            'benar' => 30,
            'salah' => 3,
            'kosong' => 17,
        ], $score->score_details['grid_rubric']);
        $this->assertSame('Nilai cerdas cermat', $score->notes);
        $this->assertDatabaseHas('competition_jury_scores', [
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $team->id,
            'jury_user_id' => $jury->id,
            'notes' => 'Nilai cerdas cermat',
        ]);
    }

    public function test_jury_cannot_save_a_score_for_a_team_in_another_category(): void
    {
        [$event, $category, $otherCategory] = $this->createEventAndCategories();

        $registration = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'REG-WRONG-CATEGORY',
            'school_name' => 'SMP Ciawi',
            'level' => 'Mula',
            'status' => 'verified',
            'advisor_name' => 'Pembina',
            'advisor_phone' => '08123456789',
        ]);

        $team = CompetitionParticipantTeam::create([
            'competition_registration_id' => $registration->id,
            'competition_category_id' => $category->id,
            'order_number' => 'A-01',
            'team_name' => 'Regu Mula',
            'is_active' => true,
        ]);

        $jury = User::create([
            'name' => 'Juri Tandu',
            'username' => 'juri_tandu2',
            'email' => 'juri_tandu2@juri.pmr',
            'password' => Hash::make('123456'),
            'role' => 'jury',
        ]);
        $jury->assignedCategories()->sync([$category->id, $otherCategory->id]);

        $this->actingAs($jury)
            ->post("/juri/kategori/{$otherCategory->id}/regu/{$team->id}/simpan", [
                'final_score' => 88,
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('competition_scores', [
            'competition_category_id' => $otherCategory->id,
            'competition_participant_team_id' => $team->id,
        ]);
    }

    public function test_jury_can_delete_photo(): void
    {
        [$event, $catTanduMula] = $this->createEventAndCategories();

        $reg = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'REG-004',
            'school_name' => 'SDN Harapan 02',
            'level' => 'Mula',
            'status' => 'verified',
            'advisor_name' => 'Pembina D',
            'advisor_phone' => '08123456789',
        ]);

        $team = CompetitionParticipantTeam::create([
            'competition_registration_id' => $reg->id,
            'competition_category_id' => $catTanduMula->id,
            'order_number' => 'A-01',
            'team_name' => 'Regu A',
            'is_active' => true,
        ]);

        $photo = CompetitionScorePhoto::create([
            'competition_participant_team_id' => $team->id,
            'photo_path' => 'competition_evidences/test_del.png',
            'caption' => 'Foto Mau Dihapus',
            'file_size' => '250 KB',
        ]);

        $jury = User::create([
            'name' => 'Kak Hendra Kusuma',
            'username' => 'juri_tandu1',
            'email' => 'juri_tandu1@juri.pmr',
            'password' => Hash::make('123456'),
            'role' => 'jury',
        ]);
        $jury->assignedCategories()->attach($catTanduMula->id);

        $this->actingAs($jury);

        $response = $this->deleteJson("/juri/foto/{$photo->id}");
        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'message' => 'Foto dokumentasi berhasil dihapus.',
        ]);

        $this->assertDatabaseMissing('competition_score_photos', [
            'id' => $photo->id,
        ]);
    }

    public function test_mobile_participant_order_grid_uses_five_columns_and_paginates_per_fifteen_teams(): void
    {
        [$event, $catTanduMula] = $this->createEventAndCategories();

        $registration = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'REG-GRID-30',
            'school_name' => 'SDN Uji 30 Regu',
            'level' => 'Mula',
            'status' => 'verified',
            'advisor_name' => 'Pembina Uji',
            'advisor_phone' => '081234567890',
        ]);

        $teams = [];
        for ($i = 1; $i <= 30; $i++) {
            $teams[$i] = CompetitionParticipantTeam::create([
                'competition_registration_id' => $registration->id,
                'competition_category_id' => $catTanduMula->id,
                'school_name' => "SDN Peserta {$i}",
                'level' => 'Mula',
                'team_name' => "Regu {$i}",
                'team_label' => 'A',
                'order_number' => sprintf('A-%02d', $i),
                'is_active' => true,
            ]);
        }

        $jury = User::create([
            'name' => 'Kak Juri Grid',
            'username' => 'juri_grid_30',
            'email' => 'juri_grid_30@juri.pmr',
            'password' => Hash::make('123456'),
            'role' => 'jury',
        ]);
        $jury->assignedCategories()->attach($catTanduMula->id);

        $this->actingAs($jury);

        // Halaman 1 aktif saat regu ke-1 dipilih (5 kolom x 3 baris = 15 kartu/halaman)
        $responsePage1 = $this->get(route('jury.scoring', [
            'category' => $catTanduMula->id,
            'team_id' => $teams[1]->id,
        ]));

        $responsePage1->assertOk();
        $responsePage1->assertSee('grid-cols-5', false);
        $responsePage1->assertSee('data-current-page="1"', false);
        $responsePage1->assertSee('data-total-pages="2"', false);
        $responsePage1->assertSee('1–15');
        $responsePage1->assertSee('16–30');
        $responsePage1->assertSee('Hal 1 / 2');

        // Otomatis membuka halaman 2 saat regu ke-16 dipilih
        $responsePage2 = $this->get(route('jury.scoring', [
            'category' => $catTanduMula->id,
            'team_id' => $teams[16]->id,
        ]));

        $responsePage2->assertOk();
        $responsePage2->assertSee('data-current-page="2"', false);
        $responsePage2->assertSee('Hal 2 / 2');
    }

    public function test_mobile_participant_order_grid_hides_pagination_when_teams_fit_within_fifteen(): void
    {
        [$event, $catTanduMula] = $this->createEventAndCategories();

        $registration = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'REG-GRID-8',
            'school_name' => 'SDN Uji 8 Regu',
            'level' => 'Mula',
            'status' => 'verified',
            'advisor_name' => 'Pembina Uji',
            'advisor_phone' => '081234567890',
        ]);

        for ($i = 1; $i <= 8; $i++) {
            CompetitionParticipantTeam::create([
                'competition_registration_id' => $registration->id,
                'competition_category_id' => $catTanduMula->id,
                'school_name' => "SDN Peserta {$i}",
                'level' => 'Mula',
                'team_name' => "Regu {$i}",
                'team_label' => 'A',
                'order_number' => sprintf('A-%02d', $i),
                'is_active' => true,
            ]);
        }

        $jury = User::create([
            'name' => 'Kak Juri Grid 8',
            'username' => 'juri_grid_8',
            'email' => 'juri_grid_8@juri.pmr',
            'password' => Hash::make('123456'),
            'role' => 'jury',
        ]);
        $jury->assignedCategories()->attach($catTanduMula->id);

        $this->actingAs($jury);

        $response = $this->get(route('jury.scoring', ['category' => $catTanduMula->id]));

        $response->assertOk();
        $response->assertSee('grid-cols-5', false);
        $response->assertSee('data-total-pages="1"', false);
        $response->assertDontSee('id="team-page-indicator"', false);
    }

    public function test_lkct_mula_saved_score_is_displayed_in_admin_desktop_input_score_column(): void
    {
        [$event] = $this->createEventAndCategories();

        $category = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'code' => 'LKCT-MULA',
            'name' => 'Ketangkasan Cuci Tangan',
            'level' => 'Mula',
            'gender_category' => 'Umum',
            'scoring_type' => 'standard_time',
            'order_position' => 6,
            'is_active' => true,
        ]);

        $registration = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'REG-LKCT-VIEW',
            'school_name' => 'SDN Cuci Tangan 1',
            'level' => 'Mula',
            'status' => 'verified',
            'advisor_name' => 'Pembina LKCT',
            'advisor_phone' => '081234567890',
        ]);

        $team = CompetitionParticipantTeam::create([
            'competition_registration_id' => $registration->id,
            'competition_category_id' => $category->id,
            'school_name' => 'SDN Cuci Tangan 1',
            'level' => 'Mula',
            'team_name' => 'SDN Cuci Tangan 1 - Regu A',
            'team_label' => 'A',
            'order_number' => 'A-01',
            'is_active' => true,
        ]);

        // Simulasikan nilai lama yang sudah tersimpan di final_score tanpa key score_details['score']
        CompetitionScore::create([
            'competition_category_id' => $category->id,
            'competition_participant_team_id' => $team->id,
            'round_name' => 'Utama',
            'final_score' => 92.5,
            'time_recorded' => '01:25',
            'score_details' => [],
        ]);

        $admin = User::create([
            'name' => 'Admin Panitia',
            'username' => 'admin_lkct_test',
            'email' => 'admin_lkct_test@pmr.test',
            'password' => Hash::make('secret123'),
            'role' => 'admin',
        ]);

        $this->actingAs($admin);

        $response = $this->get(route('admin.competition-scores.input', $category->id));
        $response->assertOk();
        $response->assertSee('name="scores['.$team->id.'][score]" value="92.50"', false);

        $scoreboardResponse = $this->get(route('lomba.scoreboard', [
            'level' => 'Mula',
            'category_id' => $category->id,
        ]));
        $scoreboardResponse->assertOk();
        $scoreboardResponse->assertDontSee('Nilai Murni:', false);
        $scoreboardResponse->assertSee('<strong class="text-slate-800">92.50</strong>', false);
    }

    public function test_master_sheet_displays_colored_blinking_ranks_and_action_buttons(): void
    {
        [$event, , $catTanduMadya] = $this->createEventAndCategories();

        $registration = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'REG-MASTER-MADYA',
            'school_name' => 'SMPN 1 Ciawi',
            'level' => 'Madya',
            'status' => 'verified',
            'advisor_name' => 'Pembina Madya',
            'advisor_phone' => '081234567890',
        ]);

        $team = CompetitionParticipantTeam::create([
            'competition_registration_id' => $registration->id,
            'competition_category_id' => $catTanduMadya->id,
            'school_name' => 'SMPN 1 Ciawi',
            'level' => 'Madya',
            'team_name' => 'SMPN 1 Ciawi - Regu A',
            'team_label' => 'A',
            'order_number' => 'A-01',
            'is_active' => true,
        ]);

        CompetitionScore::create([
            'competition_category_id' => $catTanduMadya->id,
            'competition_participant_team_id' => $team->id,
            'round_name' => 'Utama',
            'final_score' => 590,
            'rank' => 1,
            'score_details' => ['technical_score' => 300, 'time_score' => 290],
        ]);

        $admin = User::create([
            'name' => 'Admin Master Sheet',
            'username' => 'admin_master_sheet',
            'email' => 'admin_master_sheet@pmr.test',
            'password' => Hash::make('secret123'),
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.competition-scores.master-sheet', ['level' => 'Madya']))
            ->assertOk()
            ->assertSee('bg-yellow-400', false)
            ->assertSee('animate-pulse', false)
            ->assertSee('Buka Formulir Grid Nilai')
            ->assertSee('Buka Lembar Skor');
    }
}
