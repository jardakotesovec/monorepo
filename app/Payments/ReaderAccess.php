<?php

namespace App\Payments;

use App\Access\AccessResolver;
use App\Access\JournalPermission;
use App\Enums\AccessReason;
use App\Enums\PaymentType;
use App\Enums\PublicationAccess;
use App\Enums\PublicationStatus;
use App\Enums\PublishingMode;
use App\Models\CompletedPayment;
use App\Models\Institution;
use App\Models\InstitutionalSubscription;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Submission;
use App\Models\Subscription;
use App\Models\User;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * What one reader can open in one journal.
 *
 * Subscriptions and purchases are loaded once, when they are first needed, so
 * asking for all articles of an issue costs no more than asking for one.
 */
final class ReaderAccess
{
    /** @var array<int, CarbonImmutable> day on which the first version was published, by submission id */
    private array $firstPublished = [];

    /** @var array<string, bool>|null e.g. "9-12" for issue 12 */
    private ?array $purchases = null;

    public function __construct(
        private readonly Journal $journal,
        private readonly ?User $user,
        private readonly ?string $ip,
        private readonly Fees $fees,
        private readonly AccessResolver $resolver,
        private readonly HostNames $hostNames,
    ) {}

    /**
     * Load what the decisions about these publications need. Call it before
     * asking for more than one.
     *
     * @param  iterable<Publication>  $publications  with their submission and issue
     */
    public function prepare(iterable $publications): self
    {
        $publications = collect($publications);

        if ($this->user) {
            $this->resolver->preload($this->user, $publications->pluck('submission')->filter());
        }

        if ($this->journal->subscription_expiry_partial) {
            $this->loadFirstPublished($publications->pluck('submission_id')->unique()->all());
        }

        return $this;
    }

    /** @param bool $isPdf some journals keep only their PDF files for subscribers */
    public function toArticle(Publication $publication, bool $isPdf = true): AccessDecision
    {
        if ($this->canPreview($publication->submission)) {
            return AccessDecision::grant(AccessReason::Preview);
        }

        if (! $publication->isPublished()) {
            return AccessDecision::refuse(AccessReason::NotPublished);
        }

        $isOpen = $publication->access_status === PublicationAccess::Open || ($publication->issue?->isOpenAccess() ?? false);

        return $this->decide($isOpen, $isPdf, fn () => $this->firstPublished($publication), $publication->submission_id, $publication->issue);
    }

    /** Its own files. The articles are asked for one by one. */
    public function toIssue(Issue $issue, bool $isPdf = true): AccessDecision
    {
        if ($issue->published
            ? $this->user?->accessIn($this->journal)->has(JournalPermission::ViewUnpublished)
            : $this->user?->can('view', $issue)) {
            return AccessDecision::grant(AccessReason::Preview);
        }

        if (! $issue->published) {
            return AccessDecision::refuse(AccessReason::NotPublished);
        }

        return $this->decide($issue->isOpenAccess(), $isPdf, fn () => $issue->date_published, null, $issue);
    }

    /** The institution in whose network the reader is, if its subscription is valid today. */
    public function institution(): ?Institution
    {
        return $this->ip === null ? null : $this->subscriptionsOfNetwork()
            ->grantsAccess()
            ->with('institutionalSubscription.institution')
            ->first()?->institutionalSubscription->institution;
    }

    /** @param Closure(): ?CarbonImmutable $contentDate */
    private function decide(bool $isOpen, bool $isPdf, Closure $contentDate, ?int $submissionId, ?Issue $issue): AccessDecision
    {
        if ($this->journal->publishing_mode === PublishingMode::None) {
            return AccessDecision::refuse(AccessReason::JournalNotOnline);
        }

        if ($this->user === null && $this->journal->restrict_article_access && ! $this->isInSubscribedNetwork()) {
            return AccessDecision::refuse(AccessReason::SignInRequired);
        }

        if ($isOpen || $this->journal->publishing_mode === PublishingMode::OpenAccess) {
            return AccessDecision::grant(AccessReason::OpenAccess);
        }

        if (! $isPdf && $this->journal->restrict_only_pdf) {
            return AccessDecision::grant(AccessReason::NotRestrictedFormat);
        }

        $contentDate = $this->journal->subscription_expiry_partial ? $contentDate() : null;

        $reason = match (true) {
            $this->covers($this->institutionalSubscription(), $contentDate) => AccessReason::Institution,
            $this->covers($this->ownSubscription(), $contentDate) => AccessReason::Subscription,
            $this->hasPaid(PaymentType::PurchaseArticle, $submissionId), $this->hasPaid(PaymentType::PurchaseIssue, $issue?->id) => AccessReason::Purchase,
            $this->isMember() => AccessReason::Membership,
            default => null,
        };

        return $reason ? AccessDecision::grant($reason) : AccessDecision::refuse(
            AccessReason::SubscriptionRequired,
            $submissionId ? $this->fees->of($this->journal, PaymentType::PurchaseArticle) : null,
            $issue ? $this->fees->of($this->journal, PaymentType::PurchaseIssue) : null,
        );
    }

