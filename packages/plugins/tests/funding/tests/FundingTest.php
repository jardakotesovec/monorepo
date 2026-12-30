<?php

namespace Funding\Tests;

use Funding\ExpectReports;
use Funding\Grant;
use Funding\GrantReportDue;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\Role;
use Pkp\Core\Events\PublicationPublished;
use Pkp\Core\Jobs\UpdateSearchIndex;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Support\CurrentContext;
use Pkp\Core\Testing\HasPublishedWork;
use Pkp\Core\Testing\TestCase;

/** Runs in every application, as the plugin does. What only OJS has is tried in its FundingInJatsTest. */
final class FundingTest extends TestCase
{
    use HasPublishedWork;

    private User $author;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enablePlugin('funding', $this->context);
        $this->url = rtrim($this->apiOf($this->context, ''), '/');
        $this->author = User::factory()->create(['email' => 'author@example.org']);
        $this->assign($this->author, $this->submission, Role::Author, ['can_change_metadata' => true]);
    }

    public function test_the_field_is_saved_with_the_version(): void
    {
        $this->context->update(['supported_submission_metadata_locales' => ['en', 'fr_CA']]);
        $publication = $this->submission->currentPublication;
        $url = "$this->url/submissions/{$this->submission->id}/publications/$publication->id";
        $this->actingAs($this->manager);

        $this->patchJson($url, ['funderRole' => ['en' => 'None', 'fr_CA' => 'Aucun']])->assertOk()->assertJsonPath('data.funderRole.fr_CA', 'Aucun');
        $this->patchJson($url, ['funderRole' => ['en' => str_repeat('x', 2001)]])->assertUnprocessable();
        $this->assertSame('None', $publication->fresh()->getAttribute('funder_role')->in('en'));

        $this->enablePlugin('funding', $this->context)->setEnabled(false);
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
        $this->enablePlugin('funding', $this->context, ['role_required' => true]);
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
        $this->enablePlugin('funding', $this->context, ['role_required' => true]);
        $url = "$this->url/submissions/{$this->submission->id}";

        $wizard = $this->actingAs($this->author)->getJson("$url/wizard")->assertOk();
        $steps = array_column($wizard->json('data.steps'), null, 'step');
        $this->assertSame(['contributors', 'funding:grants', 'editors', 'review'], array_slice(array_keys($steps), -4));
        $this->assertSame('Funding', $steps['funding:grants']['label']);
        $this->assertStringContainsString('Who paid', $steps['funding:grants']['help']['en']);
        $this->assertSame('funding:grants', collect($wizard->json('data.problems'))->firstWhere('property', 'funderRole')['step']);

        // It is where the author goes on, until the plugin is switched off.
        $this->postJson("$url/saveForLater", ['step' => 'grants'])->assertUnprocessable()->assertJsonValidationErrors('step');
        $this->postJson("$url/saveForLater", ['step' => 'funding:grants'])->assertOk()->assertJsonPath('data.step', 'funding:grants');
        $this->enablePlugin('funding', $this->context)->setEnabled(false);
        $this->app->forgetScopedInstances();
        $wizard = $this->getJson("$url/wizard")->assertOk()->assertJsonPath('data.step', array_key_first($steps));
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

        $other = $this->otherSubmission();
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

        $this->enablePlugin('funding', $this->context)->setEnabled(false);
        $this->app->forgetScopedInstances();
        $this->assertNull($delivery());
    }

    public function test_the_filter_of_the_list(): void
    {
        $confirmed = $this->otherSubmission();
        $this->grant([]);
        $this->grant(['submission_id' => $confirmed->id, 'confirmed_at' => now()]);
        $this->otherSubmission();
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

    public function test_the_list_of_the_context_does_not_tell_reviewers_who_wrote_what(): void
    {
        $url = "$this->url/plugins/funding/grants";
        $this->grant(['funder' => 'Later', 'report_due_date' => '2027-05-01']);
        $this->grant(['funder' => 'Sooner', 'report_due_date' => '2027-02-01']);
        $this->grant(['funder' => 'Done', 'report_due_date' => '2026-02-01', 'report_date' => '2026-01-15']);
        $other = $this->otherSubmission();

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

    public function test_readers_see_it_beside_the_work(): void
    {
        $this->publish();
        $this->pageOfWork()->assertOk()->assertDontSee('Role of the funders')->assertDontSee('Funding');

        $this->publication()->update(['funder_role' => ['en' => 'They had none.']]);
        $this->grant(['funder' => 'Moss & Fern', 'number' => 'M-7']);
        $this->pageOfWork()->assertOk()->assertSee('They had none.')->assertSee('Moss & Fern, M-7');

        $this->enablePlugin('funding', $this->context)->setEnabled(false);
        $this->pageOfWork()->assertOk()->assertDontSee('They had none.');
    }

    public function test_the_search_finds_the_field(): void
    {
        $this->publish();
        $this->publication()->update(['funder_role' => ['en' => 'They counted the quokkas.']]);

        // Without a current context, as when the whole index is built anew.
        UpdateSearchIndex::dispatchSync($this->submission->id);
        $this->assertStringContainsString('quokkas', DB::table('submissions_fulltext')->where('submission_id', $this->submission->id)->value('body'));
    }

    public function test_reports_are_expected_after_the_publication(): void
    {
        $this->travelTo('2026-02-01');
        $grant = $this->grant([]);
        $known = $this->grant(['report_due_date' => '2026-05-01']);

        $this->publish();
        $this->assertSame('2027-02-01', $grant->refresh()->report_due_date->toDateString());
        $this->assertSame('2026-05-01', $known->refresh()->report_due_date->toDateString());

        $this->artisan('funding:reports', ['context' => $this->context->path])->expectsOutputToContain('2027-02-01')->assertSuccessful();

        Queue::fake();
        app(CurrentContext::class)->run($this->context, fn () => PublicationPublished::dispatch($this->publication(), $this->manager));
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
        $this->enablePlugin('funding', $this->context, ['remind_days_before' => 0]);
        $this->remind();
        Mail::assertQueued(GrantReportDue::class, 2);
    }

    /** Its text comes from the messages of the plugin, until the context writes another. */
    public function test_the_email_has_a_text_that_the_context_can_change(): void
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

        $this->enablePlugin('funding', $this->context)->setEnabled(false);
        $this->app->forgetScopedInstances();
        $this->getJson("$templates/FUNDING_REPORT_DUE")->assertNotFound();
    }

    /** @param array<string, mixed> $attributes */
    private function grant(array $attributes): Grant
    {
        return Grant::create(['submission_id' => $this->submission->id, 'funder' => 'Moss Fund', ...$attributes]);
    }

    private function otherSubmission(): Submission
    {
        return Submission::factory()->for($this->context, 'context')->create();
    }

    private function remind(): void
    {
        array_find(app(Schedule::class)->events(), fn (Event $event) => $event->description === 'funding:reminders')->run($this->app);
    }
}
