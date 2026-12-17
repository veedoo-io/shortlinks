<?php

namespace Tests\Feature;

use App\Models\Url\Link;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShortlinkAllowedHostsTest extends TestCase
{
    use RefreshDatabase;

    public function test_any_host_is_accepted_when_no_allow_list_is_configured(): void
    {
        $this->post('/url', ['url' => 'https://anything.example.org/x'])->assertStatus(200);
        $this->post('/url', ['url' => 'ftp://files.example.org/x'])->assertStatus(200);
    }

    public function test_the_allow_list_is_parsed_from_the_environment(): void
    {
        $name = 'SHORTLINKS_ALLOWED_HOSTS';
        $value = ' EUvsDisinfo.eu , *.Example.com,, ';
        $previous = [getenv($name), $_ENV[$name] ?? null, $_SERVER[$name] ?? null];

        putenv("$name=$value");
        $_ENV[$name] = $value;
        $_SERVER[$name] = $value;

        try {
            $config = require base_path('config/shortlinks.php');
        } finally {
            $previous[0] === false ? putenv($name) : putenv("$name={$previous[0]}");
            if ($previous[1] === null) {
                unset($_ENV[$name]);
            } else {
                $_ENV[$name] = $previous[1];
            }
            if ($previous[2] === null) {
                unset($_SERVER[$name]);
            } else {
                $_SERVER[$name] = $previous[2];
            }
        }

        $this->assertSame(['euvsdisinfo.eu', '*.example.com'], $config['allowed_hosts']);
    }

    public function test_a_listed_host_is_accepted(): void
    {
        config(['shortlinks.allowed_hosts' => ['euvsdisinfo.eu', '*.example.com']]);

        $this->post('/url', ['url' => 'https://euvsdisinfo.eu/report/x/'])->assertStatus(200);
        $this->post('/url', ['url' => 'http://EUvsDisinfo.eu/other'])->assertStatus(200);
        $this->post('/url', ['url' => 'https://www.example.com/a'])->assertStatus(200);
        $this->post('/url', ['url' => 'https://a.b.example.com/a'])->assertStatus(200);
        $this->post('/url', ['url' => 'https://euvsdisinfo.eu./report'])->assertStatus(200);
        $this->post('/url', ['url' => 'https://www.example.com./report'])->assertStatus(200);
    }

    public function test_a_host_that_is_not_listed_is_rejected(): void
    {
        config(['shortlinks.allowed_hosts' => ['euvsdisinfo.eu', '*.example.com']]);

        $rejected = [
            'https://evil.test/page',
            // a wildcard covers subdomains only, not the domain itself
            'https://example.com/a',
            // look-alikes of listed hosts
            'https://evilexample.com/a',
            'https://euvsdisinfo.eu.evil.test/a',
            'https://www.euvsdisinfo.eu/a',
            // the real host comes after the "@"
            'https://euvsdisinfo.eu@evil.test/a',
        ];

        foreach ($rejected as $url) {
            $this->post('/url', ['url' => $url])
                ->assertStatus(422)
                ->assertJsonPath('success', false);
        }

        $this->assertSame(0, Link::query()->count());
    }

    public function test_only_http_and_https_are_accepted_with_an_allow_list(): void
    {
        config(['shortlinks.allowed_hosts' => ['euvsdisinfo.eu']]);

        $this->post('/url', ['url' => 'ftp://euvsdisinfo.eu/file'])->assertStatus(422);
        $this->post('/url', ['url' => 'javascript://euvsdisinfo.eu/%0Aalert(1)'])->assertStatus(422);

        $this->assertSame(0, Link::query()->count());
    }

    public function test_an_invalid_url_is_still_a_validation_error_with_an_allow_list(): void
    {
        config(['shortlinks.allowed_hosts' => ['euvsdisinfo.eu']]);

        $this->postJson('/url', [])->assertStatus(422)->assertJsonValidationErrors('url');
        $this->postJson('/url', ['url' => 'not a url'])->assertStatus(422);
        $this->postJson('/url', ['url' => ['https://euvsdisinfo.eu/']])
            ->assertStatus(422)
            ->assertJsonValidationErrors('url');
    }

    public function test_a_url_that_cannot_be_parsed_is_rejected_with_an_allow_list(): void
    {
        config(['shortlinks.allowed_hosts' => ['euvsdisinfo.eu']]);

        // parse_url() returns false for a port above 65535
        $this->postJson('/url', ['url' => 'https://euvsdisinfo.eu:99999/'])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertSame(0, Link::query()->count());
    }

    public function test_an_http_url_without_a_host_is_rejected_with_an_allow_list(): void
    {
        config(['shortlinks.allowed_hosts' => ['euvsdisinfo.eu']]);

        // parse_url() gives a scheme and a path but no host
        $this->postJson('/url', ['url' => 'https:/path'])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertSame(0, Link::query()->count());
    }

    public function test_existing_links_to_a_host_that_is_not_listed_still_redirect(): void
    {
        config(['utm.include' => false]);

        $keyUrl = $this->post('/url', ['url' => 'https://evil.test/page'])->json('data.key_url');

        config(['shortlinks.allowed_hosts' => ['euvsdisinfo.eu']]);

        $this->get('/'.$keyUrl)->assertStatus(301)->assertRedirect('https://evil.test/page');
    }
}
