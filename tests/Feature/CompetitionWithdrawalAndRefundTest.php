<?php

namespace Tests\Feature;

use App\Models\AccountingTransaction;
use App\Models\CompetitionCategory;
use App\Models\CompetitionEvent;
use App\Models\CompetitionParticipantTeam;
use App\Models\CompetitionRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompetitionWithdrawalAndRefundTest extends TestCase
{
    use RefreshDatabase;

    public function test_partial_withdrawal_freezes_order_number_creates_accounting_journal_and_updates_jury_grid_and_checkin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = CompetitionEvent::create([
            'title' => 'Sua Bhakti Berkarya IV',
            'slug' => 'sbb-iv-withdrawal-test',
            'registration_fee' => 60000,
            'is_active' => true,
        ]);

        $tandu = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'name' => 'Ketangkasan Tandu Reguler',
            'code' => 'LKTR-WIRA-PA',
            'level' => 'Wira',
            'gender_category' => 'Putra',
            'scoring_type' => 'rubric_time',
            'registration_fee' => 60000,
            'is_active' => true,
        ]);

        $pp = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'name' => 'Pertolongan Pertama',
            'code' => 'LPP-WIRA-PA',
            'level' => 'Wira',
            'gender_category' => 'Putra',
            'scoring_type' => 'rubric_time',
            'registration_fee' => 60000,
            'is_active' => true,
        ]);

        $regSchoolA = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'SBB-W1001',
            'school_name' => 'SMAN 1 CONTOH',
            'level' => 'Wira',
            'advisor_name' => 'Pembina A',
            'advisor_phone' => '081200000001',
            'total_payment' => 120000,
            'status' => 'verified',
        ]);

        $regSchoolB = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'SBB-W1002',
            'school_name' => 'SMAN 2 TETANGGA',
            'level' => 'Wira',
            'advisor_name' => 'Pembina B',
            'advisor_phone' => '081200000002',
            'total_payment' => 60000,
            'status' => 'verified',
        ]);

        $teamATandu = CompetitionParticipantTeam::create([
            'competition_registration_id' => $regSchoolA->id,
            'competition_category_id' => $tandu->id,
            'team_name' => 'SMAN 1 CONTOH Regu A',
            'team_label' => 'Regu A',
            'order_number' => 'A-005',
            'is_active' => true,
        ]);

        $teamAPp = CompetitionParticipantTeam::create([
            'competition_registration_id' => $regSchoolA->id,
            'competition_category_id' => $pp->id,
            'team_name' => 'SMAN 1 CONTOH Regu A',
            'team_label' => 'Regu A',
            'order_number' => 'A-005',
            'is_active' => true,
        ]);

        $teamBTandu = CompetitionParticipantTeam::create([
            'competition_registration_id' => $regSchoolB->id,
            'competition_category_id' => $tandu->id,
            'team_name' => 'SMAN 2 TETANGGA Regu A',
            'team_label' => 'Regu A',
            'order_number' => 'A-006',
            'is_active' => true,
        ]);

        // 1. Proses Pengunduran Diri hanya untuk Tandu (SMAN 1 CONTOH) dengan Refund 100% (Menunggu Transfer)
        $this->actingAs($admin)
            ->post(route('admin.competition-registrations.withdraw', $regSchoolA->id), [
                'team_ids' => [$teamATandu->id],
                'refund_policy' => 'full',
                'refund_status' => 'pending',
                'withdrawal_reason' => 'Peserta berhalangan hadir H-1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $teamATandu->refresh();
        $teamAPp->refresh();
        $teamBTandu->refresh();

        // Tandu nonaktif & mundur, PP tetap aktif, nomor urut sekolah lain A-006 TIDAK BERUBAH!
        $this->assertFalse($teamATandu->is_active);
        $this->assertSame('withdrawn', $teamATandu->withdrawal_status);
        $this->assertSame('A-005', $teamATandu->order_number);
        $this->assertSame(60000, $teamATandu->refund_amount);
        $this->assertSame('pending', $teamATandu->refund_status);
        $this->assertTrue($teamAPp->is_active);
        $this->assertSame('A-006', $teamBTandu->order_number);

        // 2. Jurnal pengeluaran (BKK) otomatis tercatat di modul Akuntansi / Buku Kas
        $this->assertNotNull($teamATandu->refund_accounting_transaction_id);
        $tx = AccountingTransaction::with('lines')->find($teamATandu->refund_accounting_transaction_id);
        $this->assertNotNull($tx);
        $this->assertSame('cash_out', $tx->type);
        $this->assertSame(60000, $tx->amount);
        $this->assertCount(2, $tx->lines);
        $this->assertSame(60000, $tx->lines->sum('debit'));
        $this->assertSame(60000, $tx->lines->sum('credit'));

        // 3. Update status ke Sudah Ditransfer -> TIDAK membuat jurnal duplikat!
        $this->actingAs($admin)
            ->patch(route('admin.competition-registrations.refund-status', [$regSchoolA->id, $teamATandu->id]), [
                'refund_status' => 'refunded',
            ])
            ->assertRedirect();

        $this->assertSame(1, AccountingTransaction::where('reference_number', 'REFUND-TEAM-'.$teamATandu->id)->count());
        $this->assertSame('refunded', $teamATandu->fresh()->refund_status);

        // 4. Grid Juri menampilkan info strip MUNDUR/SKIP untuk A-005 dan tetap menampilkan A-006 aktif
        $this->actingAs($admin)
            ->get(route('jury.scoring', $tandu->id))
            ->assertOk()
            ->assertSee('Dilewati (MUNDUR/SKIP):')
            ->assertSee('A-005')
            ->assertSee('A-006');

        // 5. Halaman Verifikasi menampilkan Pemasukan Awal (180.000), Refund (-60.000), Bersih (120.000)
        $this->actingAs($admin)
            ->get(route('admin.competition-registrations.index'))
            ->assertOk()
            ->assertSee('Rp 180.000')
            ->assertSee('- Rp 60.000')
            ->assertSee('Rp 120.000');

        // 6. Halaman Presensi Hari-H menampilkan badge 1 Cabang Mundur (H-1)
        $this->actingAs($admin)
            ->get(route('admin.competition-checkin.index'))
            ->assertOk()
            ->assertSee('1 Cabang Mundur (H-1)');

        // 7. Restore / Batalkan Pengunduran Diri -> regu aktif lagi & jurnal refund terhapus bersih
        $this->actingAs($admin)
            ->post(route('admin.competition-registrations.restore-team', [$regSchoolA->id, $teamATandu->id]))
            ->assertRedirect();

        $teamATandu->refresh();
        $this->assertTrue($teamATandu->is_active);
        $this->assertNull($teamATandu->withdrawal_status);
        $this->assertSame(0, $teamATandu->refund_amount);
        $this->assertNull($teamATandu->refund_accounting_transaction_id);
        $this->assertSame(0, AccountingTransaction::where('reference_number', 'REFUND-TEAM-'.$teamATandu->id)->count());
    }

    public function test_forfeit_policy_creates_no_accounting_journal_and_partial_policy_uses_fifty_percent(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = CompetitionEvent::create([
            'title' => 'Sua Bhakti Berkarya IV',
            'slug' => 'sbb-iv-withdrawal-policies',
            'registration_fee' => 60000,
            'is_active' => true,
        ]);

        $cat = CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'name' => 'Ketangkasan Tandu Reguler',
            'code' => 'LKTR-MADYA',
            'level' => 'Madya',
            'gender_category' => 'Umum',
            'scoring_type' => 'rubric_time',
            'registration_fee' => 60000,
            'is_active' => true,
        ]);

        $reg = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'registration_code' => 'SBB-M2001',
            'school_name' => 'SMPN 1 TEST',
            'level' => 'Madya',
            'advisor_name' => 'Pembina',
            'advisor_phone' => '081200000099',
            'total_payment' => 120000,
            'status' => 'verified',
        ]);

        $team1 = CompetitionParticipantTeam::create([
            'competition_registration_id' => $reg->id,
            'competition_category_id' => $cat->id,
            'team_name' => 'SMPN 1 TEST Regu A',
            'team_label' => 'Regu A',
            'order_number' => 'A-001',
            'is_active' => true,
        ]);

        $team2 = CompetitionParticipantTeam::create([
            'competition_registration_id' => $reg->id,
            'competition_category_id' => $cat->id,
            'team_name' => 'SMPN 1 TEST Regu B',
            'team_label' => 'Regu B',
            'order_number' => 'B-001',
            'is_active' => true,
        ]);

        // Kebijakan Hangus (0%) -> tidak membuat jurnal pengeluaran
        $this->actingAs($admin)
            ->post(route('admin.competition-registrations.withdraw', $reg->id), [
                'team_ids' => [$team1->id],
                'refund_policy' => 'none',
                'refund_status' => 'pending',
            ])
            ->assertRedirect();

        $this->assertSame(0, $team1->fresh()->refund_amount);
        $this->assertNull($team1->fresh()->refund_accounting_transaction_id);
        $this->assertSame(0, AccountingTransaction::count());

        // Kebijakan Refund 50% (tanpa custom) -> otomatis Rp 30.000 & buat 1 jurnal
        $this->actingAs($admin)
            ->post(route('admin.competition-registrations.withdraw', $reg->id), [
                'team_ids' => [$team2->id],
                'refund_policy' => 'partial',
                'refund_status' => 'pending',
            ])
            ->assertRedirect();

        $this->assertSame(30000, $team2->fresh()->refund_amount);
        $this->assertSame(1, AccountingTransaction::count());
        $this->assertSame(30000, AccountingTransaction::first()->amount);

        // Semua regu (team1 & team2) sudah mundur -> tombol Cetak Kwitansi & Kartu Peserta harus nonaktif
        $this->actingAs($admin)
            ->get(route('admin.competition-registrations.show', $reg->id))
            ->assertOk()
            ->assertSee('Cetak Kwitansi (Nonaktif)')
            ->assertSee('Cetak Kartu Peserta (Nonaktif)');
    }
}
