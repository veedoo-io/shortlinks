<?php

namespace Tests\Feature;

use App\Models\Url\Link;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShortlinkSecretTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-secret-value';

    public function test_an_empty_secret_counts_as_not_configured(): void
    {
        config(['shortlinks.api_secret' => '']);

        $this->post('/url', ['url' => 'https://example.com/page'])->assertStatus(200);
    }

    public function test_a_request_without_the_secret_is_rejected_when_one_is_configured(): void
    {
        config(['shortlinks.api_secret' => self::SECRET]);

        // WordPress sends a plain form post, so the answer must be JSON without an Accept header.
        $response = $this->post('/url', ['url' => 'https://example.com/page']);

        $response->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Unauthorized');

        $this->assertSame(0, Link::query()->count());
    }

    public function test_a_request_with_a_wrong_secret_is_rejected(): void
    {
        config(['shortlinks.api_secret' => self::SECRET]);

        $this->post('/url', ['url' => 'https://example.com/page'], ['X-Shortlinks-Secret' => 'wrong'])
            ->assertStatus(401);

        $this->post('/url', ['url' => 'https://example.com/page'], ['X-Shortlinks-Secret' => ''])
            ->assertStatus(401);

        $this->assertSame(0, Link::query()->count());
    }

    public function test_a_request_with_the_secret_creates_the_link(): void
    {
        config(['shortlinks.api_secret' => self::SECRET]);

        $this->post('/url', ['url' => 'https://example.com/page'], ['X-Shortlinks-Secret' => self::SECRET])
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertSame(1, Link::query()->count());
    }

    public function test_existing_links_redirect_without_the_secret(): void
    {
        config(['shortlinks.api_secret' => self::SECRET, 'utm.include' => false]);

        $keyUrl = $this->post('/url', ['url' => 'https://example.com/page'], ['X-Shortlinks-Secret' => self::SECRET])
            ->json('data.key_url');

        $this->get('/'.$keyUrl)->assertStatus(301)->assertRedirect('https://example.com/page');
    }

    public function test_requests_without_the_secret_do_not_use_up_the_rate_limit(): void
    {
        config(['shortlinks.api_secret' => self::SECRET, 'shortlinks.create_rate_limit' => 2]);

        for ($i = 1; $i <= 5; $i++) {
            $this->post('/url', ['url' => 'https://example.com/page'])->assertStatus(401);
        }

        $this->post('/url', ['url' => 'https://example.com/page'], ['X-Shortlinks-Secret' => self::SECRET])
            ->assertStatus(200);
    }
}
