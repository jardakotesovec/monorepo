<?php

namespace Pkp\Core\Queries;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Gate;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Extensions\Contracts\NotificationOwner;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserCommentReport;
use Pkp\Core\Models\UserNotification;

/** The notifications of a user from all contexts, with what they are about. */
final readonly class NotificationList
{
    public function __construct(private User $user) {}

    /** @return LengthAwarePaginator<int, UserNotification> newest first */
    public function paginate(int $perPage, ?bool $isRead = null): LengthAwarePaginator
    {
        $page = $this->query($isRead)->paginate($perPage)->withQueryString();

        $this->load($page->getCollection());

        return $page;
    }

    public function find(int $id): ?UserNotification
    {
        return $this->load($this->query()->findMany([$id]))->first();
    }

    public function countUnread(): int
    {
        return $this->query(isRead: false)->count();
    }

    /** @return HasMany<UserNotification, User> without those about discussions that the user cannot open any more */
    private function query(?bool $isRead = null): HasMany
    {
        $notifications = $this->user->notifications()->listed()
            ->when($isRead !== null, fn (Builder $query) => $isRead ? $query->read() : $query->unread());
        $aboutTasks = ['assoc_type' => new EditorialTask()->getMorphClass()];

        $tasks = EditorialTask::query()
            ->with(['participants', 'submission' => fn (BelongsTo $submission) => $submission->without('settingRows')])
            ->whereIn('edit_task_id', $notifications->clone()->where($aboutTasks)->select('assoc_id'))
            // Whoever is assigned in a role that goes on can open it. A closer look at each would take long.
            ->whereDoesntHave('submission.stageAssignments', fn (Builder $assignments) => $assignments
                ->where('user_id', $this->user->id)
                ->whereIn('user_group_id', $this->user->memberships()->active()->select('user_group_id'))
                ->whereHas('userGroup.stages', fn (Builder $stages) => $stages->whereColumn('user_group_stage.stage_id', 'edit_tasks.stage_id')))
            ->get();
        app(AccessResolver::class)->preload($this->user, $tasks->pluck('submission'));
        $closed = $tasks->reject(fn (EditorialTask $task) => Gate::forUser($this->user)->allows('view', $task))->modelKeys();

        return $closed === [] ? $notifications : $notifications->whereNot(fn (Builder $query) => $query->where($aboutTasks)->whereIn('assoc_id', $closed));
    }

    /**
     * @param  Collection<int, UserNotification>  $notifications
     * @return Collection<int, UserNotification>
     */
    private function load(Collection $notifications): Collection
    {
        $notifications->load(['context', 'owner' => fn (MorphTo $owner) => $owner->morphWith([
            Submission::class => ['currentPublication'],
            ReviewAssignment::class => ['submission.currentPublication'],
            ReviewRound::class => ['submission.currentPublication'],
            EditorialTask::class => ['submission.currentPublication', 'headnote.user', 'latestNote.user'],
            UserCommentReport::class => ['comment'],
        ])]);

        foreach (app(Extensions::class)->all(NotificationOwner::class) as $kind) {
            $kind->load($notifications->pluck('owner')->whereInstanceOf($kind->model()));
        }

        return $notifications;
    }
}
