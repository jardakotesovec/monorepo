<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Pkp\Core\Casts\AsNotificationKind;
use Pkp\Core\Enums\NotificationLevel;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\HasSettings;
use Pkp\Core\Notifications\NotificationKind;
use Pkp\Core\Notifications\NotificationTypes;

/**
 * Something a user is told in the application. Without a user it is a notice
 * for everyone who works on the thing it belongs to.
 *
 * @property NotificationKind|null $type null for types that are not in use any more
 */
final class UserNotification extends Model
{
    use HasFactory, HasSettings;

    public const CREATED_AT = 'date_created';

    public const UPDATED_AT = null;

    public $timestamps = true;

    protected $table = 'notifications';

    protected $primaryKey = 'notification_id';

    protected function casts(): array
    {
        return [
            'level' => NotificationLevel::class,
            'type' => AsNotificationKind::class,
            'date_created' => 'datetime',
            'date_read' => 'datetime',
        ];
    }

    public static function fields(): array
    {
        return [
            Field::string('contents')->readOnly()->description('Text of notifications that do not have a fixed one, e.g. the title of an announcement.'),
        ];
    }

    /** What belongs in the user's list. Other rows are of older versions. */
    #[Scope]
    protected function listed(Builder $query): void
    {
        $query->where('level', NotificationLevel::Task)
            ->whereIn('type', app(NotificationTypes::class)->listed());
    }

    #[Scope]
    protected function read(Builder $query): void
    {
        $query->whereNotNull('date_read');
    }

    #[Scope]
    protected function unread(Builder $query): void
    {
        $query->whereNull('date_read');
    }

    /** @return BelongsTo<Context, $this> */
    public function context(): BelongsTo
    {
        return $this->belongsTo(Context::class, 'context_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * What it is about, e.g. a submission or a review assignment.
     *
     * @return MorphTo<\Illuminate\Database\Eloquent\Model, $this>
     */
    public function owner(): MorphTo
    {
        return $this->morphTo('owner', 'assoc_type', 'assoc_id');
    }
}
