<?php

namespace App\Models;

use App\Enums\SubscriptionFormat;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\HasSettings;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Model;
use Pkp\Core\Payments\Price;

/** A subscription a journal offers: price, duration and what it includes. */
final class SubscriptionType extends Model
{
    use HasFactory, HasSettings;

    protected $primaryKey = 'type_id';

    protected $attributes = [
        'institutional' => 0,
        'membership' => 0,
        'disable_public_display' => 0,
        'seq' => 0,
    ];

    protected function casts(): array
    {
        return [
            'cost' => 'decimal:2',
            // In months. Null never expires.
            'duration' => 'integer',
            'format' => SubscriptionFormat::class,
            'institutional' => 'boolean',
            // Subscribers have to name their membership of an association.
            'membership' => 'boolean',
            'disable_public_display' => 'boolean',
            'seq' => 'float',
        ];
    }

    public static function fields(): array
    {
        return [
            Field::string('name')->localized()->rules('required', 'max:255'),
            Field::html('description')->localized(),
        ];
    }

    /** Includes reading online. */
    #[Scope]
    protected function online(Builder $query): void
    {
        $query->whereIn('format', SubscriptionFormat::withOnlineAccess());
    }

    /** Offered to readers on the pages of the journal. */
    #[Scope]
    protected function publiclyOffered(Builder $query): void
    {
        $query->where('disable_public_display', 0);
    }

    /** @return HasMany<self, Journal> `$journal->subscriptionTypes` */
    public static function of(Journal $journal): HasMany
    {
        return $journal->hasMany(self::class, 'journal_id')->orderBy('seq');
    }

    /** @return BelongsTo<Journal, $this> */
    public function context(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'journal_id');
    }

    /** @return HasMany<Subscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'type_id');
    }

    public function neverExpires(): bool
    {
        return ! $this->duration;
    }

    /** How long it lasts, for people: "1 year 6 months". */
    public function durationText(): string
    {
        if ($this->neverExpires()) {
            return __('subscriptionTypes.nonExpiring');
        }

        $years = intdiv($this->duration, 12);
        $months = $this->duration % 12;

        return implode(' ', array_filter([
            $years > 0 ? "$years ".__($years === 1 ? 'subscriptionTypes.year' : 'subscriptionTypes.years') : null,
            $months > 0 ? "$months ".__($months === 1 ? 'subscriptionTypes.month' : 'subscriptionTypes.months') : null,
        ]));
    }

    public function price(): Price
    {
        return new Price($this->cost, $this->currency_code_alpha);
    }
}
