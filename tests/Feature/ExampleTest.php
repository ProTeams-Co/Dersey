<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     *
     * "/" itself now redirects (302, to /ar or /en — see
     * tests/Feature/LocalizationTest.php) as of Batch 1.3, so this asserts
     * against a route that actually renders a page instead. Needs a
     * migrated database since Batch 4.1 - /ar's header/footer/mobile-nav
     * now query the real `categories` table (NavigationService), not a
     * static placeholder array.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/ar');

        $response->assertStatus(200);
    }
}
