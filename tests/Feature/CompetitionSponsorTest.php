<?php

namespace Tests\Feature;

use App\Models\CompetitionEvent;
use App\Models\CompetitionSponsor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompetitionSponsorTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Admin Sponsor Test',
            'username' => 'admin_sponsor_tester',
            'email' => 'admin_sponsor_tester@pmrwirasmanic.or.id',
            'role' => 'admin',
            'password' => Hash::make('password123'),
        ]);
    }

    private function createActiveEvent(): CompetitionEvent
    {
        return CompetitionEvent::create([
            'title' => 'Sua Bhakti Berkarya IV 2026',
            'slug' => 'sua-bhakti-berkarya-iv-2026',
            'theme' => 'Menyatu dalam Aksi untuk Kemanusiaan',
            'start_date' => now()->addDays(14),
            'end_date' => now()->addDays(15),
            'location' => 'SMAN 1 Ciawi, Kab. Bogor',
            'is_active' => true,
            'is_registration_open' => true,
            'display_mode' => 'active',
        ]);
    }

    public function test_admin_can_crud_competition_sponsors(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        $event = $this->createActiveEvent();

        // 1. Index
        $this->actingAs($admin)
            ->get(route('admin.competition-sponsors.index', ['event_id' => $event->id]))
            ->assertStatus(200)
            ->assertSee('Manajemen Logo Sponsor');

        // 2. Store
        $logo = UploadedFile::fake()->image('pmi_logo.png', 300, 120);
        $this->actingAs($admin)
            ->post(route('admin.competition-sponsors.store'), [
                'competition_event_id' => $event->id,
                'name' => 'PMI Kabupaten Bogor',
                'subtitle' => 'Official Institutional Partner',
                'tier' => CompetitionSponsor::TIER_MAIN,
                'logo_file' => $logo,
                'website_url' => 'https://pmikabbogor.or.id',
                'order_position' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.competition-sponsors.index', ['event_id' => $event->id]))
            ->assertSessionHas('success');

        $sponsor = CompetitionSponsor::first();
        $this->assertNotNull($sponsor);
        $this->assertEquals('PMI Kabupaten Bogor', $sponsor->name);
        $this->assertEquals(CompetitionSponsor::TIER_MAIN, $sponsor->tier);
        $this->assertTrue(Storage::disk('public')->exists($sponsor->logo_path));

        $oldPath = $sponsor->logo_path;

        // 3. Update with new logo
        $newLogo = UploadedFile::fake()->image('pmi_logo_v2.png', 300, 120);
        $this->actingAs($admin)
            ->put(route('admin.competition-sponsors.update', $sponsor->id), [
                'competition_event_id' => $event->id,
                'name' => 'PMI Kab. Bogor Updated',
                'subtitle' => 'Mitra Utama',
                'tier' => CompetitionSponsor::TIER_SUPPORTING,
                'logo_file' => $newLogo,
                'order_position' => 2,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.competition-sponsors.index', ['event_id' => $event->id]));

        $sponsor->refresh();
        $this->assertEquals('PMI Kab. Bogor Updated', $sponsor->name);
        $this->assertFalse(Storage::disk('public')->exists($oldPath));
        $this->assertTrue(Storage::disk('public')->exists($sponsor->logo_path));

        $updatedPath = $sponsor->logo_path;

        // 4. Destroy
        $this->actingAs($admin)
            ->delete(route('admin.competition-sponsors.destroy', $sponsor->id))
            ->assertRedirect(route('admin.competition-sponsors.index', ['event_id' => $event->id]));

        $this->assertDatabaseCount('competition_sponsors', 0);
        $this->assertFalse(Storage::disk('public')->exists($updatedPath));
    }

    public function test_homepage_displays_scheduled_competition_and_active_sponsors_above_program_unggulan(): void
    {
        $event = $this->createActiveEvent();

        CompetitionSponsor::create([
            'competition_event_id' => $event->id,
            'name' => 'Bank BJB Cab. Bogor',
            'subtitle' => 'Official Banking Sponsor',
            'tier' => CompetitionSponsor::TIER_MAIN,
            'logo_path' => '/mockups/logo.png',
            'order_position' => 1,
            'is_active' => true,
        ]);

        CompetitionSponsor::create([
            'competition_event_id' => $event->id,
            'name' => 'AquaPure Mineral',
            'subtitle' => 'Official Drink',
            'tier' => CompetitionSponsor::TIER_SUPPORTING,
            'logo_path' => '/mockups/logo.png',
            'order_position' => 2,
            'is_active' => true,
        ]);

        CompetitionSponsor::create([
            'competition_event_id' => $event->id,
            'name' => 'Sponsor Nonaktif Hidden',
            'tier' => CompetitionSponsor::TIER_SUPPORTING,
            'logo_path' => '/mockups/logo.png',
            'order_position' => 3,
            'is_active' => false,
        ]);

        $response = $this->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee('Informasi &amp; Pengumuman Kegiatan Lomba', false);
        $response->assertSee('Sua Bhakti Berkarya IV 2026');
        $response->assertSee('Bank BJB Cab. Bogor');
        $response->assertSee('AquaPure Mineral');
        $response->assertDontSee('Sponsor Nonaktif Hidden');

        $html = $response->getContent();
        $this->assertLessThan(
            strpos($html, 'Program Unggulan PMR Wira'),
            strpos($html, 'id="pengumuman-lomba"'),
            'Section pengumuman lomba harus berada di atas section Program Unggulan PMR Wira.'
        );
    }

    public function test_homepage_hides_competition_section_when_no_active_scheduled_event(): void
    {
        $response = $this->get(route('home'));

        $response->assertStatus(200);
        $response->assertDontSee('id="pengumuman-lomba"', false);
    }

    public function test_lomba_page_displays_active_sponsors_above_mata_lomba_section(): void
    {
        $event = $this->createActiveEvent();

        CompetitionSponsor::create([
            'competition_event_id' => $event->id,
            'name' => 'Sponsor Resmi Lomba',
            'subtitle' => 'Official Partner',
            'tier' => CompetitionSponsor::TIER_MAIN,
            'logo_path' => '/mockups/logo.png',
            'order_position' => 1,
            'is_active' => true,
        ]);

        CompetitionSponsor::create([
            'competition_event_id' => $event->id,
            'name' => 'Sponsor Nonaktif Lomba',
            'tier' => CompetitionSponsor::TIER_SUPPORTING,
            'logo_path' => '/mockups/logo.png',
            'order_position' => 2,
            'is_active' => false,
        ]);

        $response = $this->get(route('lomba.index'));

        $response->assertStatus(200);
        $response->assertSee('Sponsor Resmi Lomba');
        $response->assertDontSee('Sponsor Nonaktif Lomba');

        $html = $response->getContent();
        $this->assertLessThan(
            strpos($html, 'Mata Lomba yang Dipertandingkan'),
            strpos($html, 'id="sponsor-lomba"'),
            'Section sponsor harus berada di atas section Mata Lomba yang Dipertandingkan.'
        );
    }
}
