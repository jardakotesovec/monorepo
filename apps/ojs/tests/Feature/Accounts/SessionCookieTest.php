<?php

namespace Tests\Feature\Accounts;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\User;
use Tests\RefreshDatabase;
use Tests\TestCase;

/** Several requests of one browser that are under way at the same time. Each says with which cookie it was sent. */
final class SessionCookieTest extends TestCase
{
    use RefreshDatabase;

    private const string ME = '/api/v2/journals/physics/me';

    private User $manager;

    private User $author;

    /** The cookie of "keep me logged in", which the browser sends with every request. */
    private ?string $remember = null;

    protected function setUp(): void
    {
        parent::setUp();
        // Without the lottery, which now and then deletes the old sessions in the middle of a test.
        config(['session.driver' => 'database', 'session.lottery' => [0, 100]]);
        $this->createSite();
        $journal = Journal::factory()->create(['path' => 'physics']);
        $this->manager = $this->userWithRole(Role::Manager, $journal);
        $this->author = $this->userWithRole(Role::Author, $journal);
        $this->withHeader('Referer', 'http://localhost');
    }

    public function test_an_answer_that_comes_late_does_not_bring_the_former_session_back(): void
    {
        $before = $this->signIn();
        $after = $this->cookieOf($this->send('POST', "/api/v2/journals/physics/users/{$this->author->id}/impersonate", $before)->assertOk());
        $this->assertNotNull($after);
        $this->assertNotSame($before, $after);

        // Sent before, but it had to wait for its turn.
        $this->assertNull($this->cookieOf($this->send('GET', self::ME, $before)->assertUnauthorized()));
        // One of the same kind, after the former session was begun anew by it.
        $this->assertNull($this->cookieOf($this->send('GET', self::ME, $before)->assertUnauthorized()));

        $this->send('GET', self::ME, $after)->assertOk()->assertJsonPath('data.id', $this->author->id);
    }

    public function test_nor_does_it_begin_another_one_with_keep_me_logged_in(): void
    {
        $before = $this->signIn(['remember' => 1]);
        $after = $this->cookieOf($this->send('POST', "/api/v2/journals/physics/users/{$this->author->id}/impersonate", $before)->assertOk());
        $sessions = DB::table('sessions')->count();

        // It is answered as that of the manager, who sent it.
        $late = $this->send('GET', self::ME, $before)->assertOk()->assertJsonPath('data.id', $this->manager->id);
        $this->assertNull($this->cookieOf($late));
        $this->assertNull($late->getCookie($this->recaller()));
        $this->assertSame($sessions, DB::table('sessions')->count());
        $this->send('GET', self::ME, $after)->assertOk()->assertJsonPath('data.id', $this->author->id);

        // Somebody who never received the new cookie is not kept without a session.
        $this->travel(2)->minutes();
        $again = $this->cookieOf($this->send('GET', self::ME, $before)->assertOk());
        $this->assertNotNull($again);
        $this->send('GET', self::ME, $again)->assertOk()->assertJsonPath('data.id', $this->manager->id);
    }

    public function test_keep_me_logged_in_begins_a_session_after_the_last_one_has_expired(): void
    {
        $before = $this->signIn(['remember' => 1]);
        DB::table('sessions')->delete();

        $after = $this->cookieOf($this->send('GET', self::ME, $before)->assertOk());
        $this->assertNotNull($after);
        $this->assertNull($this->cookieOf($this->send('GET', self::ME, $after)->assertOk()));
    }

    public function test_signing_out_ends_keep_me_logged_in_in_all_browsers(): void
    {
        $this->signIn(['remember' => 1]);
        $elsewhere = $this->remember;
        $this->send('POST', '/physics/logout', $this->signIn(['remember' => 1]))->assertRedirect();

        $this->remember = $elsewhere;
        $this->send('GET', self::ME, null)->assertUnauthorized();
    }

    public function test_signing_out_while_working_as_somebody_does_not_end_it_for_them(): void
    {
        $this->author->forceFill(['remember_token' => 'of the author'])->save();
        $as = $this->cookieOf($this->send('POST', "/api/v2/journals/physics/users/{$this->author->id}/impersonate", $this->signIn())->assertOk());
        $this->send('POST', '/physics/logout', $as)->assertRedirect();

        $this->assertSame('of the author', $this->author->fresh()->remember_token);
    }

    public function test_the_cookie_lasts_as_long_as_the_session_is_used(): void
    {
        config(['session.lifetime' => 100]);
        $cookie = $this->signIn();
        $this->assertNull($this->cookieOf($this->send('GET', self::ME, $cookie)->assertOk()));

        foreach (range(1, 12) as $times) {
            $this->travel(11)->minutes();
            $answer = $this->send('GET', self::ME, $cookie)->assertOk();
            $this->assertSame($cookie, $this->cookieOf($answer));
            $this->assertSame(now()->addMinutes(100)->getTimestamp(), $answer->getCookie(config('session.cookie'))->getExpiresTime());
            $this->assertNull($this->cookieOf($this->send('GET', self::ME, $cookie)->assertOk()));
        }
    }

