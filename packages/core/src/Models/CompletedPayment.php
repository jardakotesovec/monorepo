<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Pkp\Core\Payments\PaymentKind;
use Pkp\Core\Payments\Price;

/**
 * A payment that was made or waived.
 *
 * Its columns are named here for the applications that take no payments and have no such table.
 *
 * @property int $context_id
 * @property int|null $user_id
 * @property PaymentKind|null $payment_type null only on a new instance, as Laravel makes one to load `item`
 * @property int|null $assoc_id
 * @property string $amount
 * @property string|null $currency_code_alpha
 * @property string|null $payment_method_plugin_name
 * @property Carbon $timestamp
 */
final class CompletedPayment extends Model
{
    use HasFactory;

    protected $primaryKey = 'completed_payment_id';

    protected function casts(): array
    {
        return [
            'timestamp' => 'datetime',
            'assoc_id' => 'integer',
            'amount' => 'decimal:2',
            'queued_payment_id' => 'integer',
        ];
    }

    /** @return HasMany<self, Context> `$context->completedPayments` */
    public static function of(Context $context): HasMany
    {
        return $context->hasMany(self::class, 'context_id');
    }

    /** @return HasMany<self, User> `$user->completedPayments` */
    public static function ofUser(User $user): HasMany
    {
        return $user->hasMany(self::class, 'user_id');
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
     * What was paid for.
     *
     * The type of the payment takes the place of a morph type column. Laravel
     * looks for a column when it loads the relation of a single model, so the
     * class is given here.
     *
     * @return MorphTo<\Illuminate\Database\Eloquent\Model, $this>
     */
    public function item(): MorphTo
    {
        return $this->item_type
            ? $this->morphInstanceTo($this->item_type, 'item', 'item_type', 'assoc_id', null)
            : $this->morphEagerTo('item', 'item_type', 'assoc_id', null);
    }

    /** @return Attribute<class-string<Model>|null, never> */
    protected function itemType(): Attribute
    {
        return Attribute::get(fn () => $this->payment_type?->itemClass());
    }

    public function price(): Price
    {
        return new Price($this->amount, $this->currency_code_alpha);
    }

    /** Somebody was let off paying. */
    public function isWaiver(): bool
    {
        return (float) $this->amount === 0.0;
    }
}
