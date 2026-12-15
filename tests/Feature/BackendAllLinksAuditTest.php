<?php

namespace Tests\Feature;

use App\Models\Advisor;
use App\Models\CompetitionCategory;
use App\Models\CompetitionEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

class BackendAllLinksAuditTest extends TestCase
{
    use RefreshDatabase;

    private function seedSuperUser(): User
    {
        return User::create([
            'name' => 'Super User Audit',
            'username' => 'admin',
            'email' => 'nazwagraha@gmail.com',
            'password' => Hash::make('secret123'),
            'role' => 'superuser',
        ]);
    }

    private function seedAdvisor(): Advisor
    {
        return Advisor::create([
            'name' => 'Pembina Audit',
            'nip' => '198001012005011001',
            'email' => 'pembina_audit@example.com',
            'password' => Hash::make('secret123'),
            'is_active' => true,
        ]);
    }

    public function test_all_blade_route_references_in_backend_views_exist(): void
    {
        $viewDirs = [
            resource_path('views/layouts/admin.blade.php'),
            resource_path('views/admin'),
            resource_path('views/jury'),
            resource_path('views/parking'),
        ];

        $missingRoutes = [];

        foreach ($viewDirs as $target) {
            $files = [];
            if (is_file($target)) {
                $files[] = $target;
            } elseif (is_dir($target)) {
                $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($target));
                foreach ($iterator as $file) {
                    if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
                        $files[] = $file->getPathname();
                    }
                }
            }

            foreach ($files as $filePath) {
                $content = file_get_contents($filePath) ?: '';
                if (preg_match_all("/route\(\s*['\"]([a-zA-Z0-9_.-]+)['\"]/", $content, $matches)) {
                    foreach (array_unique($matches[1]) as $routeName) {
                        if (! Route::has($routeName)) {
                            $relative = str_replace(base_path().'/', '', $filePath);
                            $missingRoutes[] = "{$relative} -> route('{$routeName}')";
                        }
                    }
                }
            }
        }

        $this->assertEmpty(
            $missingRoutes,
            "Ditemukan referensi route() yang tidak terdaftar (berpotensi HTTP 500):\n".implode("\n", $missingRoutes)
        );
    }

    public function test_all_parameterless_backend_get_routes_return_no_500_404_or_403_for_superuser_and_advisor(): void
    {
        $event = CompetitionEvent::create([
            'title' => 'Sua Bhakti Berkarya Audit',
            'slug' => 'sbb-audit-2026',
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

        $superuser = $this->seedSuperUser();
        $advisor = $this->seedAdvisor();

        $skipUris = [
            'admin/clear-cache',
            'admin/login',
            'admin/aktivasi-akun',
            'admin/lupa-password',
            'juri/login',
            'juri/ganti-password-pertama',
            'parkir/login',
        ];

        $routesToCheck = [];
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (! in_array('GET', $route->methods(), true)) {
                continue;
            }
            if (str_contains($uri, '{')) {
                continue;
            }
            if (! str_starts_with($uri, 'admin') && ! str_starts_with($uri, 'juri') && ! str_starts_with($uri, 'parkir')) {
                continue;
            }
            if (in_array($uri, $skipUris, true)) {
                continue;
            }
            $routesToCheck[] = '/'.$uri;
        }

        $routesToCheck = array_values(array_unique($routesToCheck));
        $failures = [];

        foreach (['superuser' => $superuser, 'advisor' => $advisor] as $actorLabel => $actor) {
            foreach ($routesToCheck as $uri) {
                // Pembina (Advisor) tidak login sebagai User juri portal (juri/* khusus User jury/admin/superuser)
                if ($actorLabel === 'advisor' && str_starts_with($uri, '/juri')) {
                    continue;
                }

                $response = $this->actingAs($actor)->get($uri);
                $status = $response->getStatusCode();

                if (in_array($status, [403, 404, 500], true) || $status >= 500) {
                    $exceptionMsg = $response->exception ? (' :: '.get_class($response->exception).': '.$response->exception->getMessage()) : '';
                    $failures[] = "[{$actorLabel}] GET {$uri} => HTTP {$status}{$exceptionMsg}";
                }
            }
        }

        $this->assertEmpty(
            $failures,
            "Ditemukan route backend dengan error 500/404/403:\n".implode("\n", $failures)
        );
    }

    public function test_all_sidebar_links_on_admin_dashboard_return_no_500_404_or_403(): void
    {
        $superuser = $this->seedSuperUser();

        $dashboardRes = $this->actingAs($superuser)->get(route('admin.dashboard'));
        $dashboardRes->assertOk();

        $html = $dashboardRes->getContent();
        preg_match_all('/href=["\']([^"\']+)["\']/', $html, $matches);

        $links = [];
        foreach (array_unique($matches[1] ?? []) as $href) {
            if (str_starts_with($href, '#') || str_starts_with($href, 'javascript:') || str_starts_with($href, 'mailto:')) {
                continue;
            }
            $path = parse_url($href, PHP_URL_PATH) ?: '';
            $query = parse_url($href, PHP_URL_QUERY);
            if (! str_starts_with($path, '/admin')) {
                continue;
            }
            if (str_contains($path, 'clear-cache') || str_contains($path, 'logout')) {
                continue;
            }
            $links[] = $query ? "{$path}?{$query}" : $path;
        }

        $links = array_values(array_unique($links));
        $this->assertNotEmpty($links, 'Tidak ada link /admin yang ditemukan pada sidebar dashboard.');

        $failures = [];
        foreach ($links as $url) {
            $res = $this->actingAs($superuser)->get($url);
            $status = $res->getStatusCode();
            if (in_array($status, [403, 404, 500], true) || $status >= 500) {
                $exceptionMsg = $res->exception ? (' :: '.get_class($res->exception).': '.$res->exception->getMessage()) : '';
                $failures[] = "GET {$url} => HTTP {$status}{$exceptionMsg}";
            }
        }

        $this->assertEmpty(
            $failures,
            "Ditemukan link sidebar dashboard yang error 500/404/403:\n".implode("\n", $failures)
        );
    }
}
