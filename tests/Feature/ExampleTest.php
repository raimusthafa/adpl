<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example verifying the responsive catalog page responds with 200 OK.
     */
    public function test_catalog_page_returns_a_successful_response(): void
    {
        $response = $this->get('/catalog');

        $response->assertStatus(200);
        $response->assertSee('TelU-Marketplace');
    }
}
