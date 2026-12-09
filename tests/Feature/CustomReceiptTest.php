<?php

namespace Tests\Feature;

use App\Models\CustomReceipt;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomReceiptTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperUser(): User
    {
        return User::create([
            'name' => 'Super Admin',
            'username' => 'superuser_receipt',
            'email' => 'super_receipt@pmrwirasmanic.or.id',
            'role' => 'superuser',
            'password' => Hash::make('password123'),
        ]);
    }

    private function createRegularAdmin(): User
    {
        return User::create([
            'name' => 'Regular Admin',
            'username' => 'regular_admin_receipt',
            'email' => 'regular_receipt@pmrwirasmanic.or.id',
            'role' => 'admin',
            'password' => Hash::make('password123'),
        ]);
    }

    private function createMemberByPosition(string $position, string $email, ?string $nip = null): Member
    {
        return Member::create([
            'name' => "Anggota {$position}",
            'email' => $email,
            'password' => Hash::make('password123'),
            'position' => $position,
            'nip' => $nip,
            'member_status' => 'Aktif',
            'join_year' => (int) date('Y'),
            'is_active' => true,
        ]);
    }

    public function test_super_user_can_crud_and_stream_pdf_for_custom_receipt(): void
    {
        $superUser = $this->createSuperUser();

        // 1. Index & sidebar link visible
        $this->actingAs($superUser)
            ->get(route('admin.custom-receipts.index'))
            ->assertStatus(200)
            ->assertSee('Buat Kwitansi Custom')
            ->assertSee('Pembuatan e-Kwitansi Custom');

        // 2. Store
        $this->actingAs($superUser)
            ->post(route('admin.custom-receipts.store'), [
                'receipt_number' => 'KWT-PMR-2026-001',
                'header_title' => 'PANITIA SUA BHAKTI BERKARYA IV TAHUN 2026',
                'document_title' => 'e-Kwitansi Penerimaan Sponsorship',
                'received_from' => 'PT. Bank BJB Cabang Bogor',
                'institution_address' => 'Kota Bogor',
                'receipt_date' => '2026-12-09',
                'payment_method' => 'Transfer Bank BJB',
                'status' => 'verified',
                'items' => [
                    ['description' => 'Paket Sponsorship Utama', 'quantity' => '1 Paket', 'amount' => 2000000],
                    ['description' => 'Dukungan Media Promosi', 'quantity' => '1 Paket', 'amount' => 500000],
                ],
                'notes' => 'Terima kasih atas dukungannya.',
                'signer_label' => 'Pembina PMR / Penerima,',
                'signer_name' => 'PEMBINA PMR SMAN 1 CIAWI',
            ])
            ->assertRedirect(route('admin.custom-receipts.index'))
            ->assertSessionHas('success');

        $receipt = CustomReceipt::firstOrFail();
        $this->assertSame('KWT-PMR-2026-001', $receipt->receipt_number);
        $this->assertEquals(2500000.0, (float) $receipt->total_amount);
        $this->assertSame('Dua Juta Lima Ratus Ribu Rupiah', $receipt->terbilang);

        // 3. Stream PDF
        $pdfResponse = $this->actingAs($superUser)
            ->get(route('admin.custom-receipts.pdf', $receipt->id));

        $pdfResponse->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));

        // 4. Update
        $this->actingAs($superUser)
            ->put(route('admin.custom-receipts.update', $receipt->id), [
                'receipt_number' => 'KWT-PMR-2026-001',
                'document_title' => 'e-Kwitansi Sponsorship Updated',
                'received_from' => 'PT. Bank BJB Cabang Bogor',
                'receipt_date' => '2026-12-09',
                'status' => 'pending',
                'items' => [
                    ['description' => 'DP Sponsorship', 'quantity' => '1 Paket', 'amount' => 1000000],
                ],
            ])
            ->assertRedirect(route('admin.custom-receipts.index'));

        $receipt->refresh();
        $this->assertEquals(1000000.0, (float) $receipt->total_amount);
        $this->assertSame('pending', $receipt->status);

        // 5. Destroy
        $this->actingAs($superUser)
            ->delete(route('admin.custom-receipts.destroy', $receipt->id))
            ->assertRedirect(route('admin.custom-receipts.index'));

        $this->assertDatabaseCount('custom_receipts', 0);
    }

    public function test_pembina_member_can_access_custom_receipts(): void
    {
        $pembina = $this->createMemberByPosition('Pembina PMR', 'pembina_test@pmrwirasmanic.or.id', '198001012010011001');

        $this->actingAs($pembina)
            ->get(route('admin.custom-receipts.index'))
            ->assertStatus(200)
            ->assertSee('Buat Kwitansi Custom');
    }

    public function test_regular_admin_and_non_pembina_member_are_blocked_with_403_and_cannot_see_menu(): void
    {
        $regularAdmin = $this->createRegularAdmin();
        $ketum = $this->createMemberByPosition('Ketua Umum', 'ketum_test@pmrwirasmanic.or.id');

        // Regular admin gets 403 on direct route
        $this->actingAs($regularAdmin)
            ->get(route('admin.custom-receipts.index'))
            ->assertStatus(403);

        // Regular admin does not see sidebar link on dashboard
        $this->actingAs($regularAdmin)
            ->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertDontSee('Buat Kwitansi Custom');

        // Ketua Umum (non-Pembina) gets 403 on direct route
        $this->actingAs($ketum)
            ->get(route('admin.custom-receipts.index'))
            ->assertStatus(403);

        // Ketua Umum does not see sidebar link on dashboard
        $this->actingAs($ketum)
            ->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertDontSee('Buat Kwitansi Custom');
    }
}
