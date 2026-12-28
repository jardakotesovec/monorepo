<?php

namespace Tests\Feature\Plugins;

use App\Enums\ReviewMethod;
use App\Enums\Role;
use App\Events\PublicationPublished;
use App\Jats\JatsArticle;
use App\Jobs\UpdateSearchIndex;
use App\Models\ReviewAssignment;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\User;
use App\Support\CurrentJournal;
use Closure;
use Funding\ExpectReports;
use Funding\Grant;
use Funding\GrantReportDue;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\Feature\Site\PageTestCase;

/** The plugin of tests/fixtures/example-plugins/funding, which docs/refactor/plugins.md explains. */
final class ExamplePluginTest extends PageTestCase
{
    private Submission $submission;

    private User $author;

    private User $manager;

    private string $url = '/api/v2/journals/physics';

    protected function setUp(): void
    {
        parent::setUp();
        $this->enablePlugin('funding', $this->journal);
        $this->submission = Submission::factory()->for($this->journal)->create();
        $this->author = User::factory()->create(['email' => 'author@example.org']);
        $this->assign($this->author, $this->submission, Role::Author, ['can_change_metadata' => true]);
        $this->manager = $this->userWithRole(Role::Manager, $this->journal);
    }

    public function test_the_field_is_saved_with_the_version(): void
    {
        $publication = $this->submission->currentPublication;
        $url = "$this->url/submissions/{$this->submission->id}/publications/$publication->id";
        $this->actingAs($this->manager);

        $this->patchJson($url, ['funderRole' => ['en' => 'None', 'fr_CA' => 'Aucun']])->assertOk()->assertJsonPath('data.funderRole.fr_CA', 'Aucun');
        $this->patchJson($url, ['funderRole' => ['en' => str_repeat('x', 2001)]])->assertUnprocessable();
        $this->assertSame('None', $publication->fresh()->getAttribute('funder_role')->in('en'));

        $this->enablePlugin('funding', $this->journal)->setEnabled(false);
        $this->app->forgetScopedInstances();
        $this->getJson($url)->assertOk()->assertJsonMissingPath('data.funderRole');
    }

    public function test_plugins_are_listed_by_their_names_and_not_by_the_keys_of_these(): void
    {
        $titles = $this->actingAs($this->manager)->getJson("$this->url/plugins")->assertOk()->json('data.*.title');

        $this->assertContains('Funding', $titles);
        $this->assertSame(collect($titles)->sortBy(fn (string $title) => mb_strtolower($title))->values()->all(), $titles);
        $this->assertSame([], array_filter($titles, fn (string $title) => str_starts_with($title, 'plugins.')));
    }

    public function test_the_setting_makes_the_field_required(): void
    {
        $this->submission->update(['submission_progress' => 'start']);
        $problems = fn () => collect($this->actingAs($this->author)->getJson("$this->url/submissions/{$this->submission->id}/wizard")->assertOk()->json('data.problems'))
            ->where('property', 'funderRole')->pluck('locale')->all();

        $this->assertSame([], $problems());
        $this->enablePlugin('funding', $this->journal, ['role_required' => true]);
        $this->assertSame(['en'], $problems());
        $this->submission->currentPublication->update(['funder_role' => ['en' => 'None']]);
        $this->assertSame([], $problems());

        // It cannot be taken away any more after that, and what was submitted before does not stand in the way of other changes.
        $this->submission->update(['submission_progress' => '']);
        $publication = "$this->url/submissions/{$this->submission->id}/publications/{$this->submission->currentPublication->id}";
        $this->patchJson($publication, ['funderRole' => ['en' => '']])->assertUnprocessable()->assertJsonValidationErrors('funderRole.en');
        $this->submission->currentPublication->update(['funder_role' => null]);
        $this->patchJson($publication, ['title' => ['en' => 'Moss']])->assertOk();
    }

