<?php

namespace Tests\Feature\Mail;

use App\Enums\PaymentType;
use App\Mail\News;
use App\Mail\Subscriptions\PaymentRequested;
use App\Mail\Subscriptions\SubscriptionMail;
use App\Models\InstitutionalSubscription;
use App\Models\Issue;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Mail;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\Role;
use Pkp\Core\Installation\DefaultText;
use Pkp\Core\Invitations\InvitationLink;
use Pkp\Core\Mail\Accounts;
use Pkp\Core\Mail\Decisions\DecisionMail;
use Pkp\Core\Mail\Decisions\RecommendationMade;
use Pkp\Core\Mail\Mailables;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\News\AnnouncementPosted;
use Pkp\Core\Mail\News\EditorialReminder;
use Pkp\Core\Mail\News\StatisticsReport;
use Pkp\Core\Mail\Orcid\OrcidMail;
use Pkp\Core\Mail\Payments\PaymentAnnounced;
use Pkp\Core\Mail\Reviews\ReviewMail;
use Pkp\Core\Mail\Submissions;
use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Decision;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\Invitation;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Payments\PaymentData;
use Tests\RefreshDatabase;
use Tests\TestCase;

/** Every kind of email can be written with everything that its default text and its description mention. */
final class MailablesTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;

    private Submission $submission;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->journal = Journal::factory()->create(['contact_name' => 'Contact', 'contact_email' => 'contact@example.org', 'email_signature' => '<p>{$contextName}</p>']);
        $this->submission = Submission::factory()->create(['context_id' => $this->journal->id]);
        Contributor::factory()->create(['publication_id' => $this->submission->current_publication_id]);
    }

    public function test_there_is_an_email_for_every_default_text(): void
    {
        $this->assertEqualsCanonicalizing(
            array_keys(DefaultText::data('email_templates')),
            app(Mailables::class)->in($this->journal)->keys()->all(),
        );
    }

    public function test_every_email_has_the_values_of_its_default_text(): void
    {
        $user = User::factory()->create();

        foreach (app(Mailables::class)->in($this->journal) as $key => $class) {
            Mail::fake();
            $mail = $this->make($class);
            Mail::to($user)->send($mail);

            $html = $mail->render();
            $this->assertNotSame('', $mail->subject, $key);
            $this->assertDoesNotMatchRegularExpression('/\{\$\w+\}/', "$mail->subject $html", $key);
        }
    }

    public function test_every_value_has_a_description_and_can_be_shown(): void
    {
        foreach (app(Mailables::class)->in($this->journal) as $key => $class) {
            $type = MailType::of($class);
            $this->assertTrue(trans()->has($type->name), "$key: $type->name");
            $this->assertTrue(trans()->has($type->description), "$key: $type->description");

            $variables = $class::variables();

            foreach ($variables as $name => $variable) {
                $this->assertTrue($variable->description === null || trans()->has($variable->description), "$key: $name");
            }

            $values = $this->make($class)->to(User::factory()->create())->preview('en');
            $public = array_filter($variables, fn (Variable $variable) => ! $variable->secret);
            $this->assertSame([], array_diff_key($public, $values), $key);
        }
    }

    public function test_every_email_can_wait_in_the_queue(): void
    {
        foreach ([...app(Mailables::class)->in($this->journal), Submissions\TaskNotice::class] as $class) {
            $mail = $this->make($class)->to('reader@example.org')->written('Subject', 'Body');
            $copy = unserialize(serialize($mail));

            $this->assertSame($mail->render(), $copy->render(), $class);
        }
    }

    /** @param class-string<TemplateMail> $class */
    private function make(string $class): TemplateMail
    {
        return match (true) {
            is_a($class, DecisionMail::class, true) => new $class($this->decision($class === RecommendationMade::class ? DecisionType::RecommendAccept : DecisionType::Accept)),
            is_a($class, ReviewMail::class, true) => new $class($this->review()),
            is_a($class, SubscriptionMail::class, true) => new $class($this->subscription()),
            is_a($class, OrcidMail::class, true) => new $class($this->submission, 'https://orcid.org/oauth'),
            default => match ($class) {
                Submissions\RevisedVersionUploaded::class => new $class($this->submission, User::factory()->create()),
                Submissions\SubmissionAcknowledgementToOtherAuthors::class => new $class($this->submission, User::factory()->create()),
                Submissions\OtherAuthorsInformed::class => new $class($this->submission, User::factory()->create(), '<p>Accepted</p>'),
                Submissions\AuthorResponseRequested::class => new $class($this->review()->loadMissing('reviewRound')->reviewRound),
                Submissions\PublicationPublished::class => new $class($this->submission->loadMissing('currentPublication')->currentPublication),
                Submissions\TaskNotice::class => new $class(EditorialTask::factory()->task()->create(['assoc_id' => $this->submission->id])),
                PaymentRequested::class => new $class($this->submission, OpenPayment::factory()->create(['payment_data' => new PaymentData(PaymentType::Publication, $this->journal->id, '50.00', 'EUR')])),
                PaymentAnnounced::class => new $class($this->journal, OpenPayment::factory()->create(['payment_data' => new PaymentData(PaymentType::Publication, $this->journal->id, '50.00', 'EUR')]), User::factory()->create()),
                AnnouncementPosted::class => new $class(Announcement::factory()->create(['assoc_id' => $this->journal->id])),
                News\IssuePublished::class, News\IssueOpenToRead::class => new $class($this->issue()),
                EditorialReminder::class => new $class($this->journal, 3, [['submission' => $this->submission, 'task' => 'Assign a reviewer']]),
                StatisticsReport::class => new $class($this->journal, now(), 5, 1, 2, 0, 20),
                Accounts\PasswordReset::class, Accounts\ConfirmEmailForContext::class => new $class($this->journal, 'https://example.org/key'),
                Accounts\ConfirmEmailForSite::class => new $class('https://example.org/key'),
                Accounts\EmailChangeRequested::class => new $class($this->journal, 'new@example.org', 'https://example.org/yes', 'https://example.org/no'),
                Accounts\AccountCreated::class, Accounts\ReviewerAccountCreated::class => new $class($this->journal),
                Accounts\RoleEnded::class => new $class(new Collection([$this->giveRole(User::factory()->create(), Role::Author, $this->journal)])),
                Accounts\MastheadVisibilityChanged::class => new $class($this->userWithRole(Role::SectionEditor, $this->journal)->memberships()->first()),
                Accounts\InvitationToRoles::class => new $class($invitation = $this->invitation(), new InvitationLink($invitation, 'key')),
                default => new $class($this->submission),
            },
        };
    }

    private function decision(DecisionType $type): Decision
    {
        return Decision::factory()->inReview($this->review()->loadMissing('reviewRound')->reviewRound, $type)->create();
    }

    private function review(): ReviewAssignment
    {
        $round = $this->submission->reviewRounds()->first() ?? ReviewRound::factory()->create(['submission_id' => $this->submission->id]);

        return ReviewAssignment::factory()->create(['review_round_id' => $round->id])->fresh();
    }

    private function subscription(): Subscription
    {
        $subscription = Subscription::factory()->create(['journal_id' => $this->journal->id]);
        InstitutionalSubscription::factory()->create(['subscription_id' => $subscription->id]);

        return $subscription->fresh();
    }

    private function issue(): Issue
    {
        $issue = Issue::factory()->published()->create(['journal_id' => $this->journal->id]);
        $section = Section::factory()->create(['journal_id' => $this->journal->id]);
        Publication::whereKey($this->submission->current_publication_id)->update(['issue_id' => $issue->id, 'section_id' => $section->id, 'status' => 3]);

        return $issue->fresh();
    }

    private function invitation(): Invitation
    {
        $role = $this->giveRole(User::factory()->create(), Role::SectionEditor, $this->journal);
        $user = $this->userWithRole(Role::Author, $this->journal);

        return Invitation::factory()->create([
            'context_id' => $this->journal->id,
            'user_id' => $user->id,
            'inviter_id' => $this->userWithRole(Role::Manager, $this->journal)->id,
            'payload' => ['userGroupsToAdd' => [['userGroupId' => $role->id, 'dateStart' => '2030-01-01', 'dateEnd' => '2031-01-01', 'masthead' => true]]],
        ]);
    }
}