    /** Who works for the journal or wrote the article. Not who reviews it without knowing the authors. */
    private function canPreview(Submission $submission): bool
    {
        if ($this->user === null || $submission->isDraft()) {
            return false;
        }

        $access = $this->resolver->submission($this->user, $submission);

        return ($access->isAuthor() || $this->user->accessIn($this->journal)->has(JournalPermission::ViewUnpublished))
            && ! $access->reviewsWith?->hidesAuthor();
    }

    private function isInSubscribedNetwork(): bool
    {
        return $this->covers($this->institutionalSubscription(), null);
    }

    /** With the date of the content a subscription that has ended since still counts. */
    private function covers(?CarbonImmutable $until, ?CarbonImmutable $contentDate): bool
    {
        return $until !== null && ($until->endOfDay()->isFuture() || ($contentDate !== null && $until->endOfDay() >= $contentDate));
    }

    private function ownSubscription(): ?CarbonImmutable
    {
        return $this->user === null ? null : once(fn () => $this->lastDay(
            $this->journal->subscriptions()->getQuery()->individual()->where('user_id', $this->user->id),
        ));
    }

    private function institutionalSubscription(): ?CarbonImmutable
    {
        return $this->ip === null ? null : once($this->subscriptionOfNetwork(...));
    }

    private function subscriptionOfNetwork(): ?CarbonImmutable
    {
        return $this->lastDay($this->subscriptionsOfNetwork());
    }

    /** @return Builder<Subscription> of institutions that the computer of the reader belongs to */
    private function subscriptionsOfNetwork(): Builder
    {
        $ofJournal = fn (Builder $query) => $query->where('journal_id', $this->journal->id);
        // Finding out the name of a computer is slow. Only do it if it can make a difference.
        $host = InstitutionalSubscription::query()->where('domain', '!=', '')->whereHas('subscription', $ofJournal)->exists()
            ? $this->hostNames->of($this->ip)
            : null;

        return $this->journal->subscriptions()->getQuery()->institutional()
            ->whereHas('institutionalSubscription', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereHas('institution', fn (Builder $institution) => $institution->withIp($this->ip))
                ->when($host, fn (Builder $query) => $query->orWhere(fn (Builder $query) => $query->coveringHost($host)))));
    }

    /**
     * Until when somebody with these subscriptions can read. In the past if the last one has ended.
     *
     * @param  Builder<Subscription>  $subscriptions
     */
    private function lastDay(Builder $subscriptions): ?CarbonImmutable
    {
        return $subscriptions->grantsAccess(CarbonImmutable::create(1))->with('type')->get()
            ->map(fn (Subscription $subscription) => $subscription->type->neverExpires()
                ? CarbonImmutable::create(9999)
                : CarbonImmutable::instance($subscription->date_end))
            ->sortBy(fn (CarbonImmutable $date) => $date->getTimestamp())
            ->last();
    }

    private function hasPaid(PaymentType $type, ?int $itemId): bool
    {
        if ($this->user === null || $itemId === null) {
            return false;
        }

        $this->purchases ??= CompletedPayment::query()
            ->where('context_id', $this->journal->id)
            ->where('user_id', $this->user->id)
            ->whereIn('payment_type', [PaymentType::PurchaseArticle, PaymentType::PurchaseIssue])
            ->get(['completed_payment_id', 'payment_type', 'assoc_id'])
            ->mapWithKeys(fn (CompletedPayment $payment) => ["{$payment->payment_type->value}-$payment->assoc_id" => true])
            ->all();

        return isset($this->purchases["$type->value-$itemId"]);
    }

    /** Memberships are no longer sold. Those that were are good until they end. */
    private function isMember(): bool
    {
        $until = $this->user?->date_end_membership;

        return filled($until) && (ctype_digit($until) ? (int) $until : strtotime($until)) > time();
    }

    private function firstPublished(Publication $publication): CarbonImmutable
    {
        if (! array_key_exists($publication->submission_id, $this->firstPublished)) {
            $this->loadFirstPublished([$publication->submission_id]);
        }

        return $this->firstPublished[$publication->submission_id];
    }

    /** @param list<int> $submissionIds */
    private function loadFirstPublished(array $submissionIds): void
    {
        $dates = Publication::query()->toBase()
            ->whereIn('submission_id', $submissionIds)
            ->where('status', PublicationStatus::Published)
            ->groupBy('submission_id')
            ->selectRaw('submission_id, min(date_published) as first')
            ->pluck('first', 'submission_id');

        foreach ($submissionIds as $id) {
            $this->firstPublished[$id] = CarbonImmutable::parse($dates[$id] ?? 'today');
        }
    }
}
