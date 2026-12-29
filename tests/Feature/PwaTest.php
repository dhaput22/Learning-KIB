<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_offline_page_is_public(): void
    {
        $this->get('/offline')->assertOk()->assertSee('Kamu sedang offline');
    }

    public function test_service_worker_is_served_from_root_scope(): void
    {
        if (! is_file(public_path('build/sw.js'))) {
            $this->markTestSkipped('Jalankan `npm run build` dulu.');
        }

        $this->get('/sw.js')
            ->assertOk()
            ->assertHeader('Service-Worker-Allowed', '/')
            ->assertHeader('Content-Type', 'application/javascript; charset=utf-8');
    }

    public function test_app_links_web_manifest(): void
    {
        $this->get('/')->assertSee('href="/manifest.webmanifest"', false);
        if (is_file(public_path('build/manifest.webmanifest'))) {
            $this->get('/manifest.webmanifest')->assertOk()->assertHeader('Content-Type', 'application/manifest+json');
        }
    }

    public function test_pwa_files_do_not_start_a_session(): void
    {
        // Service worker menyimpan file ini di cache bersama, jadi cookie sesi tidak boleh ikut terbawa.
        foreach (['/offline', '/sw.js', '/manifest.webmanifest'] as $path) {
            $this->assertSame([], $this->get($path)->headers->getCookies(), $path);
        }
    }
}
