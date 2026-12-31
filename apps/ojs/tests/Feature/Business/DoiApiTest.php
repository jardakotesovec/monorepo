<?php

namespace Tests\Feature\Business;

use App\Models\Issue;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Queue\Jobs\FakeJob;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Dois\DepositReceipt;
use Pkp\Core\Dois\DepositRefused;
use Pkp\Core\Enums\DoiStatus;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Extensions\Contracts\DoiRegistrationAgency;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Jobs\DepositDoi;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\EventLogEntry;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Galleys\Galley;
use Tests\RefreshDatabase;
use Tests\TestCase;
use Throwable;

final class DoiApiTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;

    private User $manager;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        FakeAgency::reset();
        app(Extensions::class)->add(DoiRegistrationAgency::class, FakeAgency::class);
        $this->journal = Journal::factory()->create([
            'enable_dois' => true, 'doi_prefix' => '10.1234', 'enabled_doi_types' => ['publication', 'representation', 'issue'],
            'registration_agency' => 'fake',
        ]);
        $this->url = "/api/v2/journals/{$this->journal->path}/dois";
        Sanctum::actingAs($this->manager = $this->userWithRole(Role::Manager, $this->journal));
    }

    public function test_the_settings_tell_what_can_be_done(): void
    {
        $this->getJson($this->url)->assertOk()->assertJson(['data' => [
            'isEnabled' => true, 'prefix' => '10.1234',
            'registrationAgency' => ['name' => 'fake', 'isConfigured' => true],
            'can' => ['assign' => true, 'deposit' => true],
        ]]);

        $this->journal->forceFill(['registration_agency' => null, 'doi_suffix_type' => 'customId'])->save();
        $this->getJson($this->url)->assertJsonPath('data.registrationAgency', null)
            ->assertJsonPath('data.can', ['assign' => false, 'deposit' => false]);
    }

    public function test_only_managers_have_access(): void
    {
        $publication = $this->publish();

        foreach ([Role::SectionEditor, Role::SubscriptionManager, Role::Author] as $role) {
            Sanctum::actingAs($this->userWithRole($role, $this->journal));
            $this->getJson("$this->url/submissions")->assertForbidden();
            $this->postJson("$this->url/assign", ['submissionIds' => [$publication->submission_id]])->assertForbidden();
            $this->putJson("$this->url/publication/$publication->id", ['doi' => '10.1234/a'])->assertForbidden();
        }
    }

    public function test_the_list_shows_every_doi_of_a_submission(): void
    {
        $publication = $this->publish('10.1234/abc');
        $galley = Galley::factory()->for($publication)->create(['label' => 'EPUB']);
        Submission::factory()->for($this->journal)->create(['submission_progress' => 'start']);

        $this->getJson("$this->url/submissions")->assertOk()->assertJsonCount(1, 'data')->assertJson(['data' => [[
            'id' => $publication->submission_id,
            'status' => 'published',
            'versions' => [[
                'publicationId' => $publication->id,
                'isPublished' => true,
                'isCurrent' => true,
                'dois' => [
                    ['type' => 'publication', 'id' => $publication->id, 'doi' => '10.1234/abc', 'status' => 'unregistered', 'can' => ['update' => true]],
                    ['type' => 'representation', 'id' => $galley->id, 'label' => 'EPUB', 'doi' => null, 'status' => null],
                ],
            ]],
        ]]]);
    }

    public function test_filters_and_search(): void
    {
        $registered = $this->publish('10.1234/abc', DoiStatus::Registered)->submission_id;
        $missing = $this->publish()->submission_id;
        $search = fn (array $query) => array_column($this->getJson("$this->url/submissions?".http_build_query($query))->assertOk()->json('data'), 'id');

        $this->assertSame([$missing, $registered], $search([]));
        $this->assertSame([$registered], $search(['filter' => 'registered']));
        $this->assertSame([$registered], $search(['filter' => 'hasDoi']));
        $this->assertSame([$missing], $search(['filter' => 'needsDoi']));
        $this->assertSame([], $search(['filter' => 'error']));
        $this->assertSame([$registered], $search(['search' => '10.1234/ab']));
        $this->getJson("$this->url/submissions?filter=unknown")->assertUnprocessable();
    }

    public function test_what_is_not_accepted_is_a_list_of_its_own(): void
    {
        $this->publish();
        $submission = Submission::factory()->for($this->journal)->create();
        Publication::factory()->for($submission)->create();

        $this->getJson("$this->url/submissions")->assertJsonCount(1, 'data');
        $this->getJson("$this->url/submissions?filter=notAccepted")->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $submission->id);

        $this->postJson("$this->url/assign", ['submissionIds' => [$submission->id]])->assertJsonPath('data.failed', []);
        $this->getJson("$this->url/submissions?filter=notAccepted")->assertJsonCount(0, 'data');
        $this->getJson("$this->url/issues?filter=notAccepted")->assertJsonCount(0, 'data');
    }

    public function test_a_manager_who_reviews_anonymously_learns_nothing_about_the_authors(): void
    {
        $publication = $this->publish();
        Contributor::factory()->for($publication)->create(['family_name' => ['en' => 'Lovelace']]);
        $this->getJson("$this->url/submissions?search=Lovelace")->assertJsonPath('data.0.authorsShort', 'Lovelace');

        $this->giveRole($this->manager, Role::Reviewer, $this->journal);
        ReviewAssignment::factory()->for(ReviewRound::factory()->create(['submission_id' => $publication->submission_id]))
            ->create(['reviewer_id' => $this->manager->id, 'review_method' => ReviewMethod::DoubleAnonymous]);

        $this->getJson("$this->url/submissions")->assertJsonPath('data.0.authorsShort', null)->assertDontSee('Lovelace');
        $this->getJson("$this->url/submissions?search=Lovelace")->assertJsonCount(0, 'data');
    }

    public function test_issues(): void
    {
        $issue = Issue::factory()->published()->for($this->journal)->create(['volume' => 7]);
        Issue::factory()->published()->create();

        $this->getJson("$this->url/issues?search=7")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.dois.0.id', $issue->id);
        $this->postJson("$this->url/assign", ['issueIds' => [$issue->id]])->assertOk()
            ->assertJsonPath('data', ['processed' => [['type' => 'issue', 'id' => $issue->id]], 'failed' => []]);
        $this->getJson("$this->url/issues?filter=needsDoi")->assertJsonCount(0, 'data');
        $this->assertNotNull($issue->refresh()->doi_id);
    }

    public function test_issues_can_be_limited_to_what_is_online_or_not(): void
    {
        [$online, $draft] = [Issue::factory()->published()->for($this->journal)->create(), Issue::factory()->for($this->journal)->create(['published' => false])];
        $ids = fn (string $filter) => $this->getJson("$this->url/issues?filter=$filter")->assertOk()->json('data.*.id');

        $this->assertSame([[$online->id], [$draft->id]], [$ids('published'), $ids('unpublished')]);
    }

    public function test_a_doi_is_typed_in_changed_and_removed(): void
    {
        $publication = $this->publish();
        $url = "$this->url/publication/$publication->id";

        $this->putJson($url, ['doi' => '10.1234/first'])->assertOk()->assertJsonPath('data.doi', '10.1234/first');
        $first = $publication->refresh()->doi_id;
        Doi::query()->whereKey($first)->first()->forceFill(['status' => DoiStatus::Error, 'registration_message' => 'Bad'])->save();

        $this->putJson($url, ['doi' => '10.1234/second'])->assertOk()
            ->assertJsonPath('data.status', 'unregistered')->assertJsonPath('data.registrationMessage', null);
        $this->putJson($url, ['doi' => null])->assertOk()->assertJsonPath('data.doi', null);
        $this->assertNull($publication->refresh()->doi_id);
        $this->assertSame(0, Doi::count());
        $this->assertSame(3, EventLogEntry::query()->where('event_type', SubmissionLogEvent::MetadataUpdated)->count(), 'Each of them is in the activity log.');
    }

    public function test_a_doi_typed_in_must_be_valid_and_unused(): void
    {
        $url = "$this->url/publication/{$this->publish()->id}";
        Doi::factory()->create(['doi' => '10.1234/taken']);

        $this->putJson($url, ['doi' => '10.1234/a b'])->assertUnprocessable();
        $this->putJson($url, ['doi' => '10.1234/'])->assertUnprocessable();
        $this->putJson($url, ['doi' => '10-1234/a'])->assertUnprocessable();
        $this->putJson($url, ['doi' => '10.1234/taken'])->assertConflict()->assertJsonPath('code', 'doi_in_use');

        // From an earlier publisher, and before the journal has a prefix.
        $this->journal->forceFill(['doi_prefix' => null])->save();
        $this->putJson($url, ['doi' => '10.9999/a'])->assertOk();
    }

    public function test_a_registered_doi_stays(): void
    {
        $publication = $this->publish('10.1234/a', DoiStatus::Registered);

        $this->putJson("$this->url/publication/$publication->id", ['doi' => '10.1234/b'])->assertConflict()->assertJsonPath('code', 'doi_registered');
        $this->putJson("$this->url/publication/$publication->id", ['doi' => null])->assertConflict();
    }

    public function test_versions_that_share_a_doi_keep_sharing_it(): void
    {
        $publication = $this->publish();
        $other = Publication::factory()->for($publication->submission)->create();

        $this->putJson("$this->url/publication/$publication->id", ['doi' => '10.1234/a'])->assertOk();
        $this->assertSame($publication->refresh()->doi_id, $other->refresh()->doi_id);
        $this->putJson("$this->url/publication/$other->id", ['doi' => '10.1234/b'])->assertOk();
        $this->assertSame('10.1234/b', $publication->refresh()->doi->doi);
    }

    public function test_things_of_other_journals_are_not_found(): void
    {
        $foreign = Publication::factory()->create();
        $issue = Issue::factory()->create();

        $this->putJson("$this->url/publication/$foreign->id", ['doi' => '10.1234/a'])->assertNotFound();
        $this->putJson("$this->url/issue/$issue->id", ['doi' => '10.1234/a'])->assertNotFound();
        $this->putJson("$this->url/chapter/1", ['doi' => '10.1234/a'])->assertNotFound();
        $this->postJson("$this->url/assign", ['submissionIds' => [$foreign->submission_id]])->assertUnprocessable();
        $this->postJson("$this->url/assign", ['submissionIds' => [$this->publish()->submission_id], 'issueIds' => [$issue->id]])->assertUnprocessable();
        $this->postJson("$this->url/assign", [])->assertUnprocessable();
    }

    public function test_what_readers_cannot_see_gets_none(): void
    {
        $this->journal->update(['enabled_doi_types' => ['publication', 'peerReview']]);
        $publication = $this->publish();
        $round = ReviewRound::factory()->create(['submission_id' => $publication->submission_id, 'publication_id' => $publication->id]);
        $review = ReviewAssignment::factory()->for($round)->create(['date_completed' => now(), 'date_considered' => now(), 'considered' => 2]);

        $this->putJson("$this->url/peerReview/$review->id", ['doi' => '10.1234/a'])->assertConflict()->assertJsonPath('code', 'not_public');
        $review->forceFill(['is_review_publicly_visible' => true])->save();
        $this->putJson("$this->url/peerReview/$review->id", ['doi' => '10.1234/a'])->assertOk()->assertJsonPath('data.type', 'peerReview');
    }

    public function test_marking(): void
    {
        $published = $this->publish('10.1234/a');
        $unpublished = $this->publish('10.1234/b');
        $unpublished->forceFill(['status' => PublicationStatus::Queued])->save();

        $this->postJson("$this->url/markRegistered", ['submissionIds' => [$published->submission_id, $unpublished->submission_id]])->assertOk()
            ->assertJsonPath('data.processed.0.id', $published->submission_id)
            ->assertJsonPath('data.failed.0.id', $unpublished->submission_id)
            ->assertJsonPath('data.failed.0.code', 'not_published');
        $this->assertSame(DoiStatus::Registered, $published->doi->refresh()->status);
        $this->assertSame(DoiStatus::Unregistered, $unpublished->doi->refresh()->status);

        $this->postJson("$this->url/markStale", ['submissionIds' => [$published->submission_id]])->assertOk();
        $this->assertSame(DoiStatus::Stale, $published->doi->refresh()->status);
        $this->postJson("$this->url/markUnregistered", ['submissionIds' => [$published->submission_id]])->assertOk();
        $this->assertSame(DoiStatus::Unregistered, $published->doi->refresh()->status);
    }

    public function test_a_deposit_is_registered(): void
    {
        $publication = $this->publish('10.1234/a');
        $galley = Galley::factory()->for($publication)->create(['doi_id' => Doi::factory()->for($this->journal)->create(['doi' => '10.1234/g'])->id]);

        $this->postJson("$this->url/deposit", ['submissionIds' => [$publication->submission_id]])->assertOk()->assertJsonCount(0, 'data.failed');

        $this->assertCount(1, FakeAgency::$deposits);
        $this->assertSame(['10.1234/a'], FakeAgency::$deposits[0]->dois->pluck('doi')->all());
        $doi = $publication->doi->refresh();
        $this->assertSame([DoiStatus::Registered, 'fake', 'Thank you'], [$doi->status, $doi->registration_agency, $doi->registration_message]);
        // This agency does not take galleys.
        $this->assertSame(DoiStatus::Unregistered, $galley->doi->refresh()->status);

        // Whoever chooses it can send it again, "Deposit All" leaves it out.
        $this->postJson("$this->url/depositAll")->assertAccepted();
        $this->assertCount(1, FakeAgency::$deposits);
        $this->postJson("$this->url/deposit", ['submissionIds' => [$publication->submission_id]])->assertJsonCount(0, 'data.failed');
        $this->assertCount(2, FakeAgency::$deposits);
    }

    public function test_a_deposit_that_fails_says_why(): void
    {
        $publication = $this->publish('10.1234/a');
        FakeAgency::$failure = 'Service unavailable';

        rescue(fn () => $this->withoutExceptionHandling()->postJson("$this->url/deposit", ['submissionIds' => [$publication->submission_id]]), report: false);

        $doi = $publication->doi->refresh();
        $this->assertSame([DoiStatus::Error, 'Service unavailable'], [$doi->status, $doi->registration_message]);
    }

    public function test_addresses_and_passwords_of_a_service_that_is_down_are_not_shown(): void
    {
        $publication = $this->publish('10.1234/a');
        Http::fake(fn () => throw new ConnectionException('cURL error 28 for https://agency.test/?pwd=secret'));
        FakeAgency::$answers = [rescue(fn () => Http::get('https://agency.test'), fn (Throwable $exception) => $exception, false)];

        rescue(fn () => $this->withoutExceptionHandling()->postJson("$this->url/deposit", ['submissionIds' => [$publication->submission_id]]), report: false);

        $this->assertSame('Fake agency could not be reached or did not work. Try again later.', $publication->doi->refresh()->registration_message);
    }

    public function test_a_service_that_stays_away_is_no_failed_job(): void
    {
        $publication = $this->publish('10.1234/a');
        $publication->doi->forceFill(['status' => DoiStatus::Submitted])->save();
        $deposit = function (int $attempt) use ($publication): FakeJob {
            FakeAgency::$answers = [new ConnectionException('cURL error 28')];
            $job = new DepositDoi($this->journal->id, $publication->submission->getMorphClass(), $publication->submission_id, [$publication->doi_id])->setJob($queued = new FakeJob);
            $queued->attempts = $attempt;
            app()->call($job->handle(...));

            return $queued;
        };

        $this->assertThrows(fn () => $deposit(1), ConnectionException::class);
        $this->assertSame(DoiStatus::Submitted, $publication->doi->refresh()->status);
        $this->assertFalse($deposit(3)->hasFailed());
        $this->assertSame(DoiStatus::Error, $publication->doi->refresh()->status);
    }

    public function test_an_agency_that_answers_later_is_asked_again(): void
    {
        $publication = $this->publish('10.1234/a');
        FakeAgency::$answers = [DepositReceipt::pending('Received', 'batch-1'), DepositReceipt::pending('Received', 'batch-1'), DepositReceipt::registered('Done', 'batch-1')];

        $this->postJson("$this->url/deposit", ['submissionIds' => [$publication->submission_id]])->assertOk();

        $doi = $publication->doi->refresh();
        $this->assertSame([DoiStatus::Registered, 'Done', 'batch-1'], [$doi->status, $doi->registration_message, $doi->registration_reference]);
    }

    public function test_nobody_waits_for_an_answer_for_ever(): void
    {
        $publication = $this->publish('10.1234/a');
        FakeAgency::$answers = array_fill(0, 10, DepositReceipt::pending('Received', 'batch-1'));

        $this->postJson("$this->url/deposit", ['submissionIds' => [$publication->submission_id]])->assertOk();

        $this->assertSame(DoiStatus::Error, $publication->doi->refresh()->status);
        $this->assertStringContainsString('batch-1', $publication->doi->registration_message);
        $this->assertCount(3, FakeAgency::$answers);
    }

    public function test_what_the_agency_refuses_is_not_sent_again(): void
    {
        $publication = $this->publish('10.1234/a');
        FakeAgency::$answers = [new DepositRefused('The title is missing')];

        $this->postJson("$this->url/deposit", ['submissionIds' => [$publication->submission_id]])->assertOk();

        $doi = $publication->doi->refresh();
        $this->assertSame([DoiStatus::Error, 'The title is missing'], [$doi->status, $doi->registration_message]);
        $this->assertCount(1, FakeAgency::$deposits);
    }

    public function test_the_page_learns_what_the_agency_needs_and_where_its_record_is(): void
    {
        $this->publish('10.1234/a', DoiStatus::Registered)->doi->forceFill(['registration_agency' => 'fake'])->save();
        $this->getJson("$this->url/submissions")
            ->assertJsonPath('data.0.versions.0.dois.0.registrationAgencyTitle', 'Fake agency')
            ->assertJsonPath('data.0.versions.0.dois.0.recordUrl', 'https://fake.test/10.1234/a');

        FakeAgency::$problems = ['Enter an account.'];
        $this->getJson($this->url)->assertJsonPath('data.registrationAgency.isConfigured', false)
            ->assertJsonPath('data.registrationAgency.problems', ['Enter an account.'])
            ->assertJsonPath('data.can.deposit', false);
        $this->postJson("$this->url/depositAll")->assertConflict();
    }

    public function test_a_demonstration_site_sends_nothing(): void
    {
        config(['pkp.sandbox' => true]);
        $publication = $this->publish('10.1234/a');

        $this->postJson("$this->url/deposit", ['submissionIds' => [$publication->submission_id]])->assertOk()->assertJsonPath('data.failed.0.code', 'sandbox');
        $this->assertSame([], FakeAgency::$deposits);
        $this->assertSame(DoiStatus::Unregistered, $publication->doi->refresh()->status);
    }

    public function test_everything_that_is_open_can_be_deposited_at_once(): void
    {
        $open = $this->publish('10.1234/a');
        $this->publish('10.1234/b', DoiStatus::Registered);
        $this->publish();
        $issue = Issue::factory()->published()->for($this->journal)->create(['doi_id' => Doi::factory()->for($this->journal)->create(['status' => DoiStatus::Stale])->id]);

        $this->postJson("$this->url/depositAll")->assertAccepted();

        $this->assertCount(2, FakeAgency::$deposits);
        $this->assertSame(DoiStatus::Registered, $open->doi->refresh()->status);
        $this->assertSame(DoiStatus::Registered, $issue->doi->refresh()->status);
    }

    public function test_without_an_agency_there_is_no_deposit(): void
    {
        $this->journal->forceFill(['registration_agency' => null])->save();

        $this->postJson("$this->url/depositAll")->assertConflict()->assertJsonPath('code', 'no_registration_agency');
    }

    public function test_export(): void
    {
        $publication = $this->publish('10.1234/a', DoiStatus::Registered);

        $this->postJson("$this->url/export", ['submissionIds' => [$publication->submission_id]])->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename=dois.xml')->assertSee('10.1234/a', false);
        $this->postJson("$this->url/export", ['submissionIds' => [$this->publish()->submission_id]])->assertConflict();
    }

    public function test_nothing_can_be_changed_while_dois_are_off(): void
    {
        $publication = $this->publish();
        $this->journal->forceFill(['enable_dois' => false])->save();

        $this->putJson("$this->url/publication/$publication->id", ['doi' => '10.1234/a'])->assertConflict()->assertJsonPath('code', 'dois_disabled');
        $this->postJson("$this->url/assign", ['submissionIds' => [$publication->submission_id]])->assertConflict();
        $this->getJson("$this->url/submissions")->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_the_number_of_queries_does_not_grow(): void
    {
        $this->journal->forceFill(['enabled_doi_types' => ['publication', 'representation', 'peerReview']])->save();
        $add = function () {
            $publication = $this->publish('10.1234/'.fake()->unique()->word());
            Galley::factory()->for($publication)->create();
            Contributor::factory()->for($publication)->create();
            ReviewAssignment::factory()->for(ReviewRound::factory()->create(['submission_id' => $publication->submission_id, 'publication_id' => $publication->id]))->create();
        };
        $count = function () {
            app(AccessResolver::class)->forget();

            return count($this->queriesOf(fn () => $this->getJson("$this->url/submissions")->assertOk()));
        };
        $add();
        $count();
        $one = $count();
        $add();
        $add();

        $this->assertSame($one, $count());
    }

    private function publish(?string $doi = null, DoiStatus $status = DoiStatus::Unregistered): Publication
    {
        $submission = Submission::factory()->for($this->journal)->create([
            'submission_progress' => '', 'status' => SubmissionStatus::Published, 'stage_id' => WorkflowStage::Production,
        ]);
        $publication = Publication::factory()->for($submission)->create();
        $publication->forceFill([
            'status' => PublicationStatus::Published, 'date_published' => today(),
            'doi_id' => $doi ? Doi::factory()->for($this->journal)->create(['doi' => $doi, 'status' => $status])->id : null,
        ])->save();
        $submission->forceFill(['current_publication_id' => $publication->id])->save();

        return $publication;
    }
}
