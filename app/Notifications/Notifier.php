<?php

namespace App\Notifications;

use App\Enums\NotificationDelivery;
use App\Enums\NotificationLevel;
use App\Models\Journal;
use App\Models\Model;
use App\Models\User;
use App\Models\UserNotification;
use Closure;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Tells users that something happened, in the application and by email, as far
 * as they want to know.
 *
 *     $notifier->send(NotificationType::EditorAssignmentRequired, $journal, $managers, $submission,
 *         mail: fn (User $manager) => new SubmissionNeedsEditor($submission, $manager));
 *
 *     $notifier->clear($submission, NotificationType::EditorAssignmentRequired);
 *
 * The number of queries does not depend on the number of users, apart from the
 * queued emails. For all readers of a journal, call it in a job per few hundred.
 */
final readonly class Notifier
{
    public function __construct(private NotificationPreferences $preferences) {}

    /**
     * @param  iterable<User>  $users  accounts that are disabled are left out
     * @param  Model|null  $about  a new notification about the same thing replaces the old one of its type
     * @param  (Closure(User): Mailable)|null  $mail  called for everyone who wants an email. The recipient and
     *                                                the link to turn such emails off are added here.
     */
    public function send(NotificationKind $type, Journal $journal, iterable $users, ?Model $about = null, ?Closure $mail = null): void
    {
        /** @var Collection<int, User> $users */
        $users = collect($users)->reject(fn (User $user) => $user->disabled)->keyBy('user_id');

        if ($users->isEmpty()) {
            return;
        }

        $deliveries = $this->preferences->ofAll($users, $journal, $type);

        if ($type->isListed()) {
            $this->store($type, $journal, $deliveries->filter(fn (NotificationDelivery $delivery) => $delivery->hasApp())->keys(), $about);
        }

        if ($mail) {
            $users->filter(fn (User $user) => $deliveries[$user->id]->hasEmail())
                ->each(fn (User $user) => Mail::to($user)->queue($this->withUnsubscribeLink($mail($user), $user, $type, $journal)));
        }
    }

    /**
     * Remove notifications that are done with, e.g. because the review was sent
     * or the submission is deleted.
     *
     * @param  NotificationKind|list<NotificationKind>|null  $types  all if null
     * @param  User|null  $user  everybody's if null
     */
    public function clear(Model $about, NotificationKind|array|null $types = null, ?User $user = null): void
    {
        UserNotification::query()
            ->where('assoc_type', $about->getMorphClass())
            ->where('assoc_id', $about->getKey())
            ->when($types, fn ($query) => $query->whereIn('type', Arr::wrap($types)))
            ->when($user, fn ($query) => $query->where('user_id', $user->id))
            ->delete();
    }

    private function withUnsubscribeLink(Mailable $mail, User $user, NotificationKind $type, Journal $journal): Mailable
    {
        return $type->category() !== null && method_exists($mail, 'unsubscribeAt')
            ? $mail->unsubscribeAt(fn () => UnsubscribeLink::to($user, $type, $journal))
            : $mail;
    }

    /** @param Collection<int, int> $userIds */
    private function store(NotificationKind $type, Journal $journal, Collection $userIds, ?Model $about): void
    {
        $common = [
            'type' => $type->value,
            'context_id' => $journal->id,
            'assoc_type' => $about?->getMorphClass(),
            'assoc_id' => $about?->getKey(),
        ];

        DB::transaction(fn () => $userIds->chunk(500)->each(function (Collection $userIds) use ($common, $about) {
            if ($about) {
                UserNotification::query()->where($common)->whereIn('user_id', $userIds)->delete();
            }

            UserNotification::query()->insert($userIds->map(fn (int $userId) => [
                ...$common,
                'user_id' => $userId,
                'level' => NotificationLevel::Task->value,
                'date_created' => now(),
            ])->values()->all());
        }));
    }
}
