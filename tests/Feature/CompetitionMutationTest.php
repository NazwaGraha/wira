<?php

namespace Tests\Feature;

use App\Models\CompetitionCategory;
use App\Models\CompetitionEvent;
use App\Models\CompetitionParticipantTeam;
use App\Models\CompetitionRegistration;
use App\Models\CompetitionScore;
use App\Models\CompetitionTeamMutation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompetitionMutationTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Admin Mutasi Test',
            'username' => 'admin_mutasi_test',
            'email' => 'admin_mutasi@pmrwirasmanic.or.id',
            'role' => 'admin',
            'password' => Hash::make('password123'),
        ]);
    }

    /**
     * @return array{event: CompetitionEvent, tandu: CompetitionCategory, pp: CompetitionCategory, reg: CompetitionRegistration, team: CompetitionParticipantTeam, otherTeam: CompetitionParticipantTeam}
     */
    private function seedCompetitionFixture(): array
    {
        $event = CompetitionEvent::create([
            'title' => 'Sua Bhakti Berkarya IV 2026',
            'slug' => 'sbb-iv-2026',
            'start_date' => now()->addDays(14),
            'end_date' => now()->addDays(15),
            'location' => 'SMAN 1 Ciawi',
            'registration_fee' => 85000,
            'is_active' => true,
            'is_registration_open' => true,
            'is_waves_enabled' => true,
            'wave1_start_date' => now()->subDays(20),
            'wave1_end_date' => now()->subDays(5),
            'wave2_start_date' => now()->subDays(4),
            'wave2_end_date' => now()->addDays(10),
            'display_mode' => 'active',
        ]);

        $tandu = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'name' => 'Ketangkasan Tandu Reguler',
            'level' => 'Madya',
            'gender_category' => 'Putra',
            'code' => 'TANDU-M-PA',
            'registration_fee' => 70000,
            'registration_fee_wave1' => 63000,
            'registration_fee_wave2' => 70000,
            'max_quota' => 24,
            'max_team_members' => 2,
            'is_quota_enforced' => true,
            'is_active' => true,
            'order_position' => 1,
        ]);

        $pp = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'name' => 'Pertolongan Pertama',
            'level' => 'Madya',
            'gender_category' => 'Putra',
            'code' => 'PP-M-PA',
            'registration_fee' => 85000,
            'registration_fee_wave1' => 78000,
            'registration_fee_wave2' => 85000,
            'max_quota' => 20,
            'max_team_members' => 3,
            'is_quota_enforced' => true,
            'is_active' => true,
            'order_position' => 2,
        ]);

        $reg = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'SBB-M90421A',
            'school_name' => 'SMPN BI BOGOR',
            'level' => 'Madya',
            'advisor_name' => 'Pembina BI',
            'advisor_phone' => '081234567890',
            'advisor_email' => 'bi@sekolah.sch.id',
            'total_payment' => 63000,
            'registration_wave' => 1,
            'status' => 'verified',
        ]);

        $team = CompetitionParticipantTeam::create([
            'competition_registration_id' => $reg->id,
            'competition_category_id' => $tandu->id,
            'order_number' => 'A-005',
            'team_name' => 'SMPN BI BOGOR Regu A',
            'team_label' => 'Regu A',
            'members_list' => [
                ['name' => 'Peserta Tandu 1', 'role' => 'Ketua Regu'],
                ['name' => 'Peserta Tandu 2', 'role' => 'Anggota 1'],
            ],
            'is_active' => true,
        ]);

        $otherReg = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'SBB-M90422B',
            'school_name' => 'SMPN LAIN',
            'level' => 'Madya',
            'advisor_name' => 'Pembina Lain',
            'advisor_phone' => '081299998888',
            'advisor_email' => 'lain@sekolah.sch.id',
            'total_payment' => 63000,
            'registration_wave' => 1,
            'status' => 'verified',
        ]);

        $otherTeam = CompetitionParticipantTeam::create([
            'competition_registration_id' => $otherReg->id,
            'competition_category_id' => $tandu->id,
            'order_number' => 'A-006',
            'team_name' => 'SMPN LAIN Regu A',
            'team_label' => 'Regu A',
            'is_active' => true,
        ]);

        return compact('event', 'tandu', 'pp', 'reg', 'team', 'otherTeam');
    }

    public function test_participant_can_request_switch_with_wave2_fee_diff_and_admin_approval_updates_quota_members_and_payment(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        ['tandu' => $tandu, 'pp' => $pp, 'reg' => $reg, 'team' => $team, 'otherTeam' => $otherTeam] = $this->seedCompetitionFixture();

        $this->assertSame(2, $tandu->getRegisteredTeamsCount());
        $this->assertSame(0, $pp->getRegisteredTeamsCount());

        // 1. Peserta mengajukan pindah tanpa bukti transfer -> ditolak karena kurang bayar Rp 22.000
        $this->post(route('lomba.status.mutations.store'), [
            'registration_code' => $reg->registration_code,
            'team_id' => $team->id,
            'mutation_type' => 'switch',
            'to_category_id' => $pp->id,
            'reason' => 'Tim tandu berhalangan, dialihkan ke Pertolongan Pertama',
        ])->assertSessionHasErrors(['payment_proof']);

        // 2. Peserta mengajukan pindah dengan bukti transfer kekurangan
        $proof = UploadedFile::fake()->image('bukti_22rb.jpg', 500, 700);
        $this->post(route('lomba.status.mutations.store'), [
            'registration_code' => $reg->registration_code,
            'team_id' => $team->id,
            'mutation_type' => 'switch',
            'to_category_id' => $pp->id,
            'reason' => 'Tim tandu berhalangan, dialihkan ke Pertolongan Pertama',
            'payment_proof' => $proof,
        ])->assertRedirect(route('lomba.status', ['code' => $reg->registration_code]))
            ->assertSessionHas('success');

        $mutation = CompetitionTeamMutation::first();
        $this->assertNotNull($mutation);
        $this->assertSame('pending', $mutation->status);
        $this->assertEquals(63000.0, (float) $mutation->old_fee);
        $this->assertEquals(85000.0, (float) $mutation->new_fee);
        $this->assertEquals(22000.0, (float) $mutation->fee_difference);
        $this->assertTrue(Storage::disk('public')->exists($mutation->payment_proof_path));

        // 3. Admin menyetujui pengajuan pindah cabang
        $this->actingAs($admin)
            ->post(route('admin.competition-mutations.approve', $mutation->id), [
                'admin_notes' => 'Bukti transfer Rp 22.000 valid.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $team->refresh();
        $reg->refresh();
        $otherTeam->refresh();
        $mutation->refresh();

        $this->assertSame('approved', $mutation->status);
        $this->assertSame($pp->id, $team->competition_category_id);
        $this->assertNull($team->order_number);
        $this->assertNull($team->members_list);
        $this->assertTrue($team->needs_member_reinput);
        $this->assertEquals(85000.0, (float) $reg->total_payment);

        // Nomor urut sekolah lain tidak boleh berubah!
        $this->assertSame('A-006', $otherTeam->order_number);

        // Kuota cabang lama otomatis kembali +1 (terdaftar 2 -> 1), cabang baru terisi +1 (0 -> 1)
        $this->assertSame(1, $tandu->getRegisteredTeamsCount());
        $this->assertSame(1, $pp->getRegisteredTeamsCount());

        // 4. Peserta input ulang anggota di halaman status -> needs_member_reinput otomatis false
        $this->post(route('lomba.status.save-web-participants'), [
            'registration_code' => $reg->registration_code,
            'target_team_id' => $team->id,
            'teams' => [
                [
                    'team_id' => $team->id,
                    'members' => [
                        ['name' => 'Anggota PP 1'],
                        ['name' => 'Anggota PP 2'],
                        ['name' => 'Anggota PP 3'],
                    ],
                ],
            ],
        ])->assertRedirect();

        $team->refresh();
        $this->assertFalse($team->needs_member_reinput);
        $this->assertCount(3, $team->members_list);
    }

    public function test_cancel_mutation_frees_quota_and_tracks_refund_to_completion(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        ['tandu' => $tandu, 'reg' => $reg, 'team' => $team] = $this->seedCompetitionFixture();

        // Peserta ajukan pembatalan cabang Tandu
        $this->post(route('lomba.status.mutations.store'), [
            'registration_code' => $reg->registration_code,
            'team_id' => $team->id,
            'mutation_type' => 'cancel',
            'reason' => 'Kontingen mengundurkan diri dari cabang Tandu',
            'refund_bank_info' => 'BCA 1234567890 a.n. Pembina BI',
        ])->assertRedirect();

        $mutation = CompetitionTeamMutation::firstOrFail();

        // Admin setujui pembatalan dengan kebijakan refund
        $this->actingAs($admin)
            ->post(route('admin.competition-mutations.approve', $mutation->id), [
                'refund_policy' => 'refund',
                'refund_amount' => 63000,
                'admin_notes' => 'Disetujui refund penuh',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $team->refresh();
        $reg->refresh();
        $mutation->refresh();

        $this->assertFalse($team->is_active);
        $this->assertNull($team->order_number);
        $this->assertNotNull($team->cancelled_at);
        $this->assertSame(1, $tandu->getRegisteredTeamsCount()); // Slot otomatis dilepas!
        $this->assertEquals(0.0, (float) $reg->total_payment);
        $this->assertSame('refund', $mutation->refund_policy);
        $this->assertSame('pending', $mutation->refund_status);

        // Bendahara menandai refund sudah ditransfer beserta bukti
        $refundProof = UploadedFile::fake()->image('bukti_refund.jpg', 500, 700);
        $this->actingAs($admin)
            ->post(route('admin.competition-mutations.complete-refund', $mutation->id), [
                'refund_proof' => $refundProof,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $mutation->refresh();
        $this->assertSame('completed', $mutation->refund_status);
        $this->assertNotNull($mutation->refunded_at);
        $this->assertTrue(Storage::disk('public')->exists($mutation->refund_proof_path));
    }

    public function test_team_with_jury_scores_cannot_be_mutated(): void
    {
        ['tandu' => $tandu, 'pp' => $pp, 'reg' => $reg, 'team' => $team] = $this->seedCompetitionFixture();

        CompetitionScore::create([
            'competition_category_id' => $tandu->id,
            'competition_participant_team_id' => $team->id,
            'jury_name' => 'Juri 1',
            'final_score' => 92.5,
        ]);

        $this->post(route('lomba.status.mutations.store'), [
            'registration_code' => $reg->registration_code,
            'team_id' => $team->id,
            'mutation_type' => 'switch',
            'to_category_id' => $pp->id,
            'reason' => 'Coba pindah setelah dinilai',
        ])->assertSessionHasErrors(['team_id']);

        $this->assertDatabaseCount('competition_team_mutations', 0);
    }
}
