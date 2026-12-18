<?php

namespace Tests\Feature;

use App\Auth\PmrUserProvider;
use App\Models\CompetitionEvent;
use App\Models\CompetitionRegistration;
use App\Models\ParkingLocation;
use App\Models\ParkingOfficer;
use App\Models\ParkingTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ParkingOfficerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private ParkingLocation $locationA;

    private ParkingLocation $locationB;

    private CompetitionRegistration $registration;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Panitia',
            'username' => 'admin_panitia',
            'email' => 'admin_panitia@pmr.test',
            'role' => 'admin',
            'password' => Hash::make('password123'),
        ]);

        $event = CompetitionEvent::create([
            'title' => 'Sua Bhakti Berkarya IV 2026',
            'slug' => 'sbb-iv-2026',
            'is_active' => true,
        ]);

        $this->registration = CompetitionRegistration::create([
            'competition_event_id' => $event->id,
            'school_name' => 'SMAN 1 BOGOR',
            'registration_code' => 'REG-SMAN1BOGOR',
            'level' => 'Wira',
            'status' => 'verified',
            'advisor_name' => 'Pak Pembina',
            'advisor_phone' => '08123456789',
        ]);

        $this->locationA = ParkingLocation::create([
            'name' => 'Kantong Parkir A (Lapangan Depan)',
            'code' => 'KPA',
            'capacity_r4' => 30,
            'capacity_r2' => 80,
            'status' => 'open',
        ]);

        $this->locationB = ParkingLocation::create([
            'name' => 'Kantong Parkir B (Gedung Belakang)',
            'code' => 'KPB',
            'capacity_r4' => 20,
            'capacity_r2' => 50,
            'status' => 'open',
        ]);
    }

    public function test_admin_can_view_parking_management_with_officers(): void
    {
        $officer = ParkingOfficer::create([
            'name' => 'Budi Santoso',
            'username' => 'petugas_budi',
            'password' => Hash::make('secret123'),
            'phone' => '081299887766',
            'is_active' => true,
        ]);
        $officer->locations()->attach($this->locationA->id);

        $response = $this->actingAs($this->admin)->get(route('admin.parking.index'));

        $response->assertOk();
        $response->assertSee('Budi Santoso');
        $response->assertSee('petugas_budi');
        $response->assertSee('KPA');
    }

    public function test_admin_can_create_new_parking_officer(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.parking.officers.store'), [
            'name' => 'Rian Hidayat',
            'username' => 'petugas_rian',
            'password' => 'password123',
            'phone' => '085711223344',
            'location_ids' => [$this->locationA->id, $this->locationB->id],
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.parking.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('parking_officers', [
            'name' => 'Rian Hidayat',
            'username' => 'petugas_rian',
            'phone' => '085711223344',
            'is_active' => 1,
        ]);

        $officer = ParkingOfficer::where('username', 'petugas_rian')->first();
        $this->assertNotNull($officer);
        $this->assertTrue(Hash::check('password123', $officer->password));
        $this->assertCount(2, $officer->locations);
    }

    public function test_admin_can_update_officer_and_sync_locations(): void
    {
        $officer = ParkingOfficer::create([
            'name' => 'Dewi Lestari',
            'username' => 'petugas_dewi',
            'password' => Hash::make('oldpassword'),
            'phone' => '08123456789',
            'is_active' => true,
        ]);
        $officer->locations()->attach([$this->locationA->id]);

        $response = $this->actingAs($this->admin)->put(route('admin.parking.officers.update', $officer->id), [
            'name' => 'Dewi Lestari Updated',
            'username' => 'dewi_pos_b',
            'phone' => '089988776655',
            'password' => 'newpassword123',
            'location_ids' => [$this->locationB->id],
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.parking.index'));
        $officer->refresh();

        $this->assertEquals('Dewi Lestari Updated', $officer->name);
        $this->assertEquals('dewi_pos_b', $officer->username);
        $this->assertTrue(Hash::check('newpassword123', $officer->password));
        $this->assertCount(1, $officer->locations);
        $this->assertEquals($this->locationB->id, $officer->locations->first()->id);
    }

    public function test_admin_can_toggle_officer_status(): void
    {
        $officer = ParkingOfficer::create([
            'name' => 'Agus Priyono',
            'username' => 'agus_parkir',
            'password' => Hash::make('pass123'),
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.parking.officers.toggle-status', $officer->id));
        $response->assertRedirect(route('admin.parking.index'));

        $this->assertFalse($officer->fresh()->is_active);

        // Toggle back to active
        $this->actingAs($this->admin)->post(route('admin.parking.officers.toggle-status', $officer->id));
        $this->assertTrue($officer->fresh()->is_active);
    }

    public function test_admin_can_delete_officer(): void
    {
        $officer = ParkingOfficer::create([
            'name' => 'Siti Aisyah',
            'username' => 'siti_parkir',
            'password' => Hash::make('pass123'),
            'is_active' => true,
        ]);
        $officer->locations()->attach([$this->locationA->id]);

        $response = $this->actingAs($this->admin)->delete(route('admin.parking.officers.destroy', $officer->id));
        $response->assertRedirect(route('admin.parking.index'));

        $this->assertDatabaseMissing('parking_officers', ['id' => $officer->id]);
        $this->assertDatabaseMissing('parking_officer_locations', ['parking_officer_id' => $officer->id]);
    }

    public function test_officer_can_login_at_field_portal(): void
    {
        $officer = ParkingOfficer::create([
            'name' => 'Fajar Pratama',
            'username' => 'fajar_parkir',
            'password' => Hash::make('fajar12345'),
            'is_active' => true,
        ]);

        $response = $this->post(route('parking.login.submit'), [
            'username' => 'fajar_parkir',
            'password' => 'fajar12345',
        ]);

        $response->assertRedirect(route('parking.index'));
        $this->assertTrue(Auth::guard('parking_officer')->check());
        $this->assertEquals($officer->id, Auth::guard('parking_officer')->id());
    }

    public function test_inactive_officer_cannot_login(): void
    {
        ParkingOfficer::create([
            'name' => 'Hendro Nonaktif',
            'username' => 'hendro_parkir',
            'password' => Hash::make('hendro123'),
            'is_active' => false,
        ]);

        $response = $this->from(route('parking.login'))->post(route('parking.login.submit'), [
            'username' => 'hendro_parkir',
            'password' => 'hendro123',
        ]);

        $response->assertRedirect(route('parking.login'));
        $response->assertSessionHasErrors('username');
        $this->assertFalse(Auth::guard('parking_officer')->check());
    }

    public function test_officer_scanner_shows_assigned_location(): void
    {
        $officer = ParkingOfficer::create([
            'name' => 'Joko Petugas',
            'username' => 'joko_kpa',
            'password' => Hash::make('pass123'),
            'is_active' => true,
        ]);
        $officer->locations()->attach([$this->locationA->id]);

        $response = $this->actingAs($officer, 'parking_officer')->get(route('parking.index'));

        $response->assertOk();
        $response->assertSee('Kantong Parkir A (Lapangan Depan)');
        $response->assertSee('Joko Petugas');
    }

    public function test_officer_can_checkin_ticket_at_assigned_location(): void
    {
        $officer = ParkingOfficer::create([
            'name' => 'Slamet',
            'username' => 'slamet_pos',
            'password' => Hash::make('pass123'),
            'is_active' => true,
        ]);
        $officer->locations()->attach([$this->locationA->id]);

        $ticket = ParkingTicket::create([
            'competition_registration_id' => $this->registration->id,
            'parking_location_id' => $this->locationA->id,
            'vehicle_type' => 'r4_car',
            'license_plate' => 'B 1234 ABC',
            'driver_name' => 'Sopir Bus 1',
            'status' => 'booked',
            'is_public' => false,
            'fee_amount' => 0,
            'payment_status' => 'paid',
        ]);

        $response = $this->actingAs($officer, 'parking_officer')->postJson(route('parking.check-in'), [
            'ticket_id' => $ticket->id,
            'location_id' => $this->locationA->id,
        ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);

        $ticket->refresh();
        $this->assertEquals('parked', $ticket->status);
        $this->assertEquals($officer->id, $ticket->checked_by_officer_id);
    }

    public function test_officer_cannot_checkin_ticket_at_unassigned_location(): void
    {
        $officer = ParkingOfficer::create([
            'name' => 'Eko Pos A Only',
            'username' => 'eko_pos_a',
            'password' => Hash::make('pass123'),
            'is_active' => true,
        ]);
        // Only assigned to Location A
        $officer->locations()->attach([$this->locationA->id]);

        $ticket = ParkingTicket::create([
            'competition_registration_id' => $this->registration->id,
            'parking_location_id' => $this->locationB->id,
            'vehicle_type' => 'r4_car',
            'license_plate' => 'F 9999 XYZ',
            'status' => 'booked',
            'is_public' => false,
            'fee_amount' => 0,
            'payment_status' => 'paid',
        ]);

        // Attempt check-in at Location B
        $response = $this->actingAs($officer, 'parking_officer')->postJson(route('parking.check-in'), [
            'ticket_id' => $ticket->id,
            'location_id' => $this->locationB->id,
        ]);

        $response->assertStatus(403);
        $response->assertJson(['success' => false]);
    }

    public function test_officer_can_verify_ticket_by_code_and_scanned_qr_url(): void
    {
        $officer = ParkingOfficer::create([
            'name' => 'Duke Petugas',
            'username' => 'duke',
            'password' => Hash::make('pass123'),
            'is_active' => true,
        ]);
        $officer->locations()->attach([$this->locationA->id]);

        $ticket = ParkingTicket::create([
            'competition_registration_id' => $this->registration->id,
            'parking_location_id' => $this->locationA->id,
            'vehicle_type' => 'r4_car',
            'license_plate' => 'F 1234 FAB',
            'driver_name' => 'Ny. Naura Yusmira',
            'status' => 'booked',
            'is_public' => true,
            'fee_amount' => 10000,
            'payment_method' => 'qris',
            'payment_status' => 'paid',
        ]);

        $this->actingAs($officer, 'parking_officer');

        // 1. Verify dengan Ticket Code (misal manual input: PKR4-SBB4-0001)
        $resCode = $this->postJson(route('parking.verify'), [
            'code' => $ticket->ticket_code,
            'location_id' => $this->locationA->id,
        ]);
        $resCode->assertOk();
        $resCode->assertJson([
            'success' => true,
            'found' => true,
            'ticket' => [
                'ticket_code' => $ticket->ticket_code,
                'license_plate' => 'F 1234 FAB',
            ],
        ]);

        // 2. Verify dengan Scanned Full URL dari QR Code
        $fullQrUrl = route('parking.public-ticket', $ticket->qr_code_token);
        $resUrl = $this->postJson(route('parking.verify'), [
            'code' => $fullQrUrl,
            'location_id' => $this->locationA->id,
        ]);
        $resUrl->assertOk();
        $resUrl->assertJson([
            'success' => true,
            'found' => true,
            'ticket' => [
                'ticket_code' => $ticket->ticket_code,
            ],
        ]);

        // 3. Verify dengan Plat Nomor tanpa spasi
        $resPlate = $this->postJson(route('parking.verify'), [
            'code' => 'f1234fab',
            'location_id' => $this->locationA->id,
        ]);
        $resPlate->assertOk();
        $resPlate->assertJson([
            'success' => true,
            'found' => true,
            'ticket' => [
                'ticket_code' => $ticket->ticket_code,
            ],
        ]);

        // 4. Verify kode palsu
        $resInvalid = $this->postJson(route('parking.verify'), [
            'code' => 'KODE-PALSU-999',
            'location_id' => $this->locationA->id,
        ]);
        $resInvalid->assertStatus(404);
        $resInvalid->assertJson(['found' => false]);
    }

    public function test_officer_can_logout(): void
    {
        $officer = ParkingOfficer::create([
            'name' => 'Doni Petugas',
            'username' => 'doni_parkir',
            'password' => Hash::make('pass123'),
            'is_active' => true,
        ]);

        $this->actingAs($officer, 'parking_officer');
        $this->assertTrue(Auth::guard('parking_officer')->check());

        $response = $this->post(route('parking.logout'));

        $response->assertRedirect(route('parking.login'));
        $this->assertFalse(Auth::guard('parking_officer')->check());
    }

    public function test_unplotted_ticket_is_treated_as_valid_matching_location_while_mismatched_plotted_ticket_warns(): void
    {
        $officer = ParkingOfficer::create([
            'name' => 'Rudi Pos A',
            'username' => 'rudi_pos_a',
            'password' => Hash::make('pass123'),
            'is_active' => true,
        ]);
        $officer->locations()->attach([$this->locationA->id]);

        // 1. Tiket belum di-plot (parking_location_id = null) -> harus valid (is_matching_location = true)
        $unplottedTicket = ParkingTicket::create([
            'competition_registration_id' => $this->registration->id,
            'parking_location_id' => null,
            'vehicle_type' => 'r4_car',
            'license_plate' => 'F 1111 AAA',
            'status' => 'booked',
            'is_public' => false,
            'fee_amount' => 0,
            'payment_status' => 'paid',
        ]);

        $this->actingAs($officer, 'parking_officer')
            ->postJson(route('parking.verify'), [
                'code' => $unplottedTicket->qr_code_token,
                'location_id' => $this->locationA->id,
            ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'is_matching_location' => true,
            ]);

        // 2. Tiket sudah di-plot ke Lokasi B tetapi discan di Lokasi A -> harus memberi peringatan (is_matching_location = false)
        $plottedB = ParkingTicket::create([
            'competition_registration_id' => $this->registration->id,
            'parking_location_id' => $this->locationB->id,
            'vehicle_type' => 'r4_car',
            'license_plate' => 'F 2222 BBB',
            'status' => 'booked',
            'is_public' => false,
            'fee_amount' => 0,
            'payment_status' => 'paid',
        ]);

        $this->actingAs($officer, 'parking_officer')
            ->postJson(route('parking.verify'), [
                'code' => $plottedB->qr_code_token,
                'location_id' => $this->locationA->id,
            ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'is_matching_location' => false,
            ]);
    }

    public function test_officer_can_issue_on_the_spot_ticket_without_driver_name(): void
    {
        $officer = ParkingOfficer::create([
            'name' => 'Petugas Masjid',
            'username' => 'petugas_masjid',
            'password' => Hash::make('pass123'),
            'is_active' => true,
        ]);
        $officer->locations()->attach([$this->locationA->id]);

        $response = $this->actingAs($officer, 'parking_officer')
            ->postJson(route('parking.on-the-spot'), [
                'parking_location_id' => $this->locationA->id,
                'vehicle_type' => 'r4_car',
                'license_plate' => 'F 1876 KN',
                'payment_method' => 'cash',
            ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('parking_tickets', [
            'license_plate' => 'F 1876 KN',
            'driver_name' => 'Pengemudi Umum',
            'status' => 'parked',
        ]);
    }

    public function test_virtual_superuser_panitia_can_issue_pos_ticket_and_checkin_without_fk_error(): void
    {
        $superUser = PmrUserProvider::createSuperUser();

        $posResponse = $this->actingAs($superUser, 'web')
            ->postJson(route('parking.on-the-spot'), [
                'parking_location_id' => $this->locationA->id,
                'vehicle_type' => 'r4_car',
                'license_plate' => 'F 1879 KN',
                'payment_method' => 'cash',
            ]);

        $posResponse->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('parking_tickets', [
            'license_plate' => 'F 1879 KN',
            'checked_by_user_id' => null,
            'status' => 'parked',
        ]);

        $ticket = ParkingTicket::create([
            'competition_registration_id' => $this->registration->id,
            'parking_location_id' => $this->locationA->id,
            'vehicle_type' => 'r4_car',
            'license_plate' => 'F 7777 SU',
            'status' => 'booked',
            'is_public' => false,
            'fee_amount' => 0,
            'payment_status' => 'paid',
        ]);

        $checkInResponse = $this->actingAs($superUser, 'web')
            ->postJson(route('parking.check-in'), [
                'ticket_id' => $ticket->id,
                'location_id' => $this->locationA->id,
            ]);

        $checkInResponse->assertOk()->assertJson(['success' => true]);
    }

    public function test_admin_parking_card_displays_assigned_officer_and_on_the_spot_tickets(): void
    {
        $masjid = ParkingLocation::create([
            'name' => 'Masjid',
            'code' => 'MAS',
            'address' => 'Area Masjid SMAN 1 Ciawi',
            'capacity_r4' => 30,
            'capacity_r2' => 50,
            'status' => 'available',
        ]);

        $duke = ParkingOfficer::create([
            'name' => 'Duke',
            'username' => 'duke_masjid',
            'phone' => '081234567890',
            'password' => Hash::make('pass123'),
            'is_active' => true,
        ]);
        $duke->locations()->attach([$masjid->id]);

        // Duke menerbitkan karcis dadakan di Masjid
        $this->actingAs($duke, 'parking_officer')
            ->postJson(route('parking.on-the-spot'), [
                'parking_location_id' => $masjid->id,
                'vehicle_type' => 'r4_car',
                'license_plate' => 'F 1879 KN',
                'payment_method' => 'cash',
            ])
            ->assertOk();

        // Admin membuka /admin/parking -> nama Duke & rincian karcis dadakan muncul di kartu Masjid
        $this->actingAs($this->admin)
            ->get(route('admin.parking.index'))
            ->assertOk()
            ->assertSee('Petugas Jaga Terdaftar:')
            ->assertSee('Duke')
            ->assertSee('Karcis Dadakan (1)')
            ->assertSee('F 1879 KN')
            ->assertSee('Mobil (R4)')
            ->assertSee('Rp 10.000');
    }

    public function test_newly_created_officer_can_print_on_the_spot_ticket_and_sees_logout_button(): void
    {
        $officer = ParkingOfficer::create([
            'name' => 'Petugas Baru Lapangan',
            'username' => 'petugas_baru_1',
            'password' => Hash::make('rahasia123'),
            'is_active' => true,
        ]);
        $officer->locations()->attach([$this->locationA->id]);

        // Halaman /parkir menampilkan tombol Keluar yang jelas
        $this->actingAs($officer, 'parking_officer')
            ->get(route('parking.index'))
            ->assertOk()
            ->assertSee('Keluar')
            ->assertSee(route('parking.logout'));

        // Petugas baru menerbitkan karcis dadakan
        $issueResponse = $this->actingAs($officer, 'parking_officer')
            ->postJson(route('parking.on-the-spot'), [
                'parking_location_id' => $this->locationA->id,
                'vehicle_type' => 'r4_car',
                'license_plate' => 'F 9988 AB',
                'payment_method' => 'cash',
            ]);

        $issueResponse->assertOk()->assertJsonPath('success', true);
        $ticketId = $issueResponse->json('ticket.id');
        $printUrl = $issueResponse->json('ticket.print_url');

        $this->assertEquals(route('parking.ticket-print', $ticketId), $printUrl);

        // Petugas baru (tanpa login admin/web) bisa membuka halaman cetak karcis barcode!
        $this->actingAs($officer, 'parking_officer')
            ->get($printUrl)
            ->assertOk()
            ->assertSee('E-TIKET PARKIR RESMI')
            ->assertSee('F 9988 AB')
            ->assertSee('Kembali ke Scanner Parkir');

        // Petugas bisa logout ke /parkir/login
        $this->actingAs($officer, 'parking_officer')
            ->post(route('parking.logout'))
            ->assertRedirect(route('parking.login'));

        $this->assertFalse(Auth::guard('parking_officer')->check());
    }

    public function test_admin_can_clear_location_data_and_bulk_delete_officers(): void
    {
        // Buat tiket di lokasi A dan lokasi B
        $ticketA = ParkingTicket::create([
            'parking_location_id' => $this->locationA->id,
            'vehicle_type' => 'r4_car',
            'license_plate' => 'F 1111 AA',
            'driver_name' => 'Sopir A',
            'status' => 'parked',
            'is_public' => true,
            'fee_amount' => 10000,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
        ]);
        $ticketB = ParkingTicket::create([
            'parking_location_id' => $this->locationB->id,
            'vehicle_type' => 'r2_motor',
            'license_plate' => 'F 2222 BB',
            'driver_name' => 'Sopir B',
            'status' => 'parked',
            'is_public' => true,
            'fee_amount' => 3000,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
        ]);

        // Clear Data khusus lokasi A -> tiket A terhapus, tiket B tetap aman
        $this->actingAs($this->admin)
            ->delete(route('admin.parking.locations.clear-data', $this->locationA->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('parking_tickets', ['id' => $ticketA->id]);
        $this->assertDatabaseHas('parking_tickets', ['id' => $ticketB->id]);

        // Bulk delete petugas parkir
        $off1 = ParkingOfficer::create([
            'name' => 'Petugas Hapus 1',
            'username' => 'hapus_1',
            'password' => Hash::make('pass123'),
            'is_active' => true,
        ]);
        $off2 = ParkingOfficer::create([
            'name' => 'Petugas Hapus 2',
            'username' => 'hapus_2',
            'password' => Hash::make('pass123'),
            'is_active' => true,
        ]);
        $offKeep = ParkingOfficer::create([
            'name' => 'Petugas Tetap',
            'username' => 'tetap_1',
            'password' => Hash::make('pass123'),
            'is_active' => true,
        ]);
        $off1->locations()->attach([$this->locationA->id]);

        $this->actingAs($this->admin)
            ->delete(route('admin.parking.officers.destroy-multiple'), [
                'officer_ids' => [$off1->id, $off2->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('parking_officers', ['id' => $off1->id]);
        $this->assertDatabaseMissing('parking_officers', ['id' => $off2->id]);
        $this->assertDatabaseHas('parking_officers', ['id' => $offKeep->id]);
    }
}
