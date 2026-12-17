<?php

namespace Tests\Feature;

use App\Models\Url\Link;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\LoadsShortlinksConfigWithEnv;
use Tests\TestCase;

class ShortlinkRateLimitTest extends TestCase
{
    use LoadsShortlinksConfigWithEnv;
    use RefreshDatabase;

    public function test_a_link_is_created(): void
    {
        $response = $this->post('/url', ['url' => 'https://example.com/page', 'author_name' => 'editor']);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.original_url', 'https://example.com/page');

        $this->assertDatabaseHas('links', ['original_url' => 'https://example.com/page']);
    }

    public function test_creating_links_is_rate_limited(): void
    {
        config(['shortlinks.create_rate_limit' => 3]);

        for ($i = 1; $i <= 3; $i++) {
            $this->post('/url', ['url' => "https://example.com/page-$i"])->assertStatus(200);
        }

        $this->post('/url', ['url' => 'https://example.com/page-4'])
            ->assertStatus(429)
            ->assertJsonPath('success', false)
            ->assertHeader('Retry-After');

        $this->assertSame(3, Link::query()->count());

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
            ->post('/url', ['url' => 'https://example.com/page-5'])
            ->assertStatus(200);

        $this->assertSame(4, Link::query()->count());
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function rateLimitEnvValues(): array
    {
        return [
            'positive' => ['5', 5],
            'zero' => ['0', 30],
            'negative' => ['-5', 30],
            'non-numeric' => ['abc', 30],
        ];
    }

    #[DataProvider('rateLimitEnvValues')]
    public function test_the_rate_limit_config_falls_back_for_invalid_values(string $value, int $expected): void
    {
        $config = $this->loadShortlinksConfigWithEnv('SHORTLINKS_CREATE_RATE_LIMIT', $value);

        $this->assertSame($expected, $config['create_rate_limit']);
    }

    public function test_following_a_short_link_is_not_rate_limited(): void
    {
        config(['shortlinks.create_rate_limit' => 1, 'utm.include' => false]);

        $keyUrl = $this->post('/url', ['url' => 'https://example.com/page'])
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->json('data.key_url');

        $this->assertIsString($keyUrl);
        $this->assertNotSame('', $keyUrl);

        for ($i = 1; $i <= 5; $i++) {
            $this->get('/'.$keyUrl)
                ->assertStatus(301)
                ->assertRedirect('https://example.com/page');
        }
    }
}
