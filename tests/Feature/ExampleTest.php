<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_start_page_redirects_to_the_main_site(): void
    {
        $response = $this->get('/');

        $response->assertStatus(301);
        $response->assertRedirect(env('REDIRECT_URL', 'https://euvsdisinfo.eu'));
    }
}
