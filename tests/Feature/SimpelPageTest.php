<?php

namespace Tests\Feature;

use App\Models\Menu;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SimpelPageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_simpel_page_renders_successfully_with_seven_services(): void
    {
        $response = $this->get('/layanan/simpel');

        $response->assertStatus(200);
        $content = $response->getContent();

        $this->assertStringContainsString('Aplikasi Pelayanan', $content);
        $this->assertStringContainsString('SILAYAN MLARAK', $content);

        // Verify all 7 service codes and titles from doc/rancangan-simple.docx
        $expectedServices = [
            'KLH' => 'Pencatatan Kelahiran',
            'KK' => 'Pencetakan Kartu Keluarga',
            'PND' => 'Pindah Antar Kecamatan',
            'KMT' => 'Pencatatan Kematian',
            'DSN' => 'Rekomendasi Dispensasi Nikah',
            'SKTM' => 'Rekomendasi SKTM',
            'LGS' => 'Legalisasi Model C PNS',
        ];

        foreach ($expectedServices as $code => $title) {
            $this->assertStringContainsString($code, $content, "Service code {$code} should be rendered");
            $this->assertStringContainsString($title, $content, "Service title {$title} should be rendered");
        }
    }

    public function test_simpel_shortcut_routes_redirect_to_main_page(): void
    {
        $this->get('/simpel')->assertRedirect('/layanan/simpel');
        $this->get('/pelayanan/simpel')->assertRedirect('/layanan/simpel');
    }

    public function test_layanan_menu_and_page_expose_simpel_link(): void
    {
        Cache::forget('nav_menus');

        $simpelMenu = Menu::where('slug', 'aplikasi-pelayanan-simpel')->first();
        $this->assertNotNull($simpelMenu, 'Submenu Aplikasi Pelayanan Simpel should exist');
        $this->assertEquals('/layanan/simpel', $simpelMenu->url);

        $homeResponse = $this->get('/');
        $homeResponse->assertStatus(200);
        $this->assertStringContainsString('/layanan/simpel', $homeResponse->getContent());

        $servicesResponse = $this->get('/layanan');
        $servicesResponse->assertStatus(200);
        $this->assertStringContainsString('Aplikasi Pelayanan Simpel', $servicesResponse->getContent());
        $this->assertStringContainsString('/layanan/simpel', $servicesResponse->getContent());
    }

    public function test_simpel_page_uses_pwa_app_shell_and_manifest(): void
    {
        $response = $this->get('/layanan/simpel');
        $response->assertStatus(200);
        $content = $response->getContent();

        $this->assertStringContainsString('rel="manifest" href="/simpel-manifest.webmanifest"', $content);
        $this->assertStringContainsString('apple-mobile-web-app-capable', $content);
        $this->assertStringContainsString('/sw-simpel.js', $content);
        $this->assertStringContainsString('fixed bottom-0 inset-x-0', $content);
        $this->assertStringNotContainsString('<aside', $content);
        $this->assertStringNotContainsString('Cari layanan Simpel', $content);
        $this->assertStringNotContainsString('Keluaran Layanan', $content);
        $this->assertStringNotContainsString('Waktu SPP', $content);
        $this->assertStringNotContainsString('triggerInstall()', $content);
        $this->assertStringNotContainsString('Gratis', $content);
        $this->assertStringContainsString('Urus layanan kecamatan tanpa antre berulang', $content);
        $this->assertStringContainsString('Pelayanan Kecamatan Digital', $content);
        $this->assertStringContainsString('Verifikasi<br>di loket', $content);
        $this->assertStringContainsString('Mengapa dokumen asli tetap dibawa?', $content);
        $this->assertStringContainsString('hidden sm:block text-[11px] text-rose-100/80', $content);

        $this->assertFileExists(public_path('simpel-manifest.webmanifest'));
        $this->assertFileExists(public_path('sw-simpel.js'));
        $this->assertFileExists(public_path('images/simpel-icon-192.png'));
        $this->assertFileExists(public_path('images/simpel-icon-512.png'));
    }
}

