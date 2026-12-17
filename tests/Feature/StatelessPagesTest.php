<?php

namespace Tests\Feature;

use Tests\TestCase;

class StatelessPagesTest extends TestCase
{
    public function test_the_status_page_sets_no_cookies(): void
    {
        $response = $this->get('/status/check');

        $response->assertStatus(200);
        $this->assertSame([], $response->headers->getCookies());
    }

    public function test_the_start_page_sets_no_cookies(): void
    {
        $response = $this->get('/');

        $response->assertStatus(301);
        $this->assertSame([], $response->headers->getCookies());
    }
}
