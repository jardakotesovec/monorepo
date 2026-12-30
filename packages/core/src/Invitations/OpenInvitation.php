<?php

namespace Pkp\Core\Invitations;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Pkp\Core\Access\ContextPermission;
use Pkp\Core\Enums\InvitationType;
use Pkp\Core\Enums\Role;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Invitation;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\User;
use Pkp\Core\Support\Localized;
use SensitiveParameter;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * An invitation that can be answered, in the hands of somebody with its key.
 *
 * The key stands for the invitation, not for an account: it signs nobody in.
 * The one exception is the link for reviewers, if the context wants it.
 */
final readonly class OpenInvitation
{
    private function __construct(
        public Invitation $invitation,
        /** The account that the invitation is for, or null if one has to be made. */
        public ?User $account,
        private ?User $visitor,
    ) {}

    /**
     * @throws NotFoundHttpException if there is none or the key is wrong
     * @throws StateConflict if it was answered, withdrawn or has expired
     */
    public static function find(?Context $context, int $id, #[SensitiveParameter] string $key, ?User $visitor): self
    {
        $invitation = Invitation::query()->where('context_id', $context?->id)->find($id);

        if (! $invitation?->hasKey($key)) {
            throw new NotFoundHttpException;
        }

        $open = new self($invitation, $invitation->user ?? User::findByEmail((string) $invitation->email), $visitor);

        if (! $invitation->isOpen() || ! $open->stillMakesSense()) {
            throw new StateConflict('invitation_closed', __('invitation.unavailable.description'));
        }

        return $open;
    }

    /** Null if the visitor can accept right away. */
    public function obstacle(): ?Obstacle
    {
        return match (true) {
            $this->visitor !== null => $this->account?->is($this->visitor) ? null : Obstacle::SignOut,
            $this->account === null => null,
            $this->needsSignIn($this->account) => Obstacle::SignIn,
            default => null,
        };
    }

    public function needsAccount(): bool
    {
        return $this->account === null;
    }

    /**
     * What the inviter knows of the person, to fill in the form for the account.
     *
     * @return array{givenName: Localized, familyName: Localized, affiliation: Localized, country: string|null}
     */
    public function suggestedAccount(): array
    {
        $payload = $this->invitation->payload ?? [];

        return [
            'givenName' => new Localized($payload['givenName'] ?? []),
            'familyName' => new Localized($payload['familyName'] ?? []),
            'affiliation' => new Localized($payload['affiliation'] ?? []),
            'country' => $payload['userCountry'] ?? null,
        ];
    }

    /** The review that a link for reviewers leads to. */
    public function reviewAssignment(): ?ReviewAssignment
    {
        return ReviewAssignment::query()->find($this->invitation->payload['reviewAssignmentId'] ?? null);
    }

    /**
     * The roles that are offered, without those that were deleted since.
     *
     * @return Collection<int, OfferedRole>
     */
    public function roles(): Collection
    {
        return OfferedRole::of($this->invitation);
    }

    private function needsSignIn(User $account): bool
    {
        return match ($this->invitation->type) {
            // Otherwise a stranger who gets the mail because of a typing mistake could take the account.
            InvitationType::EmailChange => true,
            // Anybody can register with the address of somebody else, and would get the roles meant for them.
            InvitationType::UserRoles => ! $account->hasVerifiedEmail(),
            // A link in a mailbox is not enough for those who work for a context, here or elsewhere.
            InvitationType::ReviewerAccess => $account->must_change_password || $account->memberships()->notEnded()
                ->whereHas('userGroup', fn (Builder $groups) => $groups->whereNotIn('role_id', [Role::Author, Role::Reviewer, Role::Reader]))
                ->exists(),
            InvitationType::Registration => false,
        };
    }

    /** Things may have changed since it was sent. */
    private function stillMakesSense(): bool
    {
        return match ($this->invitation->type) {
            InvitationType::UserRoles => $this->account?->disabled !== true
                && $this->roles()->isNotEmpty()
                && $this->invitation->inviter?->disabled === false
                && $this->invitation->inviter->accessIn($this->invitation->context_id)->has(ContextPermission::ManageUsers),
            InvitationType::EmailChange => $this->account?->disabled === false,
            InvitationType::Registration => $this->account !== null && ! $this->account->hasVerifiedEmail(),
            InvitationType::ReviewerAccess => $this->account?->disabled === false && $this->isReviewOpen($this->reviewAssignment()),
        };
    }

    private function isReviewOpen(?ReviewAssignment $review): bool
    {
        return $review !== null
            && $this->invitation->context?->reviewer_access_keys_enabled === true
            && $review->reviewer_id === $this->invitation->user_id
            && ! $review->declined && ! $review->cancelled && $review->date_completed === null;
    }
}
