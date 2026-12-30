<?php

namespace Tests\Feature\Orcid;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Pkp\Core\Enums\ContributorType;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Events\DecisionRecorded;
use Pkp\Core\Jobs\DepositOrcidWork;
use Pkp\Core\Jobs\RevokeOrcidAccess;
use Pkp\Core\Mail\Orcid\CollectOrcid;
use Pkp\Core\Mail\Orcid\RequestOrcidAuthorization;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Decision;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\Submission;

/** Asking contributors by email, and what they answer at ORCID. */
final class OrcidRequestTest extends OrcidTestCase
{
    private Submission $submission;

    private Contributor $contributor;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        $this->submission = $this->submission();
        $this->contributor = $this->contributor($this->submission->currentPublication, ['email' => 'ana@example.org']);
    }

    public function test_a_contributor_is_asked_and_confirms_the_id(): void
    {
        $this->actAs($this->manager);
        $this->postJson($this->toPublication($this->submission->currentPublication, "contributors/{$this->contributor->id}/orcid/request"))
            ->assertOk()->assertJsonPath('data.orcidVerificationRequested', true)->assertDontSee('orcidEmailToken');

        $link = null;
        Mail::assertQueued(RequestOrcidAuthorization::class, function (RequestOrcidAuthorization $mail) use (&$link) {
            $link = $mail->authorOrcidUrl();
            $mail->assertFrom('office@example.org');

            return $mail->hasTo('ana@example.org');
        });
        parse_str((string) parse_url($link, PHP_URL_QUERY), $query);
        $this->assertStringStartsWith('https://sandbox.orcid.org/oauth/authorize?', $link);
        $this->assertSame(['APP-1', 'code', '/activities/update'], [$query['client_id'], $query['response_type'], $query['scope']]);
        $this->assertStringContainsString("/{$this->journal->path}/orcid/verify?token=", $query['redirect_uri']);

        Http::fake([self::API.'oauth/token' => Http::response($this->tokenAnswer())]);
        // Also in a journal that is not open yet.
        $this->journal->update(['enabled' => false]);
        $response = $this->followingRedirects()->get($query['redirect_uri'].'&code=abc123')->assertOk()
            ->assertSee(self::ID)->assertSee(__('orcid.verify.success'))->assertSee(__('orcid.verify.sendSubmissionToOrcid.notpublished'))
            ->assertDontSee(self::TOKEN);
        $this->assertStringStartsWith('10;url=', $response->headers->get('Refresh'));
        Http::assertSent(fn ($request) => $request['code'] === 'abc123' && $request['client_secret'] === 'client-secret' && $request['grant_type'] === 'authorization_code');

        $contributor = $this->contributor->fresh();
        $this->assertSame('https://sandbox.orcid.org/'.self::ID, $contributor->orcid);
        $this->assertTrue($contributor->is_orcid_verified);
        $this->assertSame(self::TOKEN, $contributor->orcid_access_token);
        $this->assertTrue($contributor->hasOrcidAccess());
        $this->assertNull($contributor->orcid_email_token);

        // Nobody can read the tokens in the database.
        $stored = DB::table('author_settings')->where('author_id', $contributor->id)->pluck('setting_value')->implode(' ');
        $this->assertStringNotContainsString(self::TOKEN, $stored);
        $this->assertStringNotContainsString('refresh-1', $stored);

        // The link works once.
        $this->followingRedirects()->get($query['redirect_uri'].'&code=abc123')->assertOk()->assertSee(__('orcid.verify.duplicateOrcid'));
        $this->postJson($this->toPublication($this->submission->currentPublication, "contributors/$contributor->id/orcid/request"))
            ->assertConflict()->assertJsonPath('code', 'orcid_verified');
    }

    public function test_the_public_api_only_collects_ids(): void
    {
        $this->journal->update(['orcid_api_type' => 'publicProduction']);
        $this->actAs($this->manager)->accessIn($this->journal);
        $this->postJson($this->toPublication($this->submission->currentPublication, "contributors/{$this->contributor->id}/orcid/request"))->assertOk();
        Mail::assertQueued(CollectOrcid::class, fn (CollectOrcid $mail) => str_contains($mail->authorOrcidUrl(), 'https://orcid.org/oauth/authorize?')
            && str_contains($mail->authorOrcidUrl(), urlencode('/authenticate')));

        Http::fake(['https://pub.orcid.org/oauth/token' => Http::response($this->tokenAnswer('/authenticate'))]);
        $this->get($this->answerTo($this->contributor).'&code=x')->assertSee(__('orcid.verify.success'))->assertDontSee(__('orcid.verify.sendSubmissionToOrcid.notpublished'));
        $this->assertSame('https://orcid.org/'.self::ID, $this->contributor->fresh()->orcid);
    }

    public function test_who_cannot_be_asked(): void
    {
        $this->actAs($this->manager);
        $url = fn (Contributor $contributor) => $this->toPublication($this->submission->currentPublication, "contributors/$contributor->id/orcid/request");

        $this->contributor->update(['email' => null]);
        $this->postJson($url($this->contributor))->assertConflict()->assertJsonPath('code', 'email_missing');

        $this->contributor->update(['email' => 'ana@example.org', 'contributor_type' => ContributorType::Organization]);
        $this->postJson($url($this->contributor))->assertConflict()->assertJsonPath('code', 'not_a_person');

        $this->journal->update(['orcid_enabled' => false]);
        $this->postJson($url($this->contributor))->assertConflict()->assertJsonPath('code', 'orcid_disabled');

        $this->actAs($this->author($this->submission, canEdit: false));
        $this->postJson($url($this->contributor))->assertForbidden();
        Mail::assertNothingQueued();
    }

    public function test_the_answer_can_be_no_and_something_can_go_wrong(): void
    {
        $this->contributor->update(['orcid_email_token' => 'secret', 'orcid_verification_requested' => true]);
        $url = "/{$this->journal->path}/orcid/verify?state={$this->submission->current_publication_id}&author_id={$this->contributor->id}";

        $this->get("$url&token=wrong&code=1")->assertOk()->assertSee(__('orcid.verify.failure'))->assertSee(__('orcid.failure.contact'));
        $this->get("$url&code=1")->assertSee(__('orcid.verify.failure'));
        $this->get("$url&token[]=secret&code=1")->assertSee(__('orcid.verify.failure'));
        $this->get("$url&token=secret")->assertSee(__('orcid.authFailure'));

        Http::fake([self::API.'oauth/token' => Http::sequence()
            ->push(['error' => 'invalid_grant', 'error_description' => 'Invalid authorization code: 1'], 400)
            ->push(['error' => 'invalid_client'], 401)
            ->push('', 503)
            ->pushResponse(fn () => throw new ConnectionException('no route'))]);
        $this->get("$url&token=secret&code=1")->assertSee(__('orcid.authFailure'));
        $this->get("$url&token=secret&code=1")->assertSee(__('orcid.invalidClient'));
        $this->get("$url&token=secret&code=1")->assertSee(__('orcid.unreachable'));
        $this->get("$url&token=secret&code=1")->assertSee(__('orcid.unreachable'));
        $this->assertNull($this->contributor->fresh()->orcid);

        $this->get("$url&token=secret&error=access_denied&error_description=no")->assertOk()->assertSee(__('orcid.verify.denied'));
        $contributor = $this->contributor->fresh();
        $this->assertNotNull($contributor->orcid_access_denied);
        $this->assertNull($contributor->orcid_email_token);

        // Another journal has nothing to do with it.
        $this->get("/{$this->journal->path}/orcid/verify")->assertOk()->assertSee(__('orcid.verify.failure'));
    }

    public function test_authors_are_asked_when_their_article_is_accepted(): void
    {
        $denied = $this->contributor($this->submission->currentPublication, ['email' => 'b@example.org', 'orcid_access_denied' => '2026-01-01 00:00:00']);
        $verified = $this->connected($this->submission->currentPublication, ['email' => 'c@example.org']);
        $decision = Decision::factory()->for($this->submission)->create(['decision' => DecisionType::Accept]);

        event(new DecisionRecorded($decision));
        Mail::assertNothingQueued();

        $this->journal->update(['orcid_send_mail_to_authors_on_publication' => true]);
        event(new DecisionRecorded(Decision::factory()->for($this->submission)->create(['decision' => DecisionType::Decline])->fresh()));
        Mail::assertNothingQueued();

        event(new DecisionRecorded($decision->fresh()));
        Mail::assertQueued(RequestOrcidAuthorization::class, 1);
        Mail::assertQueued(RequestOrcidAuthorization::class, fn ($mail) => $mail->hasTo('ana@example.org'));

        config(['pkp.sandbox' => true]);
        event(new DecisionRecorded($decision->fresh()));
        Mail::assertQueued(RequestOrcidAuthorization::class, 1);
    }

    public function test_an_id_can_be_taken_away(): void
    {
        $contributor = $this->connected($this->submission->currentPublication);
        $this->actAs($this->manager);

        // The type cannot be changed while there is an iD.
        $this->deleteJson($this->toPublication($this->submission->currentPublication, "contributors/$contributor->id/orcid"))->assertNoContent();
        $this->assertNull($contributor->fresh()->orcid);
        $this->assertNull($contributor->fresh()->orcid_access_token);

        $job = null;
        Queue::assertPushed(function (RevokeOrcidAccess $revoke) use (&$job) {
            $job = $revoke;

            return true;
        });

        // The author still uses the same access in the account.
        $user = $this->reviewer();
        Http::fake(['https://sandbox.orcid.org/oauth/revoke' => Http::response([])]);
        app()->call([$job, 'handle']);
        Http::assertNothingSent();

        $user->forgetOrcidAccess();
        app()->call([$job, 'handle']);
        Http::assertSent(fn ($request) => $request['token'] === self::TOKEN && $request['client_id'] === 'APP-1');
    }

    public function test_a_later_version_gets_the_id_too_and_what_is_online_goes_to_the_record(): void
    {
        $publication = $this->submission->currentPublication;
        $this->contributor->update(['orcid_email_token' => 'secret']);
        $publication->update(['status' => PublicationStatus::Published, 'date_published' => '2026-03-01']);
        $copy = $this->submission->publications()->create([...$publication->only('section_id'), 'status' => PublicationStatus::Queued, 'last_modified' => now()]);
        $this->contributor->fresh()->replicate()->setRelations([])->fill(['publication_id' => $copy->id])->save();
        Http::fake([self::API.'oauth/token' => Http::response($this->tokenAnswer())]);

        $this->get($this->answerTo($this->contributor).'&code=x')->assertSee(__('orcid.verify.sendSubmissionToOrcid.soon'));

        $this->assertTrue($copy->contributors()->sole()->hasVerifiedOrcid());
        Queue::assertPushed(DepositOrcidWork::class, fn (DepositOrcidWork $job) => $job->contributorId === $this->contributor->id);
    }

    public function test_the_site_can_connect_all_journals(): void
    {
        $this->journal->update(['orcid_enabled' => false]);
        Site::current()->update([
            'orcid_enabled' => true, 'orcid_api_type' => 'publicSandbox', 'orcid_client_id' => 'APP-SITE', 'orcid_client_secret' => 's',
            'orcid_custom_redirect_base_url' => 'https://proxy.example.org',
        ]);
        $this->actAs($this->manager);
        $this->postJson($this->toPublication($this->submission->currentPublication, "contributors/{$this->contributor->id}/orcid/request"))->assertOk();
        Mail::assertQueued(CollectOrcid::class, fn ($mail) => str_contains($mail->authorOrcidUrl(), 'client_id=APP-SITE')
            && str_contains(urldecode($mail->authorOrcidUrl()), "https://proxy.example.org/{$this->journal->path}/orcid/verify"));
    }

    public function test_a_link_that_went_to_a_wrong_address_is_worth_nothing(): void
    {
        $this->contributor->update(['orcid_email_token' => 'secret', 'orcid_verification_requested' => true]);
        $link = $this->answerTo($this->contributor);
        $reviewer = $this->reviewer();
        $reviewer->update(['orcid_email_token' => 'secret']);

        $this->contributor->update(['country' => 'CZ']);
        $this->assertSame('secret', $this->contributor->fresh()->orcid_email_token);

        $this->contributor->update(['email' => 'right@example.org']);
        $reviewer->update(['email' => 'other@example.org']);

        $contributor = $this->contributor->fresh();
        $this->assertSame(['right@example.org', null], [$contributor->email, $contributor->orcid_email_token]);
        $this->assertNotTrue($contributor->orcid_verification_requested);
        $this->assertNull($reviewer->fresh()->orcid_email_token);
        $this->get("$link&code=x")->assertSee(__('orcid.verify.failure'));
        Http::assertNothingSent();
    }

    public function test_an_id_that_was_confirmed_is_not_replaced_by_that_of_somebody_else(): void
    {
        $this->contributor->fill([...self::access(), 'orcid_access_scope' => '/authenticate', 'orcid_email_token' => 'secret'])->save();
        $reviewer = $this->reviewer();
        $reviewer->update(['orcid_email_token' => 'secret']);
        $review = ReviewAssignment::factory()->for($this->submission)->for(ReviewRound::factory()->for($this->submission)->create())->create(['reviewer_id' => $reviewer->id]);
        $links = [
            "itemType=work&itemId={$this->submission->current_publication_id}&token=secret",
            "itemType=review&itemId=$review->review_id&userId=$reviewer->id&token=secret",
        ];
        $somebody = '0000-0001-5109-3700';

        Http::fake([self::API.'oauth/token' => Http::sequence()
            ->push([...$this->tokenAnswer(), 'orcid' => $somebody])
            ->push([...$this->tokenAnswer(), 'orcid' => $somebody])
            ->push($this->tokenAnswer())]);

        foreach ($links as $link) {
            $this->get("/{$this->journal->path}/orcid/updateScope?$link&code=x")->assertOk()
                ->assertSee(__('orcid.verify.otherOrcid', ['orcid' => "https://sandbox.orcid.org/$somebody"]));
        }

        $this->assertSame(['https://sandbox.orcid.org/'.self::ID, '/authenticate'], [$this->contributor->fresh()->orcid, $this->contributor->fresh()->orcid_access_scope]);
        $this->assertSame('https://sandbox.orcid.org/'.self::ID, $reviewer->fresh()->orcid);

        // The right person can still use the link.
        $this->get("/{$this->journal->path}/orcid/updateScope?$links[0]&code=x")->assertSee(__('orcid.verify.success'));
        $this->assertSame('/activities/update', $this->contributor->fresh()->orcid_access_scope);
    }

    public function test_what_is_no_person_keeps_no_id_and_no_link(): void
    {
        $this->actAs($this->manager);
        $address = $this->toPublication($this->submission->currentPublication, "contributors/{$this->contributor->id}");
        $organization = ['type' => 'organization', 'organizationName' => ['en' => 'Moss Society']];

        // Asked, but without an answer yet: the link is worth nothing afterwards.
        $this->contributor->update(['orcid_email_token' => 'secret', 'orcid_verification_requested' => true]);
        $link = $this->answerTo($this->contributor);
        $this->patchJson($address, $organization)->assertOk()->assertJsonPath('data.orcidVerificationRequested', null);
        $this->assertNull($this->contributor->fresh()->orcid_email_token);
        $this->get("$link&code=x")->assertSee(__('orcid.verify.failure'));

        // With an iD it has to be removed first, as long as somebody can do that.
        $this->patchJson($address, ['type' => 'person', 'givenName' => ['en' => 'Ana'], 'email' => 'ana@example.org'])->assertOk();
        $this->contributor->fresh()->fill(self::access())->save();
        $this->patchJson($address, $organization)->assertUnprocessable()->assertJsonValidationErrorFor('type');

        $this->journal->update(['orcid_enabled' => false]);
        $this->patchJson($address, $organization)->assertOk()->assertJsonPath('data.orcid', null);
        $contributor = $this->contributor->fresh();
        $this->assertSame([null, null, null], [$contributor->is_orcid_verified, $contributor->orcid_access_token, $contributor->orcid_access_scope]);
    }

    private function answerTo(Contributor $contributor): string
    {
        $contributor = $contributor->fresh();

        return "/{$this->journal->path}/orcid/verify?token=$contributor->orcid_email_token&state=$contributor->publication_id&author_id=$contributor->id";
    }
}
