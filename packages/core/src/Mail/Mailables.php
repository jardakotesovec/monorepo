<?php

namespace Pkp\Core\Mail;

use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Collection;
use Pkp\Core\Installation\DefaultText;
use Pkp\Core\Models\Context;
use Pkp\Core\Plugins\PluginManager;

/** All emails with a template. A plugin adds its own with Plugin::addMail(). */
#[Singleton]
final class Mailables
{
    /** @var list<class-string<TemplateMail>> An application has those that it has a text for in database/data/email_templates.php */
    private const array CORE = [
        Submissions\AuthorResponseRequested::class,
        Submissions\EditorAssigned::class,
        Submissions\OtherAuthorsInformed::class,
        Submissions\PublicationPublished::class,
        Submissions\RevisedVersionUploaded::class,
        Submissions\SubmissionAcknowledgement::class,
        Submissions\SubmissionAcknowledgementToOtherAuthors::class,
        Submissions\SubmissionNeedsEditor::class,
        Submissions\SubmissionSavedForLater::class,
        Submissions\VersionCreated::class,

        Reviews\AutomaticResponseReminder::class,
        Reviews\AutomaticReviewReminder::class,
        Reviews\ReviewAccepted::class,
        Reviews\ReviewAcknowledgement::class,
        Reviews\ReviewCancelled::class,
        Reviews\ReviewChanged::class,
        Reviews\ReviewCompleted::class,
        Reviews\ReviewDeclined::class,
        Reviews\ReviewReinstated::class,
        Reviews\ReviewReminder::class,
        Reviews\ReviewRequest::class,
        Reviews\ReviewRequestForNewRound::class,
        Reviews\ReviewRequestResent::class,
        Reviews\ReviewerUnassigned::class,

        Decisions\Accepted::class,
        Decisions\BackFromCopyediting::class,
        Decisions\BackFromProduction::class,
        Decisions\BackToSubmission::class,
        Decisions\DeclineReverted::class,
        Decisions\Declined::class,
        Decisions\DeclinedWithoutReview::class,
        Decisions\InitialDeclineReverted::class,
        Decisions\NewReviewRound::class,
        Decisions\RecommendationMade::class,
        Decisions\ResubmissionRequested::class,
        Decisions\ReviewRoundCancelled::class,
        Decisions\ReviewSkipped::class,
        Decisions\ReviewersInformed::class,
        Decisions\RevisionsRequested::class,
        Decisions\SentToProduction::class,
        Decisions\SentToReview::class,

        News\AnnouncementPosted::class,
        News\EditorialReminder::class,
        News\StatisticsReport::class,

        Accounts\AccountCreated::class,
        Accounts\ConfirmEmailForContext::class,
        Accounts\ConfirmEmailForSite::class,
        Accounts\EmailChangeRequested::class,
        Accounts\InvitationToRoles::class,
        Accounts\MastheadVisibilityChanged::class,
        Accounts\PasswordReset::class,
        Accounts\ReviewerAccountCreated::class,
        Accounts\RoleEnded::class,

        Orcid\CollectOrcid::class,
        Orcid\RequestOrcidAuthorization::class,
        Orcid\RequestOrcidScopeUpdate::class,

        Payments\PaymentAnnounced::class,
    ];

    /** @var array<class-string<TemplateMail>, string|null> the plugin that an email belongs to */
    private array $mailables;

    public function __construct(private readonly PluginManager $plugins)
    {
        $texts = DefaultText::data('email_templates');
        $used = array_filter(self::CORE, fn (string $mail) => isset($texts[MailType::of($mail)->key]));

        $this->mailables = array_fill_keys($used, null);
    }

    /**
     * An email of the application itself, sent whether or not a plugin is there.
     *
     * @param  class-string<TemplateMail>  $mail
     */
    public function addOwn(string $mail): void
    {
        $this->mailables[$mail] = null;
    }

    /** @param class-string<TemplateMail> $mail */
    public function add(string $mail, string $plugin): void
    {
        $this->mailables[$mail] = $plugin;
    }

    /** @return Collection<string, class-string<TemplateMail>> by key, without those that are switched off in the context */
    public function in(Context $context): Collection
    {
        return collect($this->mailables)
            ->filter(fn (?string $plugin) => $plugin === null || $this->plugins->isActive($plugin))
            ->keys()
            ->filter(fn (string $mail) => $mail::isEnabledIn($context))
            ->keyBy(fn (string $mail) => (string) MailType::of($mail)->key);
    }
}
