<?php

namespace Pkp\Core\Access;

use BackedEnum;
use Pkp\Core\Access\ContextPermission as J;
use Pkp\Core\Access\SubmissionPermission as S;
use Pkp\Core\Enums\Role;

/**
 * Who may do what. The one place that maps roles to permissions.
 *
 * - The context permissions of a role apply as long as the user has the role.
 * - The submission permissions of a role apply to submissions the user is
 *   assigned to with that role, in the stages the role is configured for.
 *   A role with AccessAllSubmissions has them everywhere.
 *
 * Settings of the role and of the assignment narrow this down. AccessResolver
 * applies them. Rules that depend on the state of a thing (e.g. only drafts can
 * be deleted by their author) are in the policies.
 *
 * Plugins grant permissions of their own, or widen existing ones, with grant().
 */
final class PermissionMatrix
{
    /** Needs "permit changes to settings" on the user group as well. */
    public const array NEEDS_SETTINGS_PERMIT = [J::ManageSettings, J::ManageUsers];

    /** Withheld from who is assigned to recommend only. In place of Decide they have Recommend, which no role has by itself. */
    public const array WITHHELD_FROM_RECOMMENDING = [S::Decide, S::Publish];

    /** Withheld from a manager who has a stake in the submission as author or reviewer. */
    public const array WITHHELD_ON_CONFLICT = [
        S::Decide, S::Recommend, S::ManageReviews, S::EditReviews, S::ViewReviewerIdentity,
        // Editors talk with reviewers there.
        S::ManageDiscussions,
    ];

    /** Withheld from managers, editors and assistants who must not know who wrote the submission: all of it names the authors. */
    public const array WITHHELD_FROM_ANONYMOUS_REVIEWER = [
        S::ViewAuthorIdentity, S::EditMetadata, S::ManageGalleys, S::ManageFiles, S::ManageLibrary, S::ManageNotes,
    ];

    /** @var array<int, list<BackedEnum>> by role id */
    private array $granted = [];

    /** @return list<J> */
    private function contextDefaults(Role $role): array
    {
        return match ($role) {
            // A site administrator can do everything in every context.
            Role::SiteAdmin => J::cases(),
            Role::Manager => J::cases(),
            Role::SectionEditor => [J::ViewUsers, J::ViewStatistics, J::UseEditorialTools, J::ViewUnpublished],
            Role::Assistant => [J::UseEditorialTools, J::ViewUnpublished],
            Role::SubscriptionManager => [J::ManageSubscriptions, J::ManageInstitutions, J::ViewUnpublished],
            Role::Author, Role::Reviewer, Role::Reader => [],
        };
    }

    /** @return list<S> */
    private function submissionDefaults(Role $role): array
    {
        return match ($role) {
            Role::SiteAdmin, Role::Manager => array_values(array_filter(S::cases(), fn (S $permission) => $permission !== S::Recommend)),
            Role::SectionEditor => [
                S::View, S::ViewWorkflow, S::ViewActivityLog, S::Submit, S::EditMetadata, S::ManageGalleys, S::Publish,
                S::Decide, S::ManageReviews, S::EditReviews,
                S::ViewReviewerIdentity, S::ViewAuthorIdentity, S::ViewParticipants, S::ManageParticipants,
                S::ManageFiles, S::ManageLibrary, S::Discuss, S::ManageNotes,
            ],
            Role::Assistant => [
                S::View, S::ViewWorkflow, S::EditMetadata, S::ManageGalleys, S::ManageReviews,
                S::ViewReviewerIdentity, S::ViewAuthorIdentity, S::ViewParticipants,
                S::ManageFiles, S::ManageLibrary, S::Discuss, S::ManageNotes,
            ],
            Role::Author => [S::View, S::Submit, S::EditMetadata, S::ViewAuthorIdentity, S::Discuss],
            // A reviewer is not assigned to a stage, but through the review.
            Role::Reviewer => [S::View, S::Discuss],
            Role::Reader, Role::SubscriptionManager => [],
        };
    }

    public function grant(BackedEnum $permission, Role ...$roles): void
    {
        foreach ($roles as $role) {
            $this->granted[$role->value][] = $permission;
        }
    }

    /** @return list<BackedEnum> */
    public function forContext(Role $role): array
    {
        return [...$this->contextDefaults($role), ...$this->granted[$role->value] ?? []];
    }

    /** @return list<BackedEnum> */
    public function forSubmission(Role $role): array
    {
        return [...$this->submissionDefaults($role), ...$this->granted[$role->value] ?? []];
    }
}
