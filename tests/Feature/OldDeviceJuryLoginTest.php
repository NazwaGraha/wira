<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OldDeviceJuryLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_jury_login_page_sends_no_store_headers_and_old_browser_fallbacks(): void
    {
        $this->get('/juri')
            ->assertRedirect(route('jury.login'));

        $response = $this->get(route('jury.login'));

        $response->assertOk()
            ->assertSee('autocapitalize="none"', false)
            ->assertSee('autocorrect="off"', false)
            ->assertSee('toggleJuryPassword()', false)
            ->assertSee('jury-fallback-card', false);

        $cacheControl = strtolower((string) $response->headers->get('Cache-Control', ''));
        $this->assertStringContainsString('no-store', $cacheControl);
    }

    public function test_jury_can_login_even_with_old_phone_keyboard_spaces_and_capitalization(): void
    {
        $jury = User::create([
            'name' => 'Juri HP Jadul',
            'username' => 'juri_tandu1',
            'email' => 'juri_tandu1@example.com',
            'password' => Hash::make('123456'),
            'role' => 'jury',
            'must_change_password' => false,
        ]);

        // Simulasikan keyboard HP jadul: huruf kapital otomatis + spasi di belakang + zero-width space
        $response = $this->post(route('jury.login.submit'), [
            'username' => "  Juri_Tandu1\u{200B} ",
            'password' => '123456 ',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('jury.dashboard'));
        $this->assertAuthenticatedAs($jury);
    }
}
