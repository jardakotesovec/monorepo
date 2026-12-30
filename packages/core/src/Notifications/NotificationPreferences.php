<?php

namespace Pkp\Core\Notifications;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Enums\NotificationChannel;
use Pkp\Core\Enums\NotificationDelivery;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\NotificationOptOut;
use Pkp\Core\Models\User;

/**
 * What users want to be told by a context, and how. Everything is wanted until
 * somebody turns it off, separately in every context.
 */
final readonly class NotificationPreferences
{
    public function __construct(private NotificationTypes $types) {}

    /** @return array<int, NotificationDelivery> by the value of the type, for all that the context sends and that can be turned off */
    public function of(User $user, Context $context): array
    {
        $optOuts = NotificationOptOut::query()
            ->where('user_id', $user->id)
            ->where('context_id', $context->id)
            ->get()
            ->groupBy(fn (NotificationOptOut $optOut) => $optOut->setting_value->value ?? 0);

        return collect($this->types->optionalIn($context))
            ->filter(fn (NotificationKind $type) => $this->isSent($type, $context))
            ->mapWithKeys(fn (NotificationKind $type) => [$type->value => $this->delivery($type, $optOuts->get($type->value))])
            ->all();
    }

    /**
     * What each of these users gets of one type, with one query.
     *
     * @param  Collection<int, User>  $users
     * @return Collection<int, NotificationDelivery> by user id
     */
    public function ofAll(Collection $users, Context $context, NotificationKind $type): Collection
    {
        $optOuts = $type->category() === null ? collect() : NotificationOptOut::query()
            ->whereIn('user_id', $users->pluck('user_id'))
            ->where('context_id', $context->id)
            ->where('setting_value', (string) $type->value)
            ->get()
            ->groupBy('user_id');

        return $users->mapWithKeys(fn (User $user) => [$user->id => $this->delivery($type, $optOuts->get($user->id))]);
    }

    public function set(User $user, Context $context, NotificationKind $type, NotificationDelivery $delivery): void
    {
        $channel = match (true) {
            $delivery->hasEmail() => null,
            $delivery->hasApp(), ! $type->isListed() => NotificationChannel::Email,
            default => NotificationChannel::Any,
        };

        DB::transaction(function () use ($user, $context, $type, $channel) {
            $thisType = ['user_id' => $user->id, 'context_id' => $context->id, 'setting_value' => (string) $type->value];
            NotificationOptOut::query()->where($thisType)->delete();

            if ($channel) {
                NotificationOptOut::create([...$thisType, 'setting_name' => $channel, 'setting_value' => $type]);
            }
        });
    }

    /** No more emails of this type. What is shown in the application stays. */
    public function stopEmails(User $user, Context $context, NotificationKind $type): void
    {
        if (($this->of($user, $context)[$type->value] ?? null)?->hasEmail()) {
            $this->set($user, $context, $type, $type->isListed() ? NotificationDelivery::App : NotificationDelivery::None);
        }
    }

    /** Nobody has to turn off what the context does not send. */
    private function isSent(NotificationKind $type, Context $context): bool
    {
        return $type !== NotificationType::EditorialReport || $context->editorial_stats_email;
    }

    /** @param Collection<int, NotificationOptOut>|null $optOuts */
    private function delivery(NotificationKind $type, ?Collection $optOuts): NotificationDelivery
    {
        return match (true) {
            $optOuts === null => $type->isListed() ? NotificationDelivery::AppAndEmail : NotificationDelivery::Email,
            ! $type->isListed(), $optOuts->contains('setting_name', NotificationChannel::Any) => NotificationDelivery::None,
            default => NotificationDelivery::App,
        };
    }
}
