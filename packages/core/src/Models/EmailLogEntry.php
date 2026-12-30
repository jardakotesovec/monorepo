<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Pkp\Core\Casts\KnownEnum;
use Pkp\Core\Enums\EmailLogEvent;

/**
 * An email that was sent about a submission. `event_type` is null for types
 * that are not in use any more.
 *
 * The body is stored as it was sent. It may contain links that sign in the
 * recipient, so show it only to them and to editors.
 */
final class EmailLogEntry extends Model
{
    use HasFactory;

    public const CREATED_AT = 'date_sent';

    public const UPDATED_AT = null;

    public $timestamps = true;

    protected $table = 'email_log';

    protected $primaryKey = 'log_id';

    protected function casts(): array
    {
        return [
            'event_type' => KnownEnum::class.':'.EmailLogEvent::class,
            'date_sent' => 'datetime',
            // Set if the mail server did not take it, after several attempts.
            'date_failed' => 'datetime',
        ];
    }

    /** @return MorphTo<\Illuminate\Database\Eloquent\Model, $this> */
    public function owner(): MorphTo
    {
        return $this->morphTo('owner', 'assoc_type', 'assoc_id');
    }

    /**
     * Null if the system sent it.
     *
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /**
     * Recipients with an account. The columns `recipients`, `cc_recipients` and `bcc_recipients` hold all addresses.
     *
     * @return BelongsToMany<User, $this>
     */
    public function recipientUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'email_log_users', 'email_log_id', 'user_id');
    }
}
