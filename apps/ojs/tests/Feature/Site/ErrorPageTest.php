<?php

namespace Tests\Feature\Site;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Exceptions\ErrorPage;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use RuntimeException;
use Symfony\Component\HttpFoundation\Exception\SuspiciousOperationException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.debug' => false]);
        $this->createSite();
        Journal::factory()->create(['path' => 'physics', 'name' => ['en' => 'Physics Today']]);
        Route::middleware('web')->get('{context}/fails/{status}', fn (Journal $journal, int $status) => match ($status) {
            419 => throw new TokenMismatchException,
            500 => throw new RuntimeException('the password is 1234'),
            default => abort($status),
        });
    }

    /** @return list<array{int}> */
    public static function refusals(): array
    {
        return [[403], [404], [410], [419], [429]];
    }

    #[DataProvider('refusals')]
    public function test_a_refusal_is_explained_in_the_look_of_the_journal(int $status): void
    {
        $this->get("/physics/fails/$status")->assertStatus($status)
            ->assertSee($status === 403 ? 'Error' : __("site.error.$status.title"))
            ->assertSee($status === 403 ? 'The current role does not have access to this operation.' : __("site.error.$status.message"))
            ->assertSee('Physics Today')
            ->assertSee('<meta name="robots" content="noindex', false)
            ->assertSee('footer-btm', false)
            ->assertDontSee('site.error');
    }

    public function test_who_opens_a_link_to_a_file_in_the_browser_gets_a_page(): void
    {
        $submission = Submission::factory()->create(['context_id' => Journal::sole()->id]);
        $file = SubmissionFile::factory()->create(['submission_id' => $submission->id]);
        $url = "/api/v2/journals/physics/submissions/$submission->id/files/$file->id/content";
        $browser = ['Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8'];

        $this->get($url, $browser)->assertRedirect('/physics/en/login');
        $this->get($url, ['Accept' => '*/*'])->assertUnauthorized()->assertJsonPath('code', 'unauthenticated');
        Sanctum::actingAs(User::factory()->create());
        $this->get($url, $browser)->assertForbidden()->assertSee(__('user.authorization.roleBasedAccessDenied'))->assertSee('Physics Today');
        $this->get($url, ['Accept' => '*/*'])->assertForbidden()->assertJsonPath('code', 'forbidden');
        $this->delete($url, [], $browser)->assertStatus(405)->assertHeader('Content-Type', 'application/problem+json');
    }

    public function test_other_refusals_say_something_too(): void
    {
        $this->get('/physics/fails/418')->assertStatus(418)->assertSee(__('site.error.404.title'));
        $this->post('/physics')->assertStatus(405);
        $this->get('/nothing')->assertNotFound()->assertSee(__('site.error.404.title'));
        $this->get('/physics/fr_CA/nothing/here')->assertNotFound()->assertSee('lang="fr-CA"', false);
    }

    public function test_what_the_code_says_to_people_is_shown_and_nothing_else(): void
    {
        Route::middleware('web')->get('{context}/closed', fn (Journal $journal) => abort(403, 'Only on <b>Mondays</b>.'));

        $this->get('/physics/closed')->assertForbidden()->assertSee('Only on &lt;b&gt;Mondays&lt;/b&gt;.', false);
        $this->get('/physics/fails/500')->assertStatus(500)->assertSee(__('site.error.500.title'))->assertDontSee('1234');
        $this->get('/physics/fails/503')->assertStatus(503)->assertSee(__('site.error.503.title'));
    }

    public function test_a_host_that_is_not_trusted_is_explained_and_in_no_link(): void
    {
        $request = Request::create('http://other.example.org/physics');
        URL::setRequest($request);

        $response = ErrorPage::render(new BadRequestHttpException('Bad request.', new SuspiciousOperationException('Untrusted Host "other.example.org".')), $request);

        $this->assertSame(400, $response->getStatusCode());
        $this->assertStringContainsString('TRUSTED_HOSTS', $response->getContent());
        $this->assertStringNotContainsString('other.example.org', $response->getContent());
    }

    public function test_an_error_page_needs_no_database(): void
    {
        Exceptions::fake();
        config(['database.connections.gone' => ['driver' => 'pgsql', 'host' => '127.0.0.1', 'port' => 1, 'database' => 'none', 'username' => 'none', 'password' => '']]);
        $default = DB::getDefaultConnection();
        DB::setDefaultConnection('gone');

        try {
            // Not get(), because that writes the address with the languages of the journal.
            $response = TestResponse::fromBaseResponse(app(Kernel::class)->handle(Request::create('http://localhost/physics')));
        } finally {
            DB::setDefaultConnection($default);
        }

        $response->assertStatus(500)->assertSee(__('site.error.500.title'))->assertSee('</html>', false);
    }

    public function test_programs_get_no_page(): void
    {
        $this->getJson('/physics/fails/404')->assertNotFound()->assertHeader('Content-Type', 'application/json');
        $this->get('/api/v2/nothing', ['Accept' => '*/*'])->assertNotFound()->assertHeader('Content-Type', 'application/problem+json');
    }

    public function test_a_site_without_a_name_works(): void
    {
        Journal::factory()->create();
        $this->assertNull(Site::current()->title->best());

        $this->get('/')->assertOk()->assertSee('<title>Open Journal Systems</title>', false);
    }
}