    public function test_authors_go_through_the_step_of_the_plugin(): void
    {
        $this->submission->update(['submission_progress' => 'start']);
        $this->enablePlugin('funding', $this->journal, ['role_required' => true]);
        $url = "$this->url/submissions/{$this->submission->id}";

        $wizard = $this->actingAs($this->author)->getJson("$url/wizard")->assertOk();
        $this->assertSame(['files', 'details', 'contributors', 'funding:grants', 'editors', 'review'], $wizard->json('data.steps.*.step'));
        $this->assertSame('Funding', $wizard->json('data.steps.3.label'));
        $this->assertStringContainsString('Who paid', $wizard->json('data.steps.3.help.en'));
        $this->assertSame('funding:grants', collect($wizard->json('data.problems'))->firstWhere('property', 'funderRole')['step']);

        // It is where the author goes on, until the plugin is switched off.
        $this->postJson("$url/saveForLater", ['step' => 'grants'])->assertUnprocessable()->assertJsonValidationErrors('step');
        $this->postJson("$url/saveForLater", ['step' => 'funding:grants'])->assertOk()->assertJsonPath('data.step', 'funding:grants');
        $this->enablePlugin('funding', $this->journal)->setEnabled(false);
        $this->app->forgetScopedInstances();
        $wizard = $this->getJson("$url/wizard")->assertOk()->assertJsonPath('data.step', 'files');
        $this->assertNotContains('funding:grants', $wizard->json('data.steps.*.step'));
        $this->postJson("$url/saveForLater", ['step' => 'funding:grants'])->assertUnprocessable();
    }

    public function test_grants_are_added_changed_and_deleted(): void
    {
        $url = "$this->url/plugins/funding/submissions/{$this->submission->id}/grants";
        $this->actingAs($this->author);

        $this->postJson($url, ['number' => '7'])->assertUnprocessable()->assertJsonValidationErrors('funder');
        $id = $this->postJson($url, ['funder' => 'Moss Fund', 'reportDueDate' => '2027-01-31'])->assertCreated()
            ->assertJson(['data' => ['funder' => 'Moss Fund', 'number' => null, 'reportDueDate' => '2027-01-31', 'reportDate' => null]])->json('data.id');
        $this->patchJson("$url/$id", ['number' => 'M-7'])->assertOk()->assertJsonPath('data.number', 'M-7')->assertJsonPath('data.funder', 'Moss Fund');
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'data');

        $other = Submission::factory()->for($this->journal)->create();
        $this->getJson("$this->url/plugins/funding/submissions/$other->id/grants")->assertForbidden();
        $this->actingAs($this->manager)->deleteJson("$this->url/plugins/funding/submissions/$other->id/grants/$id")->assertNotFound();

