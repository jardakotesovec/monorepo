<?php

namespace App\Models;

use App\Enums\PaymentType;
use App\Enums\SubscriptionStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Pkp\Core\Casts\CleanHtml;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\User;

/**
 * The subscription of a person, or of an institution with the person as its
 * contact. The dates are empty if the type never expires.
 */
final class Subscription extends Model
{
    use HasFactory;

    protected $primaryKey = 'subscription_id';

    protected function casts(): array
    {
        return [
            'date_start' => 'date',
            'date_end' => 'datetime',
            'status' => SubscriptionStatus::class,
            'notes' => CleanHtml::class,
            // The day that the last reminder was for. The next one is for a later day.
            'date_reminded' => 'date',
        ];
    }

    /**
     * Lets its holder read online today.
     *
     * With the date on which some content appeared, a subscription that has
     * ended since still counts, provided that it ended after that date.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function grantsAccess(Builder $query, ?CarbonInterface $contentDate = null): void
    {
        $query->where('status', SubscriptionStatus::Active)
            ->whereHas('type', fn ($type) => $type->online())
            ->where(fn (Builder $query) => $query
                ->whereHas('type', fn (Builder $type) => $type->whereNull('duration'))
                ->orWhere(fn (Builder $query) => $query
                    ->where('date_start', '<=', today()->toDateString())
                    ->where('date_end', '>=', ($contentDate ?? today())->toDateString())));
    }

    #[Scope]
    protected function individual(Builder $query): void
    {
        $query->whereHas('type', fn (Builder $type) => $type->where('institutional', 0));
    }

    #[Scope]
    protected function institutional(Builder $query): void
    {
        $query->whereHas('type', fn (Builder $type) => $type->where('institutional', 1));
    }

    /** @return HasMany<self, Journal> `$journal->subscriptions` */
    public static function of(Journal $journal): HasMany
    {
        return $journal->hasMany(self::class, 'journal_id');
    }

    /** @return HasMany<self, User> `$user->subscriptions` */
    public static function ofUser(User $user): HasMany
    {
        return $user->hasMany(self::class, 'user_id');
    }

    /** @return BelongsTo<Journal, $this> */
    public function context(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'journal_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<SubscriptionType, $this> */
    public function type(): BelongsTo
    {
        return $this->belongsTo(SubscriptionType::class, 'type_id');
    }

    /**
     * Only there if the type is for institutions.
     *
     * @return HasOne<InstitutionalSubscription, $this>
     */
    public function institutionalSubscription(): HasOne
    {
        return $this->hasOne(InstitutionalSubscription::class, 'subscription_id');
    }

    /** @return HasMany<CompletedPayment, $this> */
    public function completedPayments(): HasMany
    {
        return $this->hasMany(CompletedPayment::class, 'assoc_id')
            ->whereIn('payment_type', PaymentType::forItem(self::class));
    }

    /** It is valid until the end of its last day. */
    public function hasEnded(): bool
    {
        return $this->date_end !== null && $this->date_end->endOfDay()->isPast();
    }

    public function isInForce(): bool
    {
        return $this->status === SubscriptionStatus::Active && ($this->type->neverExpires() || ! $this->hasEnded());
    }

    /**
     * Its holder can subscribe again in place of it: it has ended or was never paid.
     * With any other status somebody at the journal has to decide first.
     */
    public function isReplaceable(): bool
    {
        return $this->status->isAwaitingPayment() || ($this->status === SubscriptionStatus::Active && ! $this->isInForce());
    }

    /** It was asked for and begins when it is paid. */
    public function isPayable(): bool
    {
        return $this->status->isAwaitingPayment() && (float) $this->type->cost > 0;
    }

    /** Its holder can pay for another period, also after it has ended. */
    public function isRenewable(): bool
    {
        return $this->status === SubscriptionStatus::Active && ! $this->type->neverExpires() && (float) $this->type->cost > 0;
    }

    /**
     * Who looks after the subscriptions. The journal itself, if it has named nobody.
     *
     * @return array{string|null, string|null} address and name
     */
    public static function contactIn(Journal $journal): array
    {
        return filled($journal->subscription_email)
            ? [$journal->subscription_email, $journal->subscription_name]
            : [$journal->contact_email, $journal->contact_name];
    }
}
