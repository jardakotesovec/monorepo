<?php

namespace Pkp\Core\Access;

use BackedEnum;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;

/** What one user may do with one submission. */
final readonly class SubmissionAccess
{
    /** @param list<SubmissionGrant> $grants */
    public function __construct(
        private array $grants,
        /** The method of the user's own active review, if there is one. */
        public ?ReviewMethod $reviewsWith = null,
        /** Wrote or reviews it, also if they do not have the role any more. */
        public bool $hasStake = false,
    ) {}

    /** Without a stage: in any stage. */
    public function has(BackedEnum $permission, ?WorkflowStage $stage = null): bool
    {
        return array_any($this->grants, fn (SubmissionGrant $grant) => $grant->allows($permission, $stage));
    }

    /** In one of the review stages. For what belongs to a round ask for its stage. */
    public function hasInReview(BackedEnum $permission): bool
    {
        return array_any(WorkflowStage::reviews(), fn (WorkflowStage $stage) => $this->has($permission, $stage));
    }

    /** @return list<WorkflowStage> the stages in which the user has this permission */
    public function stagesWith(BackedEnum $permission): array
    {
        return array_values(array_filter(
            [...WorkflowStage::configurable(), WorkflowStage::Done],
            fn (WorkflowStage $stage) => $this->has($permission, $stage),
        ));
    }

    /** Without a stage: in any stage. */
    public function isAuthor(?WorkflowStage $stage = null): bool
    {
        return array_any(
            $this->grants,
            fn (SubmissionGrant $grant) => $grant->role === Role::Author && $grant->allows(SubmissionPermission::View, $stage),
        );
    }

    public function isReviewer(): bool
    {
        return $this->reviewsWith !== null;
    }

    /** Sees the submission from the editorial side, not only as its author or reviewer. */
    public function isEditorial(): bool
    {
        return $this->has(SubmissionPermission::ViewWorkflow);
    }

    public function isAssignedAs(Role ...$roles): bool
    {
        return array_any(
            $this->grants,
            fn (SubmissionGrant $grant) => ! $grant->implicit && in_array($grant->role, $roles, true),
        );
    }

    public function isNone(): bool
    {
        return $this->grants === [];
    }
}
