<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProxyTest extends TestCase
{
    use RefreshDatabase;

    public function test_links_use_https_behind_herd_share(): void
    {
        $this->get('/login', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'abc.sharedwithexpose.com', 'X-Forwarded-Port' => '443'])
            ->assertOk()
            ->assertSee('https://abc.sharedwithexpose.com', false)
            ->assertDontSee('http://abc.sharedwithexpose.com', false)
            ->assertSee('/manifest.webmanifest', false);
    }

    public function test_manifest_has_its_content_type(): void
    {
        $r = $this->get('/manifest.webmanifest')->assertOk();
        $this->assertSame('application/manifest+json', $r->headers->get('Content-Type'));
        $this->assertSame('Sparkhouse', json_decode($r->streamedContent() ?: file_get_contents($r->getFile()->getPathname()), true)['name']);
    }
}