        $this->deleteJson("$url/$id")->assertNoContent();
        $this->assertSame(0, Grant::query()->count());
    }

    public function test_editors_confirm_a_grant(): void
    {
        $grant = $this->grant(['funder' => 'Moss Fund']);
        $grants = "$this->url/plugins/funding/submissions/{$this->submission->id}/grants";
        $assistant = User::factory()->create();
        $this->assign($assistant, $this->submission, Role::Assistant);

        foreach ([$this->author, $assistant] as $user) {
            $this->actingAs($user)->getJson($grants)->assertOk()->assertJsonPath('data.0.can.confirm', false);
            $this->postJson("$grants/$grant->id/confirm")->assertForbidden();
        }

        $editor = User::factory()->create();
        $this->assign($editor, $this->submission, Role::SectionEditor);
        $this->actingAs($editor)->getJson($grants)->assertOk()->assertJsonPath('data.0.can.confirm', true);
        $this->postJson("$grants/$grant->id/confirm")->assertOk()->assertJsonPath('data.isConfirmed', true)->assertJsonPath('data.can.confirm', false);
        $this->postJson("$grants/$grant->id/confirm")->assertConflict();

        $this->assertSame('The grant from Moss Fund was confirmed.', $this->getJson("$this->url/submissions/{$this->submission->id}/activity")->assertOk()->json('data.0.text'));
        $this->actingAs($this->author)->getJson("$this->url/me/notifications")->assertOk()
            ->assertJsonPath('data.0.type', 'funding:grantConfirmed')
            ->assertJsonPath('data.0.text', "A grant of \"{$this->submission->currentPublication->title->best()}\" was confirmed.");
    }

    public function test_nobody_confirms_the_grants_of_their_own_submission(): void
    {
        $grant = $this->grant([]);
        $this->assign($this->manager, $this->submission, Role::Author);

        $this->actingAs($this->manager)->postJson("$this->url/plugins/funding/submissions/{$this->submission->id}/grants/$grant->id/confirm")->assertForbidden();
    }

    public function test_users_turn_the_notification_off(): void
    {
        $url = "$this->url/me/notificationPreferences";
        $delivery = fn () => collect($this->actingAs($this->author)->getJson($url)->assertOk()->json('data'))->firstWhere('type', 'funding:reportDue')['delivery'] ?? null;
        $this->assertSame('appAndEmail', $delivery());

        $this->patchJson($url, ['funding:reportDue' => 'app'])->assertOk();
        $this->assertSame('app', $delivery());
        Mail::fake();
        $this->grant(['report_due_date' => today()->addDay()]);
        $this->remind();
        Mail::assertNothingOutgoing();
        $this->assertSame(1, $this->author->notifications()->count());

        $this->enablePlugin('funding', $this->journal)->setEnabled(false);
        $this->app->forgetScopedInstances();
        $this->assertNull($delivery());
    }

    public function test_the_filter_of_the_list(): void
    {
        $confirmed = Submission::factory()->for($this->journal)->create();
        $this->grant([]);
        $this->grant(['submission_id' => $confirmed->id, 'confirmed_at' => now()]);
        Submission::factory()->for($this->journal)->create();
        $this->actingAs($this->manager);
        $list = fn (string ...$values) => collect($this->getJson("$this->url/submissions?".http_build_query(['funding:grants' => $values]))->assertOk()->json('data.*.id'))->sort()->values()->all();

        $this->assertSame([$confirmed->id], $list('confirmed'));
        $this->assertSame([$this->submission->id], $list('unconfirmed'));
        $this->assertSame([$this->submission->id, $confirmed->id], $list('confirmed', 'unconfirmed'));
        $this->getJson("$this->url/submissions?funding:grants[]=other")->assertUnprocessable();

        $this->getJson("$this->url/submissionFilters")->assertOk()
            ->assertJsonPath('data.plugins.0.name', 'funding:grants')
            ->assertJsonPath('data.plugins.0.options.0', ['value' => 'confirmed', 'label' => 'With confirmed grants']);
    }

    public function test_the_list_of_the_journal_does_not_tell_reviewers_who_wrote_what(): void
    {
        $url = "$this->url/plugins/funding/grants";
        $this->grant(['funder' => 'Later', 'report_due_date' => '2027-05-01']);
        $this->grant(['funder' => 'Sooner', 'report_due_date' => '2027-02-01']);
        $this->grant(['funder' => 'Done', 'report_due_date' => '2026-02-01', 'report_date' => '2026-01-15']);
        $other = Submission::factory()->for($this->journal)->create();

        $this->actingAs($this->author)->getJson($url)->assertForbidden();
        $this->actingAs($this->manager);
        $this->assertSame(['Sooner', 'Later', 'Done'], $this->getJson($url)->assertOk()->json('data.*.funder'));
        $this->getJson("$url?submissionIds[]=$other->id")->assertOk()->assertJsonCount(0, 'data');

        ReviewAssignment::factory()->create([
            'review_round_id' => ReviewRound::factory()->create(['submission_id' => $this->submission->id])->id,
            'reviewer_id' => $this->manager->id,
            'review_method' => ReviewMethod::DoubleAnonymous,
        ]);
        $this->app->forgetScopedInstances();
        $this->getJson($url)->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_the_block_on_the_page_of_an_article(): void
    {
        $this->choose(['highlight_article_metadata' => ['funding::grants']]);
        $article = $this->article();
        $url = "/physics/article/view/$article->submission_id";

        $this->visit($url)->assertOk()->assertDontSee('metadata-block-id-funding', false);

        $article->update(['funder_role' => ['en' => 'They had none.']]);
        Grant::create(['submission_id' => $article->submission_id, 'funder' => 'Moss & Fern', 'number' => 'M-7']);
        $this->visit($url)->assertOk()->assertSee('metadata-block-id-funding', false)
            ->assertSee('They had none.')->assertSee('Moss & Fern, M-7');

        $this->enablePlugin('funding', $this->journal)->setEnabled(false);
        $this->visit($url)->assertOk()->assertDontSee('They had none.');
    }

    public function test_the_search_and_the_jats_xml_have_the_field(): void
    {
        $article = $this->article();
        $article->update(['funder_role' => ['en' => 'They counted the quokkas.']]);

        // Without a current journal, as in ojs:search:rebuild.
        UpdateSearchIndex::dispatchSync($article->submission_id);
        $this->assertStringContainsString('quokkas', DB::table('submissions_fulltext')->where('submission_id', $article->submission_id)->value('body'));
        $this->assertStringContainsString('<funding-statement>They counted the quokkas.</funding-statement>', $this->inJournal(fn () => app(JatsArticle::class)->of($article->fresh())));
    }

    public function test_reports_are_expected_after_the_publication(): void
    {
        $article = $this->article(['date_published' => '2026-02-01']);
        $grant = $this->grant(['submission_id' => $article->submission_id]);
        $known = $this->grant(['submission_id' => $article->submission_id, 'report_due_date' => '2026-05-01']);

        $this->inJournal(fn () => PublicationPublished::dispatch($article, $this->manager));
        $this->assertSame('2027-02-01', $grant->refresh()->report_due_date->toDateString());
        $this->assertSame('2026-05-01', $known->refresh()->report_due_date->toDateString());

        $this->artisan('funding:reports physics')->expectsOutputToContain('2027-02-01')->assertSuccessful();

        Queue::fake();
        $this->inJournal(fn () => PublicationPublished::dispatch($article, $this->manager));
        Queue::assertPushed(CallQueuedListener::class, fn (CallQueuedListener $job) => $job->class === ExpectReports::class);
    }

    public function test_authors_are_reminded_once(): void
    {
        Mail::fake();
        $soon = $this->grant(['funder' => 'Soon', 'report_due_date' => today()->addDays(14)]);
        $this->grant(['report_due_date' => today()->addDays(15)]);
        $this->grant(['report_due_date' => today()->addDays(3), 'report_date' => today()]);
        $this->grant(['report_due_date' => null]);

        $this->remind();
        $this->remind();
        Mail::assertQueued(GrantReportDue::class, 1);
        Mail::assertQueued(GrantReportDue::class, fn (GrantReportDue $mail) => $mail->hasTo('author@example.org'));

        $this->actingAs($this->manager)->patchJson("$this->url/plugins/funding/submissions/{$this->submission->id}/grants/$soon->id", ['reportDueDate' => today()->addDays(10)->toDateString()])->assertOk();
        $this->remind();
        Mail::assertQueued(GrantReportDue::class, 2);

        $this->grant(['report_due_date' => today()->addDay()]);
        $this->enablePlugin('funding', $this->journal, ['remind_days_before' => 0]);
        $this->remind();
        Mail::assertQueued(GrantReportDue::class, 2);
    }

    /** Its text comes from the messages of the plugin, until the journal writes another. */
    public function test_the_email_has_a_text_that_the_journal_can_change(): void
    {
        $grant = $this->grant(['funder' => 'Moss Fund', 'report_due_date' => '2027-01-31']);
        $subject = fn () => tap(new GrantReportDue($this->submission, $grant)->to($this->author), fn (GrantReportDue $mail) => $mail->render())->subject;
        $this->assertStringStartsWith('Your report to Moss Fund is due on ', $subject());
        $this->assertStringContainsString('2027', $subject());

        $this->actingAs($this->manager);
        $templates = "$this->url/emailTemplates";
        $this->getJson("$templates/FUNDING_REPORT_DUE")->assertOk()
            ->assertJsonPath('data.subject.en', 'Your report to {$funder} is due on {$reportDue}');
        $this->patchJson("$templates/FUNDING_REPORT_DUE", ['subject' => ['en' => 'Report for {$funder}']])->assertOk();
        $this->app->forgetScopedInstances();
        $this->assertSame('Report for Moss Fund', $subject());

        $this->enablePlugin('funding', $this->journal)->setEnabled(false);
        $this->app->forgetScopedInstances();
        $this->getJson("$templates/FUNDING_REPORT_DUE")->assertNotFound();
    }

    /** @param array<string, mixed> $attributes */
    private function grant(array $attributes): Grant
    {
        return Grant::create(['submission_id' => $this->submission->id, 'funder' => 'Moss Fund', ...$attributes]);
    }

    /** As in a request. Without a journal no plugin is active. */
    private function inJournal(Closure $action): mixed
    {
        return app(CurrentJournal::class)->run($this->journal, $action);
    }

    private function remind(): void
    {
        array_find(app(Schedule::class)->events(), fn (Event $event) => $event->description === 'funding:reminders')->run($this->app);
    }
}
