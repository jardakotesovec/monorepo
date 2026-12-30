<?php

namespace Tests\Feature\Background;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Http\Middleware\RequireHttps;
use Pkp\Core\Providers\OperationServiceProvider;
use Pkp\Core\Support\ErrorSummary;
use Pkp\Core\Support\TrustedHosts;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class OperationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_health_check_tells_when_files_cannot_be_stored(): void
    {
        Storage::fake('local');
        $public = Storage::fake('public');
        $this->get('/up')->assertOk();

        chmod($public->path(''), 0500);
        $this->withoutExceptionHandling();
        config(['app.debug' => false]);

        try {
            $this->get('/up')->assertServerError();
        } finally {
            chmod($public->path(''), 0700);
        }
    }

    public function test_the_hosts_of_the_site_are_trusted(): void
    {
        config(['app.url' => 'https://example.org/ojs', 'pkp.journal_urls' => ['physics' => 'https://physics.org'], 'pkp.trusted_hosts' => ['www.example.org']]);
        $this->assertSame(['^example\.org$', '^physics\.org$', '^www\.example\.org$'], TrustedHosts::patterns());

        config(['pkp.trusted_hosts' => ['*']]);
        $this->assertSame([], TrustedHosts::patterns());
    }

    public function test_visitors_are_sent_to_https(): void
    {
        $visit = fn (string $url, array $server = []) => (new RequireHttps)->handle(Request::create($url, server: $server), fn () => response('page'));

        $this->assertSame('page', $visit('http://example.org/a?b=1')->getContent());

        config(['pkp.force_https' => true]);
        $this->assertSame('https://example.org/a?b=1', $visit('http://example.org/a?b=1')->headers->get('Location'));
        $this->assertSame('page', $visit('https://example.org/a')->getContent());
        $this->assertSame('page', $visit('http://example.org/a', ['HTTP_X_FORWARDED_PROTO' => 'https'])->getContent());
    }

    public function test_links_are_https_if_the_address_of_the_site_is(): void
    {
        $this->assertSame('http://localhost/index/login', route('site.login'));

        config(['app.url' => 'https://localhost']);
        (new OperationServiceProvider($this->app))->boot();
        $this->assertSame('https://localhost/index/login', route('site.login'));
    }

    public function test_other_services_learn_who_is_calling(): void
    {
        Http::fake();
        Http::get('https://example.org');

        Http::assertSent(fn ($request) => $request->hasHeader('User-Agent', 'ojs2/'.config('pkp.version')));
    }

    public function test_an_error_is_shown_without_the_values_of_the_statement(): void
    {
        $text = "Illuminate\\Database\\QueryException: SQLSTATE[23505]: Unique violation (Connection: pgsql, SQL: insert into users values ('\$2y\$secret'))\n#0 file.php";

        $this->assertSame('Illuminate\Database\QueryException: SQLSTATE[23505]: Unique violation', ErrorSummary::fromText($text));
    }
}
