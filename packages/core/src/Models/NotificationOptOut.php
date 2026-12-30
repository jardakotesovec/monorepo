<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pkp\Core\Casts\AsNotificationKind;
use Pkp\Core\Enums\NotificationCategory;
use Pkp\Core\Enums\NotificationChannel;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Notifications\NotificationTypes;

/** A type of notification that a user does not want from a context. `setting_value` is the type. */
final class NotificationOptOut extends Model
{
    use HasFactory;

    protected $table = 'notification_subscription_settings';

    protected $primaryKey = 'setting_id';

    protected $attributes = ['setting_type' => 'int'];

    protected function casts(): array
    {
        return [
            'setting_name' => NotificationChannel::class,
            'setting_value' => AsNotificationKind::class,
        ];
    }

    /**
     * No mails about new issues and announcements, for a user who did not agree to them.
     *
     * @param  iterable<Context>  $contexts
     */
    public static function fromNews(User $user, iterable $contexts): void
    {
        foreach ($contexts as $context) {
            foreach (app(NotificationTypes::class)->ofCategory(NotificationCategory::Readers) as $type) {
                if ($type === NotificationType::MessageFromContext) {
                    continue; // Not news: a manager writes to everybody with a role.
                }

                self::create([
                    'user_id' => $user->id,
                    'context_id' => $context->id,
                    'setting_name' => NotificationChannel::Email,
                    'setting_value' => $type,
                ]);
            }
        }
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<Context, $this> */
    public function context(): BelongsTo
    {
        return $this->belongsTo(Context::class, 'context_id');
    }
}
