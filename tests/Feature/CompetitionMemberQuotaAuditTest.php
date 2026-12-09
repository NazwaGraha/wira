<?php

namespace Tests\Feature;

use App\Models\CompetitionCategory;
use App\Models\CompetitionEvent;
use App\Models\CompetitionParticipantTeam;
use App\Models\CompetitionRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompetitionMemberQuotaAuditTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Admin Audit',
            'username' => 'admin_audit_quota',
            'email' => 'admin_audit@pmrwirasmanic.or.id',
            'role' => 'admin',
            'password' => Hash::make('password123'),
        ]);
    }

    /**
     * @return array{event: CompetitionEvent, pp: CompetitionCategory, reg: CompetitionRegistration, team: CompetitionParticipantTeam}
     */
    private function seedFixture(): array
    {
        $event = CompetitionEvent::create([
            'title' => 'Sua Bhakti Berkarya IV 2026',
            'slug' => 'sbb-iv-2026',
            'start_date' => now()->addDays(10),
            'end_date' => now()->addDays(11),
            'location' => 'SMAN 1 Ciawi',
            'registration_fee' => 85000,
            'is_active' => true,
            'is_registration_open' => true,
            'display_mode' => 'active',
        ]);

        $pp = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'name' => 'Pertolongan Pertama',
            'level' => 'Madya',
            'gender_category' => 'Putra',
            'code' => 'PP-M-PA',
            'registration_fee' => 85000,
            'max_team_members' => 3,
            'is_active' => true,
            'order_position' => 1,
        ]);

        $reg = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'SBB-M55511X',
            'school_name' => 'SMPN 1 AUDIT BOGOR',
            'level' => 'Madya',
            'advisor_name' => 'Pembina Audit',
            'advisor_phone' => '081234567890',
            'advisor_email' => 'audit@sekolah.sch.id',
            'total_payment' => 85000,
            'registration_wave' => 2,
            'status' => 'verified',
        ]);

        $team = CompetitionParticipantTeam::create([
            'competition_registration_id' => $reg->id,
            'competition_category_id' => $pp->id,
            'team_name' => 'SMPN 1 AUDIT BOGOR Regu A',
            'team_label' => 'Regu A',
            'members_list' => [],
            'is_active' => true,
        ]);

        return compact('event', 'pp', 'reg', 'team');
    }

    public function test_mass_excel_upload_rejects_team_exceeding_member_quota_and_accepts_valid_quota(): void
    {
        Storage::fake('public');
        ['reg' => $reg, 'team' => $team] = $this->seedFixture();

        // 1. CSV berisi 5 orang untuk Pertolongan Pertama (batas 3 orang) -> HARUS DITOLAK
        $overCsv = implode("\n", [
            'No,Kode Pendaftaran,Tingkat,Nama Sekolah,Cabang Lomba,Kategori,Label Regu,NISN,Nama Lengkap Peserta,L/P,Kelas,Peran',
            '1,SBB-M55511X,Madya,SMPN 1 AUDIT BOGOR,Pertolongan Pertama,Putra,Regu A,101,Siswa Satu,L,8A,Ketua Regu',
            '2,SBB-M55511X,Madya,SMPN 1 AUDIT BOGOR,Pertolongan Pertama,Putra,Regu A,102,Siswa Dua,L,8A,Anggota',
            '3,SBB-M55511X,Madya,SMPN 1 AUDIT BOGOR,Pertolongan Pertama,Putra,Regu A,103,Siswa Tiga,L,8A,Anggota',
            '4,SBB-M55511X,Madya,SMPN 1 AUDIT BOGOR,Pertolongan Pertama,Putra,Regu A,104,Siswa Empat,L,8A,Cadangan',
            '5,SBB-M55511X,Madya,SMPN 1 AUDIT BOGOR,Pertolongan Pertama,Putra,Regu A,105,Siswa Lima,L,8A,Cadangan',
        ]);

        $overFile = UploadedFile::fake()->createWithContent('over_quota.csv', $overCsv);

        $this->post(route('lomba.status.upload-mass-participants'), [
            'registration_code' => $reg->registration_code,
            'mass_participants_file' => $overFile,
        ])->assertRedirect()
            ->assertSessionHas('error');

        $team->refresh();
        $this->assertSame(0, $team->members_count);

        // 2. CSV berisi 3 orang -> HARUS DITERIMA
        $validCsv = implode("\n", [
            'No,Kode Pendaftaran,Tingkat,Nama Sekolah,Cabang Lomba,Kategori,Label Regu,NISN,Nama Lengkap Peserta,L/P,Kelas,Peran',
            '1,SBB-M55511X,Madya,SMPN 1 AUDIT BOGOR,Pertolongan Pertama,Putra,Regu A,101,Siswa Satu,L,8A,Ketua Regu',
            '2,SBB-M55511X,Madya,SMPN 1 AUDIT BOGOR,Pertolongan Pertama,Putra,Regu A,102,Siswa Dua,L,8A,Anggota',
            '3,SBB-M55511X,Madya,SMPN 1 AUDIT BOGOR,Pertolongan Pertama,Putra,Regu A,103,Siswa Tiga,L,8A,Anggota',
        ]);

        $validFile = UploadedFile::fake()->createWithContent('valid_quota.csv', $validCsv);

        $this->post(route('lomba.status.upload-mass-participants'), [
            'registration_code' => $reg->registration_code,
            'mass_participants_file' => $validFile,
        ])->assertRedirect(route('lomba.status', ['code' => $reg->registration_code]))
            ->assertSessionHas('success');

        $team->refresh();
        $this->assertSame(3, $team->members_count);
    }

    public function test_web_form_rejects_more_than_required_members(): void
    {
        ['reg' => $reg, 'team' => $team] = $this->seedFixture();

        $this->post(route('lomba.status.save-web-participants'), [
            'registration_code' => $reg->registration_code,
            'target_team_id' => $team->id,
            'teams' => [
                [
                    'team_id' => $team->id,
                    'members' => [
                        ['name' => 'A'],
                        ['name' => 'B'],
                        ['name' => 'C'],
                        ['name' => 'D'],
                    ],
                ],
            ],
        ])->assertRedirect(route('lomba.status', ['code' => $reg->registration_code]))
            ->assertSessionHas('error');

        $team->refresh();
        $this->assertSame(0, $team->members_count);
    }

    public function test_existing_over_quota_team_shows_warning_on_status_page_and_admin_audit_filter(): void
    {
        $admin = $this->createAdmin();
        ['reg' => $reg, 'team' => $team] = $this->seedFixture();

        // Simulasikan data lama yang sudah terlanjur berisi 5 orang (maks 3)
        $team->update([
            'members_list' => [
                ['name' => 'Siswa 1'],
                ['name' => 'Siswa 2'],
                ['name' => 'Siswa 3'],
                ['name' => 'Siswa 4'],
                ['name' => 'Siswa 5'],
            ],
        ]);

        $this->assertTrue($team->fresh()->isOverMemberQuota());

        // 1. Tampil peringatan merah di Halaman Cek Status peserta
        $this->get(route('lomba.status', ['code' => $reg->registration_code]))
            ->assertStatus(200)
            ->assertSee('Melebihi Kuota Cabang')
            ->assertSee('Terisi 5 / Maks 3 Orang');

        // 2. Tampil tombol filter & badge Kelebihan di Backoffice Daftar Peserta
        $this->actingAs($admin)
            ->get(route('admin.competition-participants.index', ['over_quota' => 1]))
            ->assertStatus(200)
            ->assertSee('Audit Kuota Anggota Regu')
            ->assertSee('Kelebihan Peserta (1)')
            ->assertSee('Kelebihan (5/3 Org)')
            ->assertSee('SMPN 1 AUDIT BOGOR');

        // 3. Admin klik Reset Semua / Audit Reset -> members dikosongkan & needs_member_reinput = true
        $this->actingAs($admin)
            ->post(route('admin.competition-participants.audit-reset-over-quota'), [
                'team_ids' => [$team->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $team->refresh();
        $this->assertNull($team->members_list);
        $this->assertTrue($team->needs_member_reinput);

        // 4. Di halaman Cek Status sekolah langsung muncul banner Wajib Input Ulang
        $this->get(route('lomba.status', ['code' => $reg->registration_code]))
            ->assertStatus(200)
            ->assertSee('Wajib Input Ulang Anggota Peserta')
            ->assertSee('Wajib Tepat 3 Orang');
    }

    public function test_under_quota_excel_and_web_form_are_also_rejected_to_enforce_exact_quota(): void
    {
        Storage::fake('public');
        ['reg' => $reg, 'team' => $team] = $this->seedFixture();

        // Excel hanya 2 orang padahal Pertolongan Pertama wajib tepat 3 orang -> ditolak
        $underCsv = implode("\n", [
            'No,Kode Pendaftaran,Tingkat,Nama Sekolah,Cabang Lomba,Kategori,Label Regu,NISN,Nama Lengkap Peserta,L/P,Kelas,Peran',
            '1,SBB-M55511X,Madya,SMPN 1 AUDIT BOGOR,Pertolongan Pertama,Putra,Regu A,101,Siswa Satu,L,8A,Ketua Regu',
            '2,SBB-M55511X,Madya,SMPN 1 AUDIT BOGOR,Pertolongan Pertama,Putra,Regu A,102,Siswa Dua,L,8A,Anggota',
        ]);
        $underFile = UploadedFile::fake()->createWithContent('under_quota.csv', $underCsv);

        $this->post(route('lomba.status.upload-mass-participants'), [
            'registration_code' => $reg->registration_code,
            'mass_participants_file' => $underFile,
        ])->assertRedirect()
            ->assertSessionHas('error');

        // Form web hanya 2 orang -> ditolak
        $this->post(route('lomba.status.save-web-participants'), [
            'registration_code' => $reg->registration_code,
            'target_team_id' => $team->id,
            'teams' => [
                [
                    'team_id' => $team->id,
                    'members' => [
                        ['name' => 'Siswa Satu'],
                        ['name' => 'Siswa Dua'],
                    ],
                ],
            ],
        ])->assertRedirect(route('lomba.status', ['code' => $reg->registration_code]))
            ->assertSessionHas('error');

        $this->assertSame(0, $team->fresh()->members_count);
    }

    public function test_audit_covers_all_three_levels_with_level_scoped_reset_and_export(): void
    {
        $admin = $this->createAdmin();
        ['event' => $event, 'team' => $madyaTeam] = $this->seedFixture();

        // Madya over-quota (5/3)
        $madyaTeam->update([
            'members_list' => [
                ['name' => 'M1'], ['name' => 'M2'], ['name' => 'M3'], ['name' => 'M4'], ['name' => 'M5'],
            ],
        ]);

        // Wira over-quota (4/2)
        $wiraCat = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'name' => 'Ketangkasan Tandu Reguler',
            'level' => 'Wira',
            'gender_category' => 'Putra',
            'code' => 'TANDU-W-PA',
            'registration_fee' => 70000,
            'max_team_members' => 2,
            'is_active' => true,
            'order_position' => 2,
        ]);

        $wiraReg = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'SBB-W77711Z',
            'school_name' => 'SMAN 1 WIRA AUDIT',
            'level' => 'Wira',
            'advisor_name' => 'Pembina Wira',
            'advisor_phone' => '081277778888',
            'advisor_email' => 'wira@sekolah.sch.id',
            'total_payment' => 70000,
            'registration_wave' => 2,
            'status' => 'verified',
        ]);

        $wiraTeam = CompetitionParticipantTeam::create([
            'competition_registration_id' => $wiraReg->id,
            'competition_category_id' => $wiraCat->id,
            'team_name' => 'SMAN 1 WIRA AUDIT Regu A',
            'team_label' => 'Regu A',
            'members_list' => [['name' => 'W1'], ['name' => 'W2'], ['name' => 'W3'], ['name' => 'W4']],
            'is_active' => true,
        ]);

        // Mula compliant (1/1)
        $mulaCat = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'name' => 'Lomba Mewarnai',
            'level' => 'Mula',
            'gender_category' => 'Umum',
            'code' => 'WARNA-MU',
            'registration_fee' => 50000,
            'max_team_members' => 1,
            'is_active' => true,
            'order_position' => 3,
        ]);

        $mulaReg = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'SBB-U11122K',
            'school_name' => 'SDN 1 MULA AUDIT',
            'level' => 'Mula',
            'advisor_name' => 'Pembina Mula',
            'advisor_phone' => '081211112222',
            'advisor_email' => 'mula@sekolah.sch.id',
            'total_payment' => 50000,
            'registration_wave' => 2,
            'status' => 'verified',
        ]);

        CompetitionParticipantTeam::create([
            'competition_registration_id' => $mulaReg->id,
            'competition_category_id' => $mulaCat->id,
            'team_name' => 'SDN 1 MULA AUDIT Regu A',
            'team_label' => 'Regu A',
            'members_list' => [['name' => 'Siswa Mula 1']],
            'is_active' => true,
        ]);

        // 1. Halaman index (walau sedang filter level=Mula) tetap memuat audit ketiga tingkat (Mula, Madya, Wira)
        $res = $this->actingAs($admin)
            ->get(route('admin.competition-participants.index', ['level' => 'Mula']));

        $res->assertStatus(200)
            ->assertSee('PMR Mula (SD/MI)')
            ->assertSee('PMR Madya (SMP/MTs)')
            ->assertSee('PMR Wira (SMA/SMK/MA)')
            ->assertSee('SMPN 1 AUDIT BOGOR')
            ->assertSee('SMAN 1 WIRA AUDIT')
            ->assertSee('SDN 1 MULA AUDIT');

        // 2. Reset khusus tingkat Madya tidak boleh menyentuh Wira
        $this->actingAs($admin)
            ->post(route('admin.competition-participants.audit-reset-over-quota'), [
                'event_id' => $event->id,
                'level' => 'Madya',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(0, $madyaTeam->fresh()->members_count);
        $this->assertTrue($madyaTeam->fresh()->needs_member_reinput);
        $this->assertSame(4, $wiraTeam->fresh()->members_count);

        // 3. Export Audit Excel (CSV) untuk Wira berhasil dan memuat data Wira
        $exportRes = $this->actingAs($admin)
            ->get(route('admin.competition-participants.audit-export', ['event_id' => $event->id, 'level' => 'Wira']));

        $exportRes->assertStatus(200);
        $this->assertStringContainsString('SMAN 1 WIRA AUDIT', $exportRes->streamedContent());
        $this->assertStringContainsString('MELEBIHI KUOTA', $exportRes->streamedContent());
    }
}
