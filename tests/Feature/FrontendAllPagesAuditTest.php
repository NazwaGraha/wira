<?php

namespace Tests\Feature;

use App\Models\CompetitionCategory;
use App\Models\CompetitionEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class FrontendAllPagesAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_public_get_pages_return_no_500_404_or_403_and_include_security_headers(): void
    {
        $event = CompetitionEvent::create([
            'title' => 'Sua Bhakti Berkarya IV 2026',
            'slug' => 'sbb-iv-2026-audit',
            'is_active' => true,
        ]);

        CompetitionCategory::create([
            'competition_event_id' => $event->id,
            'name' => 'Pertolongan Pertama',
            'code' => 'LPP-MADYA-PA',
            'level' => 'Madya',
            'gender_category' => 'Putra',
            'scoring_type' => 'standard_time',
            'is_active' => true,
        ]);

        $publicUris = [];
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (! in_array('GET', $route->methods(), true)) {
                continue;
            }
            if (str_contains($uri, '{')) {
                continue;
            }
            // Lewati route yang memang khusus authenticated backend/member/participant/api/internal
            if (preg_match('#^(admin|juri|parkir|api|member|peserta|up|_ignition|sanctum|storage)#', $uri)) {
                continue;
            }
            $publicUris[] = '/'.ltrim($uri, '/');
        }

        $publicUris = array_values(array_unique($publicUris));
        $this->assertNotEmpty($publicUris);

        $failures = [];
        foreach ($publicUris as $uri) {
            $res = $this->get($uri);
            $status = $res->getStatusCode();

            if (in_array($status, [403, 404, 500], true) || $status >= 500) {
                $exceptionMsg = $res->exception ? (' :: '.get_class($res->exception).': '.$res->exception->getMessage()) : '';
                $failures[] = "GET {$uri} => HTTP {$status}{$exceptionMsg}";
            }
        }

        $this->assertEmpty(
            $failures,
            "Ditemukan halaman publik yang error 500/404/403:\n".implode("\n", $failures)
        );

        // Verifikasi HTTP Security Headers terpasang pada respons utama
        $homeRes = $this->get('/');
        $homeRes->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');
    }
}
