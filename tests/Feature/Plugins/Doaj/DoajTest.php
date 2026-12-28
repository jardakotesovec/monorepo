<?php

namespace Tests\Feature\Plugins\Doaj;

use App\Actions\Publications\CreateVersion;
use App\Actions\Publications\PublishPublication;
use App\Actions\Publications\UnpublishPublication;
use App\Enums\Role;
use App\Enums\VersionStage;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Submission;
use App\Models\User;
use App\Plugins\PluginManager;
use App\Support\CurrentJournal;
use App\Xml\XmlDocument;
use Doaj\Jobs\RegisterArticle;
use Doaj\Jobs\Synchronize;
use Doaj\Status;
use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Plugins\MakesFullArticle;
use Tests\Feature\Site\PageTestCase;

/** With answers as DOAJ documents them. Nothing leaves the test. The files beside this one say what is sent. */
final class DoajTest extends PageTestCase
{
    use MakesFullArticle;

    private const string API = 'https://doaj.org/api/articles';

    private const string SCHEMA = __DIR__.'/../../../../plugins/doaj/schema/doajArticles.xsd';

    private User $manager;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        // DOAJ takes no addresses without a domain.
        config(['ojs.sandbox' => false, 'app.url' => 'https://journals.example.org']);
        url()->forceRootUrl('https://journals.example.org');
        url()->forceScheme('https');
        $this->manager = $this->userWithRole(Role::Manager, $this->journal);
        $this->url = '/api/v2/journals/physics/plugins/doaj/articles';
        $this->configure(['api_key' => 'secret-key']);
    }

    public function test_the_file_for_an_article(): void
    {
        $submission = $this->fullArticle();

        $run = $this->export(['ids' => [$submission->id]]);

        $this->assertSame('done', $run['status']);
        $this->assertXmlIs('article.xml', $run['content']);
        $this->assertSame([], XmlDocument::schemaErrors($run['content'], self::SCHEMA));
    }

    public function test_what_doaj_would_refuse_is_told_with_its_title(): void
    {
        $this->fullArticle();
        $this->article(['title' => ['en' => 'A preprint'], 'version_stage' => VersionStage::AuthorOriginal]);
        $this->journal->forceFill(['online_issn' => '2049-36300'])->save();

        $run = $this->export(['all' => true]);

        $this->assertSame('failed', $run['status']);
        $messages = collect($run['messages'])->keyBy('place');
        $this->assertStringContainsString('eissn', $messages['The Salt & Water: A Study']['text']);
        $this->assertStringContainsString('Version of Record', $messages['A preprint']['text']);

        // Somebody may want to have it all the same.
        $this->assertSame('done', $this->export(['all' => true, 'options' => ['validate' => false]])['status']);
    }

    public function test_an_article_is_registered(): void
    {
        $submission = $this->fullArticle();
        Http::fake([self::API.'*' => Http::response(['id' => 'abc123', 'status' => 'created'], 201)]);

        $this->register($submission->current_publication_id)->assertStatus(202)->assertJsonPath('data.0.publicationId', $submission->current_publication_id);

        $submission->refresh();
        $this->assertSame([Status::Registered, 'abc123', '10.1234/article', "https://journals.example.org/physics/article/view/$submission->id"], [
            $submission->getAttribute('doaj_status'), $submission->getAttribute('doaj_id'), $submission->getAttribute('doaj_doi'), $submission->getAttribute('doaj_url'),
        ]);
        $request = Http::recorded()->sole()[0];
        $this->assertSame(['POST', self::API.'?api_key=secret-key'], [$request->method(), $request->url()]);
        $this->assertJsonIs('article.json', $request->data());
        $this->getJson($this->url)->assertJsonPath('data.0.recordUrl', 'https://doaj.org/article/abc123')->assertJsonPath('data.0.statusLabel', 'Registered');
    }

    public function test_an_article_with_another_address_gets_a_new_record(): void
    {
        $submission = $this->fullArticle();
        $submission->forceFill(['doaj_status' => Status::NeedsSync, 'doaj_id' => 'old', 'doaj_doi' => '10.1234/before', 'doaj_url' => 'https://journals.example.org/before'])->save();
        Http::fake([
            self::API.'/old*' => Http::response('', 204),
            self::API.'?*' => Http::sequence([Http::response('', 503), Http::response(['id' => 'new'], 201)]),
        ]);

        try {
            $this->register($submission->current_publication_id);
        } catch (\Throwable) {
            // The queue would try it again. Here it is run at once.
        }

        // DOAJ has deleted it, and the next attempt must not ask for that again.
        $this->assertSame([null, Status::Failed], [$submission->refresh()->getAttribute('doaj_id'), $submission->getAttribute('doaj_status')]);
        $this->register($submission->current_publication_id);
        $this->assertSame(['new', Status::Registered], [$submission->refresh()->getAttribute('doaj_id'), $submission->getAttribute('doaj_status')]);
        $this->assertSame(['DELETE', 'POST', 'POST'], Http::recorded()->map(fn (array $pair) => $pair[0]->method())->all());
    }

    public function test_what_doaj_refuses_is_told_without_the_key(): void
    {
        $submission = $this->fullArticle();
        Http::fake([self::API.'*' => Http::sequence([
            Http::response(['status' => 'bad_request', 'error' => 'Field <b>eissn</b> is wrong for secret-key'], 400), Http::response(['error' => 'x'], 401), Http::response('secret-key', 500),
        ])->whenEmpty(fn () => throw new ConnectionException('for '.self::API.'?api_key=secret-key'))]);
        $message = function () use ($submission) {
            try {
                $this->register($submission->current_publication_id);
            } catch (\Throwable $exception) {
                $this->assertStringNotContainsString('secret-key', (string) $exception);
            }

            return $this->getJson("$this->url?status=failed")->assertJsonCount(1, 'data')->json('data.0.message');
        };

        $this->assertSame("Deposit was not successful! The DOAJ API returned an error: 'Field eissn is wrong for … (400)'.", $message());
        $this->assertStringContainsString('API key', $message());
        $this->assertStringContainsString('could not be reached', $message());
        $this->assertStringContainsString('could not be reached', $message());
        $this->assertSame(4, $submission->refresh()->getAttribute('doaj_failures'));
    }

    public function test_an_article_without_issn_is_not_sent(): void
    {
        $submission = $this->fullArticle();
        $this->journal->forceFill(['online_issn' => null, 'print_issn' => null])->save();

        $this->register($submission->current_publication_id)->assertJsonPath('data.0.status', 'failed');
        Http::assertNothingSent();
    }

    public function test_the_list(): void
    {
        $submission = $this->fullArticle();
        $other = $this->article(['title' => ['en' => 'Okapi forest'], 'version_stage' => VersionStage::VersionOfRecord, 'date_published' => '2024-01-01']);
        $this->article(['title' => ['en' => 'Draft'], 'status' => 1, 'version_stage' => VersionStage::VersionOfRecord]);
        $other->submission->forceFill(['doaj_status' => Status::NeedsSync])->save();
        $titles = fn (string $query) => $this->actingAs($this->manager)->getJson("$this->url?$query")->assertOk()->json('data.*.title');

        $this->assertSame(['The Salt & Water: A Study', 'Okapi forest'], $titles(''));
        $this->assertSame(['Okapi forest'], $titles('status=needsSync'));
        $this->assertSame(['The Salt & Water: A Study'], $titles('status=notDeposited'));
        $this->assertSame(['Okapi forest'], $titles('search=okapi'));
        $this->assertSame(['The Salt & Water: A Study'], $titles('search=doe+salt'));
        $this->assertSame(['The Salt & Water: A Study'], $titles('issueIds[]='.$submission->currentPublication->issue_id));
        $this->getJson("$this->url?status=wrong")->assertUnprocessable();
        $this->getJson($this->url)->assertJsonPath('can.register', true)->assertJsonPath('notice', null)->assertJsonPath('data.0.authorsShort', 'Doe et al.')
            ->assertJsonPath('issues.0.id', $submission->currentPublication->issue_id);
    }

    public function test_long_lists_take_no_more_queries(): void
    {
        $count = function () {
            $queries = 0;
            Event::listen(QueryExecuted::class, function () use (&$queries) {
                $queries++;
            });
            $this->app->forgetScopedInstances();
            $this->actingAs($this->manager)->getJson($this->url)->assertOk();
            Event::forget(QueryExecuted::class);

            return $queries;
        };
        $add = fn () => $this->article(['title' => ['en' => 'More'], 'version_stage' => VersionStage::VersionOfRecord]);
        $add();
        $count();
        $few = $count();
        array_map($add, range(1, 4));
        $this->assertSame($few, $count());
    }

    public function test_an_article_is_marked_as_registered(): void
    {
        $submission = $this->fullArticle();
        $this->actingAs($this->manager)->postJson("$this->url/markRegistered", ['publicationIds' => [$submission->current_publication_id]])
            ->assertOk()->assertJsonPath('data.0.status', 'markedRegistered');
        $this->assertSame('markedRegistered', DB::table('submission_settings')->where('submission_id', $submission->id)->where('setting_name', 'doaj::status')->value('setting_value'));
    }

    public function test_only_who_exports_can_do_it_and_only_in_this_journal(): void
    {
        $submission = $this->fullArticle();
        $ids = ['publicationIds' => [$submission->current_publication_id]];
        $this->actingAs($this->userWithRole(Role::Author, $this->journal));
        $this->getJson($this->url)->assertForbidden();
        $this->postJson("$this->url/register", $ids)->assertForbidden();
        $this->postJson("$this->url/markRegistered", $ids)->assertForbidden();

        $other = Journal::factory()->create(['path' => 'other']);
        $this->actingAs($this->userWithRole(Role::Manager, $other))->postJson('/api/v2/journals/other/plugins/doaj/articles/markRegistered', $ids)
            ->assertUnprocessable()->assertJsonValidationErrors('publicationIds');

        app(PluginManager::class)->settings('doaj', $this->journal)->setEnabled(false);
        $this->app->forgetScopedInstances();
        $this->actingAs($this->manager)->getJson($this->url)->assertNotFound();
    }

    public function test_nothing_is_sent_without_a_key_or_in_a_sandbox(): void
    {
        $submission = $this->fullArticle();
        $this->configure(['api_key' => null]);
        $this->register($submission->current_publication_id)->assertStatus(409)->assertJsonPath('code', 'no_api_key');
        $this->configure(['api_key' => 'secret-key']);
        config(['ojs.sandbox' => true]);
        $this->register($submission->current_publication_id)->assertStatus(409)->assertJsonPath('code', 'sandbox');
        $this->assertSame(Status::NotDeposited, $submission->refresh()->getAttribute('doaj_status'));
    }

    public function test_changes_and_new_versions_have_to_be_sent_again(): void
    {
        Queue::fake();
        $submission = $this->fullArticle();
        $first = $submission->currentPublication;
        $status = fn () => $submission->refresh()->getAttribute('doaj_status');
        $registered = fn () => $submission->refresh()->forceFill(['doaj_status' => Status::Registered, 'doaj_id' => 'abc'])->save();
        $registered();

        $second = $this->inJournal(fn () => app(CreateVersion::class)->handle($first, null, false, null));
        $this->assertSame(Status::Registered, $status());
        $this->inJournal(fn () => app(PublishPublication::class)->handle($second, null));
        $this->assertSame(Status::NeedsSync, $status());

        $registered();
        $this->inJournal(fn () => app(UnpublishPublication::class)->handle($second->refresh(), null));
        $this->assertSame(Status::NeedsSync, $status());

        $registered();
        $this->actingAs($this->manager)->patchJson("/api/v2/journals/physics/submissions/$submission->id/publications/$first->id", ['pages' => '1-2'])->assertOk();
        $this->assertSame(Status::NeedsSync, $status());
    }

    public function test_what_goes_offline_is_deleted_at_doaj(): void
    {
        $submission = $this->fullArticle();
        $submission->forceFill(['doaj_status' => Status::Registered, 'doaj_id' => 'abc'])->save();
        Http::fake([self::API.'/abc*' => Http::sequence([Http::response('', 500), Http::response('', 204)])]);

        try {
            $this->inJournal(fn () => app(UnpublishPublication::class)->handle($submission->currentPublication, null));
        } catch (\Throwable) {
            // The queue would try it again. Here it is run at once.
        }

        $this->assertSame('abc', $submission->refresh()->getAttribute('doaj_id'));
        dispatch_sync(new Synchronize($this->journal->id, false));
        $this->assertSame([null, Status::NeedsSync], [$submission->refresh()->getAttribute('doaj_id'), $submission->getAttribute('doaj_status')]);
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request) => $request->method() === 'DELETE' && $request->url() === self::API.'/abc?api_key=secret-key');
    }

    public function test_versions_with_dois_have_records_of_their_own(): void
    {
        $submission = $this->fullArticle();
        $this->journal->forceFill(['doi_versioning' => true])->save();
        $first = $submission->currentPublication;
        Http::fake([self::API.'*' => Http::sequence([
            Http::response(['id' => 'one'], 201), Http::response(['id' => 'two'], 201), Http::response('', 204), Http::response(['id' => 'three'], 201), Http::response('', 204),
        ])]);
        $this->register($first->id)->assertJsonPath('data.0.publicationId', $first->id);
        $this->assertSame('one', $first->refresh()->getAttribute('doaj_id'));

        // Another major version is another record.
        $second = $this->inJournal(fn () => app(CreateVersion::class)->handle($first, null, false, null));
        $this->assertNull($second->refresh()->getAttribute('doaj_id'));
        $this->inJournal(fn () => app(PublishPublication::class)->handle($second, null));
        $this->actingAs($this->manager)->getJson($this->url)->assertJsonCount(2, 'data')->assertJsonPath('hasVersions', true);
        $this->register($second->id);
        $this->assertSame(['one', 'two'], [$first->refresh()->getAttribute('doaj_id'), $second->refresh()->getAttribute('doaj_id')]);

        // A correction takes over the record, with its new address.
        $correction = $this->inJournal(fn () => app(CreateVersion::class)->handle($second, null, true, null));
        $this->inJournal(fn () => app(PublishPublication::class)->handle($correction, null));
        $this->assertSame(Status::NeedsSync, $correction->refresh()->getAttribute('doaj_status'));
        $this->assertSame([$correction->id, $first->id], $this->getJson($this->url)->json('data.*.publicationId'));
        $this->register($correction->id);
        $this->assertSame([null, 'three'], [$second->refresh()->getAttribute('doaj_id'), $correction->refresh()->getAttribute('doaj_id')]);
        $this->assertSame(['POST', 'POST', 'DELETE', 'POST'], Http::recorded()->map(fn (array $pair) => $pair[0]->method())->all());

        $this->inJournal(fn () => app(UnpublishPublication::class)->handle($correction, null));
        $this->assertSame(Status::NeedsSync, $second->refresh()->getAttribute('doaj_status'));
        Http::assertSentCount(4);
        $this->inJournal(fn () => app(UnpublishPublication::class)->handle($first, null));
        Http::assertSentCount(5);
    }

    public function test_new_articles_are_sent_once_a_day(): void
    {
        Queue::fake();
        $articles = collect([null, Status::NeedsSync, Status::Registered, Status::MarkedRegistered, Status::Failed])->map(function (?Status $status) {
            $article = $this->article(['title' => ['en' => 'One'], 'version_stage' => VersionStage::VersionOfRecord]);
            $article->submission->forceFill(['doaj_status' => $status])->save();

            return $article;
        });
        $hopeless = $this->article(['title' => ['en' => 'Never'], 'version_stage' => VersionStage::VersionOfRecord]);
        $hopeless->submission->forceFill(['doaj_status' => Status::Failed, 'doaj_failures' => 5])->save();
        $task = collect(app(Schedule::class)->events())->first(fn (ScheduledEvent $event) => $event->description === 'doaj:registration');
        $this->assertSame('0 0 * * *', $task->expression);

        // Nobody has asked for it.
        new Synchronize($this->journal->id, false)->handle();
        Queue::assertNotPushed(RegisterArticle::class);

        $this->configure(['automatic_registration' => true]);
        $task->run($this->app);
        Queue::pushed(Synchronize::class)->sole()->handle();
        Queue::assertPushedTimes(RegisterArticle::class, 3);
        $this->assertSame([Status::Submitted, Status::Submitted, Status::Registered, Status::MarkedRegistered, Status::Submitted], $articles->map(fn (Publication $article) => Submission::findOrFail($article->submission_id)->getAttribute('doaj_status'))->all());
    }

    public function test_settings_of_the_old_plugin_are_taken_over(): void
    {
        DB::table('plugin_settings')->where('plugin_name', 'doajplugin')->delete();
        DB::table('plugin_settings')->insert([
            ['plugin_name' => 'doajexportplugin', 'context_id' => $this->journal->id, 'setting_name' => 'apiKey', 'setting_value' => Crypt::encrypt('from-before'), 'setting_type' => 'string'],
            ['plugin_name' => 'doajexportplugin', 'context_id' => $this->journal->id, 'setting_name' => 'automaticRegistration', 'setting_value' => '1', 'setting_type' => 'bool'],
        ]);

        (require base_path('plugins/doaj/database/migrations/2026_02_04_000702_join_the_settings_of_the_doaj_export.php'))->up();

        $this->app->forgetScopedInstances();
        $settings = app(PluginManager::class)->settings('doaj', $this->journal);
        $this->assertSame(['from-before', true, true], [$settings->get('api_key'), $settings->get('automatic_registration'), $settings->isEnabled()]);
        $this->assertStringNotContainsString('from-before', $this->actingAs($this->manager)->getJson('/api/v2/journals/physics/plugins/doaj/settings')->assertOk()->getContent());
    }

    private function register(int ...$ids): TestResponse
    {
        return $this->actingAs($this->manager)->postJson("$this->url/register", ['publicationIds' => $ids]);
    }

    /**
     * @template T
     *
     * @param  \Closure(): T  $work
     * @return T
     */
    private function inJournal(\Closure $work): mixed
    {
        return app(CurrentJournal::class)->run($this->journal, $work);
    }

    /** @param array<string, mixed> $settings */
    private function configure(array $settings): void
    {
        app(PluginManager::class)->settings('doaj', $this->journal)->update($settings);
    }

    /**
     * @param  array<string, mixed>  $choice
     * @return array<string, mixed>
     */
    private function export(array $choice): array
    {
        $run = $this->actingAs($this->manager)->postJson('/api/v2/journals/physics/tools/doaj/runs', ['operation' => 'articles', ...$choice])->assertStatus(202)->json('data');

        return [...$run, 'content' => $run['status'] === 'done' ? $this->get($run['result']['url'])->assertOk()->streamedContent() : null];
    }

    /** @param array<string, mixed> $data */
    private function assertJsonIs(string $file, array $data): void
    {
        $this->assertFile($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
    }

    private function assertXmlIs(string $file, string $xml): void
    {
        $this->assertFile($file, preg_replace('~(<publisherRecordId>)\d+~', '$1#', $xml));
    }

    /** Ids are "#" in the file. */
    private function assertFile(string $file, string $content): void
    {
        $content = preg_replace('~(article/view/)\d+~', '$1#', $content);

        if (getenv('UPDATE_FILES')) {
            file_put_contents(__DIR__."/$file", $content);
        }

        $this->assertSame(file_get_contents(__DIR__."/$file"), $content);
    }
}
