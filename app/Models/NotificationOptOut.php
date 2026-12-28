<?php

namespace App\Models;

use App\Casts\AsNotificationKind;
use App\Enums\NotificationCategory;
use App\Enums\NotificationChannel;
use App\Enums\NotificationType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A type of notification that a user does not want from a journal. `setting_value` is the type. */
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
     * @param  iterable<Journal>  $journals
     */
    public static function fromNews(User $user, iterable $journals): void
    {
        foreach ($journals as $journal) {
            foreach (NotificationCategory::Readers->types() as $type) {
                if ($type === NotificationType::MessageFromJournal) {
                    continue; // Not news: a manager writes to everybody with a role.
                }

                self::create([
                    'user_id' => $user->id,
                    'context_id' => $journal->id,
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

    /** @return BelongsTo<Journal, $this> */
    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'context_id');
    }
}
