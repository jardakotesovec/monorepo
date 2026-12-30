<?php

namespace Pkp\Core\Tasks;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as Models;
use Illuminate\Support\Collection;
use Pkp\Core\Access\SubmissionPermission;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\TaskLogEvent;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\EventLogEntry;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroupMembership;
use Pkp\Core\Support\Localized;

/**
 * Who can take part in the tasks and discussions of a submission, and what may
 * be said about them to the reader.
 *
 * Those who take part see each other. So an anonymous reviewer never meets an
 * author or another reviewer there, see conflict().
 */
final class TaskPeople
{
    /** @var Collection<int, StageAssignment> */
    private Collection $assignments {
        get => $this->assignments ??= $this->submission->stageAssignments()
            ->with(['user', 'userGroup.stages'])
            ->orderBy('stage_assignment_id')
            ->get();
    }

    /** @var Collection<int, ReviewAssignment> */
    private Collection $reviews {
        get => $this->reviews ??= $this->submission->reviewAssignments()->with('reviewer')->orderBy('review_id')->get();
    }

    /** @var Collection<int, UserGroupMembership> of the managers, who work on all submissions */
    private Collection $managers {
        get => $this->managers ??= $this->membershipsWith(Role::Manager)->get();
    }

    public function __construct(private readonly Submission $submission, private readonly User $reader) {}

    /**
     * Those the reader can add in this stage: the participants of the stage, the
     * reviewers the reader may know, and the reader. Nobody whose role has ended:
     * they could not open what they are added to.
     *
     * @return Collection<int, User> by id
     */
    public function candidates(WorkflowStage $stage): Collection
    {
        $reviewsAnonymously = $this->reader->accessTo($this->submission)->reviewsWith?->hidesReviewer() ?? false;

        $people = $this->assignmentsIn($stage)
            ->reject(fn (StageAssignment $assignment) => $reviewsAnonymously && $assignment->userGroup->role_id === Role::Author)
            ->map(fn (StageAssignment $assignment) => [$assignment->user, $assignment->userGroup->role_id]);

        if ($stage->isReview()) {
            $people = $people->concat($this->knownReviews()
                ->filter(fn (ReviewAssignment $review) => $review->stage_id === $stage && $review->date_confirmed !== null && ! $review->declined && ! $review->cancelled)
                ->map(fn (ReviewAssignment $review) => [$review->reviewer, Role::Reviewer]));
        }

        new Models($people->pluck(0))->loadMissing('memberships.userGroup');

        return $people
            ->filter(fn (array $person) => ! $person[0]->disabled && $this->hasRole(...$person))
            ->pluck(0)
            ->push($this->reader)
            ->keyBy('user_id');
    }

    /** @return list<Localized> the roles in which somebody works on the submission in this stage. Reviewers: see reviewsOf(). */
    public function rolesOf(User $user, WorkflowStage $stage): array
    {
        return $this->assignmentsIn($stage)->toBase()
            ->concat($this->managers)
            ->where('user_id', $user->id)
            ->pluck('userGroup')
            ->unique('user_group_id')
            ->pluck('name')
            ->values()
            ->all();
    }

    /**
     * The roles of the reader for the history of a task, which all participants
     * can read. That an editor reviews as well is not said there.
     *
     * @return list<Localized>
     */
    public function rolesForHistory(EditorialTask $task): array
    {
        $roles = $this->rolesOf($this->reader, $task->stage_id);

        if ($roles !== [] || $this->reviewsOf($this->reader, $task->stage_id)->isEmpty()) {
            return $roles;
        }

        return $this->tellsWhoReviews($task->participants()->pluck('user_id')->push($this->reader->id)) === null
            ? $this->membershipsWith(Role::Reviewer)->where('user_id', $this->reader->id)->limit(1)->get()->pluck('userGroup.name')->all()
            : [];
    }

    /** @return Collection<int, ReviewAssignment> the reviews of somebody that the reader may know of */
    public function reviewsOf(User $user, WorkflowStage $stage): Collection
    {
        return $this->knownReviews()->where('stage_id', $stage)->where('reviewer_id', $user->id)->where('declined', false)->where('cancelled', false)->values();
    }

    /**
     * Why these people cannot be in one discussion: they would learn who reviews.
     *
     * Only for a reader who knows the reviewers. To anybody else the answer
     * would tell that one of these people is a reviewer.
     *
     * @param  iterable<int>  $userIds
     * @return string|null translation key
     */
    public function conflict(iterable $userIds): ?string
    {
        return $this->knowsReviewers() ? $this->tellsWhoReviews(collect($userIds)) : null;
    }

    /**
     * @param  Collection<int, int>  $userIds
     * @return string|null translation key
     */
    private function tellsWhoReviews(Collection $userIds): ?string
    {
        $reviews = $this->reviews->whereIn('reviewer_id', $userIds);

        if (! $reviews->contains(fn (ReviewAssignment $review) => $review->review_method->hidesReviewer())) {
            return null;
        }

        return match (true) {
            $reviews->unique('reviewer_id')->count() > 1 => 'submission.task.validation.error.reviewer.anonymous',
            $this->assignments->contains(fn (StageAssignment $assignment) => $assignment->userGroup->role_id === Role::Author
                && $userIds->contains($assignment->user_id)) => 'submission.task.validation.error.review.anonymous',
            default => null,
        };
    }

    /**
     * Those who take part in a task and those who have left something there:
     * their messages stay, and the history says who was added and removed.
     *
     * @return Collection<int, int> user ids
     */
    public static function tracesIn(EditorialTask $task): Collection
    {
        return $task->notes()->toBase()->pluck('user_id')
            ->push($task->created_by)
            ->concat($task->participants()->toBase()->pluck('user_id'))
            ->concat($task->eventLog()
                ->whereIn('event_type', [TaskLogEvent::ParticipantsAdded, TaskLogEvent::ParticipantsRemoved])
                ->get()
                ->flatMap(fn (EventLogEntry $entry) => $entry->task_participants_modified_user_ids ?? []))
            ->filter()
            ->unique()
            ->values();
    }

    /** @return Builder<UserGroupMembership> */
    private function membershipsWith(Role $role): Builder
    {
        return UserGroupMembership::query()->active()->with('userGroup')->whereHas('userGroup', fn (Builder $groups) => $groups
            ->where('role_id', $role)
            ->where('context_id', $this->submission->context_id));
    }

    private function hasRole(User $user, Role $role): bool
    {
        return $user->memberships->contains(fn (UserGroupMembership $membership) => $membership->isActive()
            && $membership->userGroup->role_id === $role
            && $membership->userGroup->context_id === $this->submission->context_id);
    }

    private function knowsReviewers(): bool
    {
        return $this->reader->accessTo($this->submission)->has(SubmissionPermission::ViewReviewerIdentity);
    }

    /** @return Collection<int, ReviewAssignment> */
    private function knownReviews(): Collection
    {
        $access = $this->reader->accessTo($this->submission);

        return $this->knowsReviewers() ? $this->reviews : $this->reviews->filter(fn (ReviewAssignment $review) => $review->reviewer_id === $this->reader->id
            || ($review->review_method === ReviewMethod::Open && $access->isAuthor()));
    }

    /** @return Collection<int, StageAssignment> */
    private function assignmentsIn(WorkflowStage $stage): Collection
    {
        return $this->assignments->filter(fn (StageAssignment $assignment) => $assignment->userGroup->stages->contains('stage_id', $stage->configured()));
    }
}
