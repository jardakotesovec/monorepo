<?php

namespace App\Models;

use App\Enums\PaymentType;
use App\Payments\Price;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A payment that was made or waived. For an article or issue it is what opens it to the reader.
 *
 * @property PaymentType|null $payment_type null only on a new instance, as Laravel makes one to load `item`
 */
final class CompletedPayment extends Model
{
    use HasFactory;

    protected $primaryKey = 'completed_payment_id';

    protected function casts(): array
    {
        return [
            'timestamp' => 'datetime',
            'payment_type' => PaymentType::class,
            'assoc_id' => 'integer',
            'amount' => 'decimal:2',
            'queued_payment_id' => 'integer',
        ];
    }

    /** @return BelongsTo<Journal, $this> */
    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'context_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The submission, issue or subscription that was paid for.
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

    /** An editor let the author off the fee. */
    public function isWaiver(): bool
    {
        return (float) $this->amount === 0.0;
    }
}