    public function test_a_request_that_changes_nothing_does_not_write_the_session(): void
    {
        $cookie = $this->signIn();
        $this->send('GET', self::ME, $cookie)->assertOk();
        $queries = $this->queriesOf(fn () => $this->send('GET', self::ME.'/profile', $cookie)->assertOk());

        $ofSession = array_values(array_filter($queries, fn (string $query) => str_contains($query, 'sessions')));
        $this->assertCount(1, $ofSession, implode("\n", $ofSession));
        $this->assertStringStartsWith('select', $ofSession[0]);
    }

    public function test_a_page_from_before_somebody_else_signed_in_cannot_send_anything(): void
    {
        $token = fn () => $this->app['session.store']->token();
        $this->withHeader('Sec-Fetch-Site', 'same-origin');
        $cookie = $this->signIn();
        $this->send('GET', self::ME, $cookie)->assertOk();
        $ofPage = $token();
        $new = $this->cookieOf($this->send('POST', "/api/v2/journals/physics/users/{$this->author->id}/impersonate", $cookie)->assertOk());
        $this->send('GET', self::ME, $new)->assertOk();
        $ofNewPage = $token();
        $this->assertNotSame($ofPage, $ofNewPage);
        // In tests it is not asked for otherwise.
        $this->app->detectEnvironment(fn () => 'local');

        $save = fn (?string $token, ?string $cookie = null) => $this->withHeader('X-Csrf-Token', $token ?? '')
            ->send('PATCH', self::ME.'/profile', $cookie ?? $new, ['country' => 'PT']);
        $save($ofPage)->assertStatus(419);
        $this->assertNull($this->author->fresh()->country);
        $save($ofNewPage)->assertOk();
        $this->assertSame('PT', $this->author->fresh()->country);

        // A login form that was left open works without a session as well.
        $this->withHeader('X-Csrf-Token', $ofPage);
        $this->send('POST', '/physics/login', null, ['username' => $this->manager->username, 'password' => 'secret-password'])->assertRedirect();
        $this->withHeader('Sec-Fetch-Site', 'cross-site');
        $this->send('POST', '/physics/login', null, ['username' => $this->manager->username, 'password' => 'secret-password'])->assertStatus(419);
    }

    public function test_the_cookie_is_enough_without_a_referer(): void
    {
        $cookie = $this->signIn(['remember' => 1]);
        $this->flushHeaders();

        $this->send('GET', self::ME, null)->assertOk()->assertJsonPath('data.id', $this->manager->id);
        $this->remember = null;
        $this->send('GET', self::ME, null)->assertUnauthorized();
        $this->send('GET', self::ME, $cookie)->assertOk()->assertJsonPath('data.id', $this->manager->id);
        // From a link in another site or a web mail
        $this->withHeader('Referer', 'https://example.org/');
        $this->send('GET', self::ME, $cookie)->assertOk();

        // Whoever wants to change something has to come from a page of this site.
        $this->app->detectEnvironment(fn () => 'local');
        $save = fn () => $this->send('PATCH', self::ME.'/profile', $cookie, ['country' => 'PT']);
        $save()->assertStatus(419);
        $this->withHeader('Sec-Fetch-Site', 'cross-site');
        $save()->assertStatus(419);
        $this->withHeader('Sec-Fetch-Site', 'same-site');
        $save()->assertStatus(419);
        $this->assertNull($this->manager->fresh()->country);
        $this->withHeader('Sec-Fetch-Site', 'same-origin');
        $save()->assertOk();

        // A program that sends a token is who the token says.
        $this->withToken('wrong')->send('GET', self::ME, $cookie)->assertUnauthorized();
    }

    public function test_a_visitor_gets_one(): void
    {
        $cookie = $this->cookieOf($this->send('GET', '/physics/login', null)->assertOk());

        $this->assertNotNull($cookie);
        $this->assertNull($this->cookieOf($this->send('GET', '/physics/login', $cookie)->assertOk()));
    }

    /** @param array<string, mixed> $input */
    private function signIn(array $input = []): string
    {
        $answer = $this->send('POST', '/physics/login', null, ['username' => $this->manager->username, 'password' => 'secret-password', ...$input])->assertRedirect();
        $this->remember = $answer->getCookie($this->recaller())?->getValue();

        return $this->cookieOf($answer);
    }

    private function recaller(): string
    {
        return Auth::guard('web')->getRecallerName();
    }

    /** @param array<string, mixed> $data */
    private function send(string $method, string $url, ?string $cookie, array $data = []): TestResponse
    {
        // Nothing stays in memory between two requests.
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
        $this->app['auth']->forgetGuards();
        $this->app['cookie']->flushQueuedCookies();
        $this->app->forgetScopedInstances();
        $this->defaultCookies = array_filter([config('session.cookie') => $cookie, $this->recaller() => $this->remember]);
        $this->withCredentials();

        return str_starts_with($url, '/api') ? $this->json($method, $url, $data) : $this->call($method, $url, $data, $this->prepareCookiesForRequest(), server: $this->transformHeadersToServerVars([]));
    }

    private function cookieOf(TestResponse $response): ?string
    {
        return $response->getCookie(config('session.cookie'))?->getValue();
    }
}
