<?php

namespace Tests\Feature\Orcid;

use App\Models\Issue;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\ReviewConsideration;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Events\PublicationChanged;
use Pkp\Core\Events\PublicationPublished;
use Pkp\Core\Jobs\DepositOrcidReview;
use Pkp\Core\Jobs\DepositOrcidWork;
use Pkp\Core\Mail\Orcid\RequestOrcidScopeUpdate;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\EventLogEntry;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;

/** Works and reviews on the records of people. */
final class OrcidDepositTest extends OrcidTestCase
{
    private const string WORKS = self::API.'v3.0/'.self::ID.'/work';

    private const string REVIEWS = self::API.'v3.0/'.self::ID.'/peer-review';

    private Submission $submission;

    private Publication $publication;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        $issue = Issue::factory()->for($this->journal)->create(['volume' => 3, 'number' => '2', 'published' => true]);
        $this->submission = $this->submission([
            'status' => PublicationStatus::Published, 'date_published' => '2026-03-01', 'issue_id' => $issue->id, 'pages' => '10–18',
            'title' => ['en' => 'Salt & <em>water</em>', 'fr_CA' => 'Sel et eau'], 'abstract' => ['en' => '<p>One.</p><p>Two.</p>'],
        ]);
        $this->publication = $this->submission->currentPublication;
        $this->publication->update(['doi_id' => Doi::factory()->create(['context_id' => $this->journal->id, 'doi' => '10.1234/abc'])->doi_id]);
    }

    public function test_an_article_is_added_and_kept_up_to_date(): void
    {
        $contributor = $this->connected($this->publication);
        $this->contributor($this->publication, ['given_name' => ['en' => 'Bo'], 'family_name' => ['en' => 'Chen']]);
        Http::fake([
            self::WORKS => Http::response('', 201, ['Location' => self::WORKS.'/733536']),
            self::WORKS.'/733536' => Http::response(['put-code' => 733536]),
        ]);

        $this->execute(new DepositOrcidWork($contributor->id));
        $this->assertSame('733536', $contributor->fresh()->orcid_work_put_code);
        $this->assertSame([SubmissionLogEvent::OrcidWorkSent], $this->history());

        /** @var Request $request */
        $request = Http::recorded()->last()[0];
        $this->assertSame('Bearer '.self::TOKEN, $request->header('Authorization')[0]);
        $this->assertStringStartsWith('application/vnd.orcid+json', $request->header('Content-Type')[0]);
        $work = $request->data();
        $this->assertSame('Salt & water', $work['title']['title']['value']);
        $this->assertSame(['value' => 'Sel et eau', 'language-code' => 'fr'], $work['title']['translated-title']);
        $this->assertSame('One. Two.', $work['short-description']);
        $this->assertSame('journal-article', $work['type']);
        $this->assertSame('03', $work['publication-date']['month']['value']);
        $this->assertContains(['external-id-type' => 'doi', 'external-id-value' => '10.1234/abc', 'external-id-url' => ['value' => 'https://doi.org/10.1234/abc'], 'external-id-relationship' => 'self'], $work['external-ids']['external-id']);
        $this->assertSame('issn', $work['external-ids']['external-id'][1]['external-id-type']);
        $this->assertSame(['first', 'additional'], array_column(array_column($work['contributors']['contributor'], 'contributor-attributes'), 'contributor-sequence'));
        $this->assertSame(self::ID, $work['contributors']['contributor'][0]['contributor-orcid']['path']);
        $this->assertStringContainsString('pages={10--18}', $work['citation']['citation-value']);
        $this->assertStringContainsString('title={Salt \& water}', $work['citation']['citation-value']);

        // The same again changes the entry and does not make a second one.
        $this->execute(new DepositOrcidWork($contributor->id));
        $this->assertSame('PUT', Http::recorded()->last()[0]->method());
        $this->assertSame(733536, Http::recorded()->last()[0]['put-code']);
        $this->assertCount(1, $this->history());
    }

    public function test_a_lost_answer_does_not_make_a_second_entry(): void
    {
        $contributor = $this->connected($this->publication);
        Http::fake([
            self::WORKS => Http::response(['error-code' => 9021, 'developer-message' => '409 Conflict: You have already added this activity (matched by external identifiers), please see element with put-code 55.'], 409),
            self::WORKS.'/55' => Http::response([]),
        ]);

        $this->execute(new DepositOrcidWork($contributor->id));
        $this->assertSame('55', $contributor->fresh()->orcid_work_put_code);
    }

    public function test_the_next_version_is_the_same_work(): void
    {
        $this->connected($this->publication, ['orcid_work_put_code' => '7']);
        $next = Publication::factory()->for($this->submission)->create(['status' => PublicationStatus::Published, 'section_id' => $this->section->id]);
        $contributor = $this->connected($next);
        Http::fake([self::WORKS.'/7' => Http::response([])]);

        // Not the one that readers see.
        $this->execute(new DepositOrcidWork($contributor->id));
        Http::assertNothingSent();

        $this->submission->update(['current_publication_id' => $next->id]);
        $this->execute(new DepositOrcidWork($contributor->id));
        Http::assertSentCount(1);
        $this->assertSame('7', $contributor->fresh()->orcid_work_put_code);
    }

    public function test_what_can_go_wrong(): void
    {
        $contributor = $this->connected($this->publication, ['orcid_work_put_code' => '7']);
        Http::fake([
            self::WORKS.'/7' => Http::sequence()->push(['user-message' => 'The title is empty.'], 400)->push('', 404)->push('', 503),
            self::WORKS => Http::sequence()->push(['error' => 'invalid_token'], 401),
        ]);

        $this->execute(new DepositOrcidWork($contributor->id));
        $this->assertStringContainsString('The title is empty.', (string) EventLogEntry::query()->latest('log_id')->first()->reason);

        // The person has deleted it. It stays so, unless somebody asks for it.
        $this->execute(new DepositOrcidWork($contributor->id));
        $this->execute(new DepositOrcidWork($contributor->id));
        Http::assertSentCount(2);

        $this->execute(new DepositOrcidWork($contributor->id, isWanted: true));
        $this->assertNull($contributor->fresh()->orcid_access_token);
        $this->assertNotNull($contributor->fresh()->orcid);
        $this->assertSame(array_fill(0, 3, SubmissionLogEvent::OrcidWorkFailed), $this->history());

        // ORCID is out of order: the queue tries again.
        $contributor->fresh()->update([...self::access(), 'orcid_work_put_code' => '7']);
        $this->assertThrows(fn () => $this->execute(new DepositOrcidWork($contributor->id)), RequestException::class);
        new DepositOrcidWork($contributor->id)->failed(null);
        $this->assertCount(4, $this->history());
    }

    public function test_who_has_not_allowed_it_is_asked_once(): void
    {
        $contributor = $this->connected($this->publication, ['orcid_access_scope' => '/authenticate', 'email' => 'ana@example.org']);
        $this->execute(new DepositOrcidWork($contributor->id));
        $this->execute(new DepositOrcidWork($contributor->id));
        Http::assertNothingSent();

        $link = '';
        Mail::assertQueued(RequestOrcidScopeUpdate::class, 1);
        Mail::assertQueued(RequestOrcidScopeUpdate::class, function ($mail) use (&$link) {
            $link = $mail->authorOrcidUrl();

            return $mail->hasTo('ana@example.org');
        });
        parse_str((string) parse_url($link, PHP_URL_QUERY), $query);
        Http::fake([self::API.'oauth/token' => Http::response($this->tokenAnswer())]);
        $this->followingRedirects()->get($query['redirect_uri'].'&code=1')->assertOk()->assertSee(__('orcid.verify.sendSubmissionToOrcid.soon'));
        $this->assertSame('/activities/update', $contributor->fresh()->orcid_access_scope);
    }

    public function test_access_that_is_over_or_of_another_website_is_not_used(): void
    {
        $expired = $this->connected($this->publication, ['orcid_access_expires_on' => '2020-01-01 00:00:00']);
        $other = $this->connected($this->publication, ['orcid' => 'https://orcid.org/'.self::ID, 'email' => null]);
        $this->execute(new DepositOrcidWork($expired->id));
        $this->execute(new DepositOrcidWork($other->id));
        $this->assertNull($expired->fresh()->orcid_access_token);

        config(['pkp.sandbox' => true]);
        $this->execute(new DepositOrcidWork($this->connected($this->publication)->id));
        Http::assertNothingSent();
    }

    public function test_what_is_published_and_changed_goes_to_the_records(): void
    {
        $contributor = $this->connected($this->publication);
        $this->contributor($this->publication);
        $review = $this->review();
        $this->review(['date_completed' => null]);

        event(new PublicationPublished($this->publication, null));
        Queue::assertPushed(DepositOrcidWork::class, 1);
        Queue::assertPushed(DepositOrcidWork::class, fn ($job) => $job->contributorId === $contributor->id);
        Queue::assertPushed(DepositOrcidReview::class, 1);
        Queue::assertPushed(DepositOrcidReview::class, fn ($job) => $job->reviewId === $review->id);

        $this->journal->update(['orcid_api_type' => 'publicSandbox']);
        event(new PublicationChanged($this->publication->fresh(), null));
        Queue::assertPushed(DepositOrcidWork::class, 1);
    }

    public function test_a_review_says_what_was_reviewed_only_if_it_is_open(): void
    {
        $review = $this->review();
        Http::fake([self::REVIEWS => Http::response('', 201, ['Location' => self::REVIEWS.'/12']), self::REVIEWS.'/*' => Http::response([])]);

        $this->execute(new DepositOrcidReview($review->id));
        $this->assertSame('12', $review->fresh()->orcid_review_put_code);
        $data = Http::recorded()->last()[0]->data();
        $this->assertSame('issn:2049-3630', $data['review-group-id']);
        $this->assertSame(['city' => 'Brno', 'country' => 'CZ'], $data['convening-organization']['address']);
        $this->assertSame((string) $review->review_round_id, $data['review-identifiers']['external-id'][0]['external-id-value']);
        $this->assertStringNotContainsString('Salt', json_encode($data));
        $this->assertSame([SubmissionLogEvent::OrcidReviewSent], $this->history());

        $open = $this->review(['review_method' => ReviewMethod::Open]);
        $this->execute(new DepositOrcidReview($open->id));
        $data = Http::recorded()->last()[0]->data();
        $this->assertSame('Salt & water', $data['subject-name']['title']['value']);
        $this->assertSame('10.1234/abc', $data['subject-external-identifier']['external-id-value']);

        // Before it is online nobody learns of it.
        $this->publication->update(['status' => PublicationStatus::Queued]);
        $this->execute(new DepositOrcidReview($open->id));
        $this->assertSame('PUT', Http::recorded()->last()[0]->method());
        $this->assertStringNotContainsString('Salt', Http::recorded()->last()[0]->body());
    }

    public function test_the_manager_learns_which_settings_are_missing(): void
    {
        $this->journal->update(['orcid_city' => null, 'online_issn' => null]);
        $this->execute(new DepositOrcidReview($this->review()->id));
        Http::assertNothingSent();
        $reason = EventLogEntry::query()->latest('log_id')->first()->reason;
        $this->assertStringContainsString(__('manager.setup.onlineIssn'), $reason);
        $this->assertStringContainsString(__('orcid.manager.settings.city'), $reason);
    }

    public function test_numbers_that_an_account_has_from_earlier_versions(): void
    {
        $review = $this->review();
        $review->reviewer->update(['orcid_review_put_code' => '99']);
        $summary = fn (string $client, int $code) => ['peer-review-summary' => [[
            'source' => ['source-client-id' => ['path' => $client]], 'put-code' => $code,
            'external-ids' => ['external-id' => [['external-id-type' => 'source-work-id', 'external-id-value' => (string) $review->review_round_id]]],
        ]]];
        Http::fake([
            self::API.'v3.0/'.self::ID.'/peer-reviews' => Http::response(['group' => [['peer-review-group' => [$summary('OTHER', 1), $summary('APP-1', 99)]]]]),
            self::REVIEWS.'/99' => Http::response([]),
        ]);

        $this->execute(new DepositOrcidReview($review->id));
        $this->assertSame('99', $review->fresh()->orcid_review_put_code);
        $this->assertNull($review->reviewer->fresh()->orcid_review_put_code);
        $this->assertSame('PUT', Http::recorded()->last()[0]->method());
    }

    public function test_an_editor_sends_it_again(): void
    {
        $contributor = $this->connected($this->publication);
        $review = $this->review();
        $this->actAs($this->manager);

        $this->postJson($this->toPublication($this->publication, "contributors/$contributor->id/orcid/deposit"))->assertAccepted();
        $this->assertContains('sendToOrcid', $this->getJson($this->to($this->submission, "reviewAssignments/$review->id"))->assertOk()->json('data.availableActions'));
        $this->postJson($this->to($this->submission, "reviewAssignments/$review->id/orcid/deposit"))->assertAccepted();
        Queue::assertPushed(DepositOrcidWork::class, fn ($job) => $job->isWanted);
        Queue::assertPushed(DepositOrcidReview::class, fn ($job) => $job->isWanted);

        $this->journal->update(['orcid_api_type' => 'publicSandbox']);
        $this->assertNotContains('sendToOrcid', $this->getJson($this->to($this->submission, "reviewAssignments/$review->id"))->json('data.availableActions'));
        $this->postJson($this->to($this->submission, "reviewAssignments/$review->id/orcid/deposit"))->assertConflict()->assertJsonPath('code', 'orcid_not_possible');

        $this->actAs($this->author($this->submission));
        $this->postJson($this->toPublication($this->publication, "contributors/$contributor->id/orcid/deposit"))->assertForbidden();
    }

    /** @param array<string, mixed> $attributes */
    private function review(array $attributes = []): ReviewAssignment
    {
        return ReviewAssignment::factory()->for(ReviewRound::factory()->for($this->submission)->state(['round' => $this->submission->reviewRounds()->count() + 1]))->create([
            'reviewer_id' => $this->reviewer()->id, 'submission_id' => $this->submission->id, 'date_confirmed' => now(), 'date_completed' => '2026-02-03 10:00:00',
            'considered' => ReviewConsideration::Considered, 'date_considered' => now(), ...$attributes,
        ])->fresh();
    }

    private function execute(DepositOrcidWork|DepositOrcidReview $job): void
    {
        app()->forgetScopedInstances();
        app()->call([$job, 'handle']);
    }

    /** @return list<SubmissionLogEvent> */
    private function history(): array
    {
        return EventLogEntry::query()->orderBy('log_id')->get()->pluck('event_type')->all();
    }
}
