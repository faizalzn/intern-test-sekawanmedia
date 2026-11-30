<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProxyTest extends TestCase
{
    public function test_urls_follow_https_and_host_from_tunnel_headers(): void
    {
        $this->get('/login', [
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'demo.trycloudflare.com',
            'X-Forwarded-Port' => '443',
        ])
            ->assertOk()
            ->assertSee('https://demo.trycloudflare.com/build/assets/', false) // CSS/JS
            ->assertSee('action="https://demo.trycloudflare.com/login"', false) // form
            ->assertDontSee('http://localhost', false);
    }
}
