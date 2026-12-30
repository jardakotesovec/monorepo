<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Pkp\Core\Casts\AsPaymentData;
use Pkp\Core\Models\Concerns\HasNotifications;
use Pkp\Core\Payments\PaymentData;
use Pkp\Core\Payments\PaymentKind;
use Pkp\Core\Payments\Price;

/**
 * A payment that was asked for and is not made yet.
 *
 * Everything about it is in payment_data. The columns beside it repeat what is
 * needed to find it.
 *
 * Its columns are named here for the applications that take no payments and have no such table.
 *
 * @property int $context_id
 * @property int|null $user_id
 * @property PaymentKind $payment_type
 * @property int|null $assoc_id
 * @property PaymentData|null $payment_data
 * @property Carbon $date_created
 * @property Carbon|null $date_announced
 * @property Carbon|null $expiry_date
 */
final class OpenPayment extends Model
{
    use HasFactory, HasNotifications, MassPrunable;

    public const CREATED_AT = 'date_created';

    public const UPDATED_AT = 'date_modified';

    public $timestamps = true;

    protected $table = 'queued_payments';

    protected $primaryKey = 'queued_payment_id';

    protected function casts(): array
    {
        return [
            'date_announced' => 'datetime',
            'expiry_date' => 'date',
            'payment_data' => AsPaymentData::class,
        ];
    }

    protected static function booted(): void
    {
        self::creating(fn (self $payment) => $payment->forceFill([
            'context_id' => $payment->payment_data->contextId,
            'user_id' => $payment->payment_data->userId,
            'payment_type' => $payment->payment_data->type,
            'assoc_id' => $payment->payment_data->itemId,
        ]));
    }

    /** The provider can be late, so it stays a while longer than somebody can begin to pay. */
    public function prunable(): Builder
    {
        return self::query()->where('expiry_date', '<', today()->subMonth());
    }

    /** What is not too late to pay. */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query->whereNull('expiry_date')->orWhere('expiry_date', '>=', today()));
    }

    /** @return HasMany<self, Context> `$context->openPayments` */
    public static function of(Context $context): HasMany
    {
        return $context->hasMany(self::class, 'context_id');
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

    public function price(): Price
    {
        return new Price($this->payment_data->amount, $this->payment_data->currency);
    }

    public function isOpen(): bool
    {
        return $this->expiry_date === null || $this->expiry_date->isToday() || $this->expiry_date->isFuture();
    }
}
