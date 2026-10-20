<?php

namespace Tests\Feature;

use Tests\TestCase;

class DocsAccessTest extends TestCase
{
    public function test_can_access_interactive_docs(): void
    {
        $response = $this->get('/docs');
        $response->assertStatus(200);
        $this->assertStringContainsString('Buku Panduan Pengguna CBT Terpadu', file_get_contents($response->getFile()->getPathname()));
    }

    public function test_can_access_docs_image_asset_directly_and_via_fallback(): void
    {
        // Akses via path lengkap /docs/assets/...
        $response1 = $this->get('/docs/assets/guest/01_login_page.png');
        $response1->assertStatus(200);
        $this->assertEquals('image/png', $response1->headers->get('Content-Type'));

        // Akses via fallback /assets/...
        $response2 = $this->get('/assets/guest/01_login_page.png');
        $response2->assertStatus(200);
        $this->assertEquals('image/png', $response2->headers->get('Content-Type'));
    }

    public function test_can_access_role_pdf_via_docs_route(): void
    {
        $response = $this->get('/docs/PANDUAN_SISWA.pdf');
        $response->assertStatus(200);
        $this->assertEquals('application/pdf', $response->headers->get('Content-Type'));
    }

    public function test_can_access_screenshots_gallery_and_fallback_assets(): void
    {
        $response = $this->get('/screenshots');
        $response->assertStatus(200);
        $this->assertStringContainsString('Galeri Tangkapan Layar Lengkap', file_get_contents($response->getFile()->getPathname()));

        // Akses via fallback /desktop/...
        $responseDesktop = $this->get('/desktop/guest/01_login_page.png');
        $responseDesktop->assertStatus(200);
        $this->assertEquals('image/png', $responseDesktop->headers->get('Content-Type'));
    }

    public function test_prevents_directory_traversal(): void
    {
        $response = $this->get('/docs/../../.env');
        $response->assertStatus(404);
    }
}
