<?php

namespace Tests\Feature\Web;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CanonicalHostRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_www_host_redirects_to_canonical_host(): void
    {
        config(['app.url' => 'https://nbtech.pt']);

        $response = $this->get('http://www.nbtech.pt/servicos?x=1');

        $response->assertStatus(301);
        $response->assertRedirect('https://nbtech.pt/servicos?x=1');
    }

    public function test_canonical_host_is_not_redirected(): void
    {
        config(['app.url' => 'https://nbtech.pt']);

        $this->get('http://nbtech.pt/')->assertOk();
    }
}
