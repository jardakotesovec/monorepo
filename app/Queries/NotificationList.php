<?php

namespace App\Queries;

use App\Access\AccessResolver;
use App\Models\EditorialTask;
use App\Models\OpenPayment;
use App\Models\ReviewAssignment;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\User;
use App\Models\UserCommentReport;
use App\Models\UserNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Gate;

/** The notifications of a user from all journals, with what they are about. */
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
        $notifications->load(['journal', 'owner' => fn (MorphTo $owner) => $owner->morphWith([
            Submission::class => ['currentPublication'],
            ReviewAssignment::class => ['submission.currentPublication'],
            ReviewRound::class => ['submission.currentPublication'],
            EditorialTask::class => ['submission.currentPublication', 'headnote.user', 'latestNote.user'],
            UserCommentReport::class => ['comment'],
        ])]);

        $this->loadPaidSubmissions($notifications->pluck('owner')->whereInstanceOf(OpenPayment::class));

        return $notifications;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, OpenPayment>  $payments
     */
    private function loadPaidSubmissions($payments): void
    {
        $id = fn (OpenPayment $payment) => $payment->payment_type?->itemClass() === Submission::class ? $payment->assoc_id : null;
        $ids = $payments->map($id)->filter();

        if ($ids->isNotEmpty()) {
            $submissions = Submission::query()->with('currentPublication')->findMany($ids)->keyBy('submission_id');
            $payments->each(fn (OpenPayment $payment) => $payment->setRelation('submission', $submissions->get($id($payment))));
        }
    }
}
