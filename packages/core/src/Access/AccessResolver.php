<?php

namespace Pkp\Core\Access;

use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Pkp\Core\Access\SubmissionPermission as S;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroupMembership;

/**
 * Works out what a user may do in a context and with a submission.
 *
 * Lives for one request or job and loads everything once. Before a list of
 * submissions is checked one by one, call preload() with the whole list, so
 * that it stays at two queries.
 */
final class AccessResolver
{
    /** @var array<int, Collection<int, UserGroupMembership>> active memberships by user id */
    private array $memberships = [];

    /** @var array<string, ContextAccess> */
    private array $contexts = [];

    /** @var array<string, SubmissionAccess> */
    private array $submissions = [];

    /** @var array<string, SubmissionFileRules> */
    private array $fileRules = [];

    /** @var array<int, bool> by user id */
    private array $anonymousReviewers = [];

    public function __construct(private readonly PermissionMatrix $matrix) {}

    public function context(User $user, Context|int|null $context): ContextAccess
    {
        $contextId = $context instanceof Context ? $context->id : $context;

        return $this->contexts["$user->id-$contextId"] ??= $this->resolveContext($user, $contextId);
    }

    public function isSiteAdmin(User $user): bool
    {
        return $this->memberships($user)
            ->contains(fn (UserGroupMembership $membership) => $membership->userGroup->role_id === Role::SiteAdmin
                && $membership->userGroup->context_id === null);
    }

    /** Does the user review a submission, in any context, without being allowed to know who wrote it? */
    public function reviewsAnonymously(User $user): bool
    {
        return $this->anonymousReviewers[$user->id] ??= ReviewAssignment::query()
            ->active()
            ->hidingAuthors()
            ->where('reviewer_id', $user->id)
            ->whereHas('submission', fn (Builder $submissions) => $submissions->inReview())
            ->exists();
    }

    public function submission(User $user, Submission $submission): SubmissionAccess
    {
        if (! isset($this->submissions["$user->id-$submission->id"])) {
            $this->preload($user, [$submission]);
        }

        return $this->submissions["$user->id-$submission->id"];
    }

    public function fileRules(User $user, Submission $submission): SubmissionFileRules
    {
        return $this->fileRules["$user->id-$submission->id"] ??= new SubmissionFileRules($user, $submission, $this->submission($user, $submission));
    }

    /** @param iterable<Submission> $submissions */
    public function preload(User $user, iterable $submissions): void
    {
        $missing = collect($submissions)
            ->reject(fn (Submission $submission) => isset($this->submissions["$user->id-$submission->id"]))
            ->keyBy('submission_id');

        if ($missing->isEmpty()) {
            return;
        }

        // Most groups are there with the memberships. What is missing belongs to roles that have ended.
        $groups = $this->memberships($user)->pluck('userGroup')->keyBy('user_group_id');
        $assignments = StageAssignment::query()
            ->where('user_id', $user->id)
            ->whereIn('submission_id', $missing->keys())
            ->get()
            ->each(function (StageAssignment $assignment) use ($groups): void {
                if ($group = $groups->get($assignment->user_group_id)) {
                    $assignment->setRelation('userGroup', $group);
                }
            })
            // The names of the groups are not needed here.
            ->loadMissing(['userGroup' => fn ($query) => $query->without('settingRows'), 'userGroup.stages'])
            ->groupBy('submission_id');

        $reviews = ReviewAssignment::query()
            ->select(['review_id', 'submission_id', 'stage_id', 'review_method'])
            ->where('reviewer_id', $user->id)
            ->whereIn('submission_id', $missing->keys())
            // Refusing another round does not undo the review of the first one.
            ->active()
            ->orderBy('review_id')
            ->get()
            ->groupBy('submission_id');

        foreach ($missing as $id => $submission) {
            $this->submissions["$user->id-$id"] = $this->resolveSubmission(
                $this->context($user, $submission->context_id),
                $assignments->get($id, collect()),
                $reviews->get($id, collect()),
            );
        }
    }

    /** Call after changing roles or assignments within the same request. */
    public function forget(): void
    {
        $this->memberships = $this->contexts = $this->submissions = $this->fileRules = $this->anonymousReviewers = [];
    }

    /** @return Collection<int, UserGroupMembership> */
    private function memberships(User $user): Collection
    {
        return $this->memberships[$user->id] ??= $user->memberships()
            ->active()
            ->with(['userGroup' => fn ($query) => $query->without('settingRows')])
            ->get();
    }

    private function resolveContext(User $user, ?int $contextId): ContextAccess
    {
        $isSiteAdmin = $this->isSiteAdmin($user);
        $groups = $contextId === null ? collect() : $this->memberships($user)
            ->pluck('userGroup')
            ->where('context_id', $contextId)
            ->values();

        $permissions = $isSiteAdmin ? $this->matrix->forContext(Role::SiteAdmin) : [];

        foreach ($groups as $group) {
            foreach ($this->matrix->forContext($group->role_id) as $permission) {
                if ($group->permit_settings || ! in_array($permission, PermissionMatrix::NEEDS_SETTINGS_PERMIT, true)) {
                    $permissions[] = $permission;
                }
            }
        }

        return new ContextAccess(
            $isSiteAdmin,
            $groups->pluck('role_id')->unique()->values()->all(),
            $groups->pluck('user_group_id')->all(),
            array_values(array_unique($permissions, SORT_REGULAR)),
        );
    }

