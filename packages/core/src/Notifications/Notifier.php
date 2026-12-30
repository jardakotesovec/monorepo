<?php

namespace Pkp\Core\Notifications;

use Closure;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Pkp\Core\Enums\NotificationDelivery;
use Pkp\Core\Enums\NotificationLevel;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserNotification;

/**
 * Tells users that something happened, in the application and by email, as far
 * as they want to know.
 *
 *     $notifier->send(NotificationType::EditorAssignmentRequired, $context, $managers, $submission,
 *         mail: fn (User $manager) => new SubmissionNeedsEditor($submission, $manager));
 *
 *     $notifier->clear($submission, NotificationType::EditorAssignmentRequired);
 *
 * The number of queries does not depend on the number of users, apart from the
 * queued emails. For all readers of a context, call it in a job per few hundred.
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
    public function send(NotificationKind $type, Context $context, iterable $users, ?Model $about = null, ?Closure $mail = null): void
    {
        /** @var Collection<int, User> $users */
        $users = collect($users)->reject(fn (User $user) => $user->disabled)->keyBy('user_id');

        if ($users->isEmpty()) {
            return;
        }

        $deliveries = $this->preferences->ofAll($users, $context, $type);

        if ($type->isListed()) {
            $this->store($type, $context, $deliveries->filter(fn (NotificationDelivery $delivery) => $delivery->hasApp())->keys(), $about);
        }

        if ($mail) {
            $users->filter(fn (User $user) => $deliveries[$user->id]->hasEmail())
                ->each(fn (User $user) => Mail::to($user)->queue($this->withUnsubscribeLink($mail($user), $user, $type, $context)));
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

    private function withUnsubscribeLink(Mailable $mail, User $user, NotificationKind $type, Context $context): Mailable
    {
        return $type->category() !== null && method_exists($mail, 'unsubscribeAt')
            ? $mail->unsubscribeAt(fn () => UnsubscribeLink::to($user, $type, $context))
            : $mail;
    }

    /** @param Collection<int, int> $userIds */
    private function store(NotificationKind $type, Context $context, Collection $userIds, ?Model $about): void
    {
        $common = [
            'type' => $type->value,
            'context_id' => $context->id,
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