    /**
     * @param  Collection<int, StageAssignment>  $assignments
     * @param  Collection<int, ReviewAssignment>  $reviews  of the user, the latest one last
     */
    private function resolveSubmission(ContextAccess $context, Collection $assignments, Collection $reviews): SubmissionAccess
    {
        // The latest one wins.
        $method = $reviews->last()?->review_method;

        // An assignment counts only as long as the user still has the role.
        $grants = $assignments
            ->filter(fn (StageAssignment $assignment) => $context->hasRole($assignment->userGroup->role_id))
            ->map(fn (StageAssignment $assignment) => $this->assignmentGrant($assignment, $method))
            ->values();

        // Having written or reviewed it does not end with the role, which managers could take from themselves.
        $isAuthor = $assignments->contains(fn (StageAssignment $assignment) => $assignment->userGroup->role_id === Role::Author);

        if ($method && $context->hasRole(Role::Reviewer)) {
            $grants[] = new SubmissionGrant(Role::Reviewer, $reviews->pluck('stage_id')->unique()->values()->all(), [
                ...$this->matrix->forSubmission(Role::Reviewer),
                ...($method->hidesAuthor() ? [] : [S::ViewAuthorIdentity]),
            ]);
        }

        if ($context->has(ContextPermission::AccessAllSubmissions)) {
            $onlyRecommends = $assignments->contains(fn (StageAssignment $assignment) => $assignment->recommend_only && $assignment->userGroup->role_id->decides());
            $grants[] = $this->implicitGrant($isAuthor, $method, $onlyRecommends);
        }

        if ($isAuthor) {
            // Nobody handles or unmasks the reviews of their own submission.
            $grants = $grants->map(fn (SubmissionGrant $grant) => $this->without($grant, [
                S::ManageReviews, S::EditReviews, S::ViewReviewerIdentity, S::ManageDiscussions,
                // Nor puts it online, unless they answer for the whole context.
                ...($grant->role === Role::Manager ? [] : [S::Publish]),
            ]));
        }

        return new SubmissionAccess($grants->all(), $method, hasStake: $isAuthor || $method !== null);
    }

    private function assignmentGrant(StageAssignment $assignment, ?ReviewMethod $reviewsWith): SubmissionGrant
    {
        $grant = new SubmissionGrant(
            $assignment->userGroup->role_id,
            $assignment->userGroup->stages->pluck('stage_id')->all(),
            $this->matrix->forSubmission($assignment->userGroup->role_id),
        );

        return $this->without($assignment->recommend_only ? $this->onlyRecommending($grant) : $grant, [
            ...($assignment->can_change_metadata ? [] : [S::EditMetadata]),
            // Being assigned by somebody else does not lift the anonymity. Authors know what they wrote.
            ...($reviewsWith?->hidesAuthor() && $assignment->userGroup->role_id !== Role::Author ? PermissionMatrix::WITHHELD_FROM_ANONYMOUS_REVIEWER : []),
        ]);
    }

    /** What a manager may do with a submission without being assigned. */
    private function implicitGrant(bool $isAuthor, ?ReviewMethod $reviewsWith, bool $onlyRecommends): SubmissionGrant
    {
        $grant = new SubmissionGrant(
            Role::Manager,
            WorkflowStage::configurable(),
            $this->matrix->forSubmission(Role::Manager),
            implicit: true,
        );

        // The limit of an assignment holds for managers as well.
        return $this->without($onlyRecommends ? $this->onlyRecommending($grant) : $grant, [
            ...($isAuthor || $reviewsWith ? PermissionMatrix::WITHHELD_ON_CONFLICT : []),
            ...($reviewsWith?->hidesAuthor() ? PermissionMatrix::WITHHELD_FROM_ANONYMOUS_REVIEWER : []),
        ]);
    }

    /** Whoever would decide gives advice instead. */
    private function onlyRecommending(SubmissionGrant $grant): SubmissionGrant
    {
        if (! in_array(S::Decide, $grant->permissions, true)) {
            return $grant;
        }

        $limited = $this->without($grant, PermissionMatrix::WITHHELD_FROM_RECOMMENDING);

        return new SubmissionGrant($limited->role, $limited->stages, [...$limited->permissions, S::Recommend], $limited->implicit);
    }

    /** @param list<BackedEnum> $permissions */
    private function without(SubmissionGrant $grant, array $permissions): SubmissionGrant
    {
        return new SubmissionGrant(
            $grant->role,
            $grant->stages,
            array_values(array_filter($grant->permissions, fn ($permission) => ! in_array($permission, $permissions, true))),
            $grant->implicit,
        );
    }
}
