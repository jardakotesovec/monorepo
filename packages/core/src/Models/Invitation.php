<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Hash;
use Pkp\Core\Enums\InvitationStatus;
use Pkp\Core\Enums\InvitationType;
use Pkp\Core\Support\Localized;
use SensitiveParameter;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Asks a person by email to confirm something. The link in the email contains
 * a key, of which only the hash is kept.
 *
 * The person is `user_id` or, without an account, `email`.
 */
final class Invitation extends Model
{
    use HasFactory, MassPrunable;

    public $timestamps = true;

    protected $primaryKey = 'invitation_id';

    /** The payload can contain ORCID tokens and the password hash of the new account. */
    protected $hidden = ['key_hash', 'payload'];

    protected function casts(): array
    {
        return [
            'type' => InvitationType::class,
            'status' => InvitationStatus::class,
            'payload' => 'array',
            'expiry_date' => 'datetime',
        ];
    }

    /** Sent and still possible to answer. */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->where('status', InvitationStatus::Pending)->where('expiry_date', '>', now());
    }

    /**
     * Expired ones, answered or not, and drafts that nobody has worked on for
     * a month. The payload has personal data, so it is not kept longer. One to
     * confirm a new account stays, see DeleteUnconfirmedAccounts.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()
            ->where(fn (Builder $query) => $query->where('expiry_date', '<', now())->whereNot(fn (Builder $waiting) => $waiting
                ->where('type', InvitationType::Registration)->where('status', InvitationStatus::Pending)))
            ->orWhere(fn (Builder $query) => $query->whereNull('expiry_date')->where('updated_at', '<', now()->subMonth()));
    }

    /**
     * For the link to decline. Whoever can accept can decline as well.
     *
     * @throws NotFoundHttpException if there is none or the key is wrong
     */
    public static function findToDecline(?Context $context, int $id, #[SensitiveParameter] string $key): self
    {
        $invitation = self::query()->where('context_id', $context?->id)->find($id);

        return $invitation && (hash_equals($invitation->declineKey(), $key) || $invitation->hasKey($key))
            ? $invitation
            : throw new NotFoundHttpException;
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

    /** @return BelongsTo<User, $this> */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inviter_id');
    }

    public function isOpen(): bool
    {
        return $this->status === InvitationStatus::Pending && $this->expiry_date?->isFuture() === true;
    }

    /** Where the invitation is sent. */
    public function address(): string
    {
        return $this->type === InvitationType::EmailChange
            ? $this->payload['newEmail']
            : $this->email ?? $this->user->email;
    }

    /** What the inviter calls somebody who has no account yet. */
    public function suggestedName(?string $locale = null): ?string
    {
        // Both parts from the same language
        $given = new Localized($this->payload['givenName'] ?? []);
        $family = new Localized($this->payload['familyName'] ?? []);
        $locale = $given->bestLocale($locale) ?? $family->bestLocale($locale);

        return $locale === null ? null : trim("{$given->in($locale)} {$family->in($locale)}");
    }

    /** The link to decline has a key of its own, so that it cannot be used to accept. */
    public function declineKey(): string
    {
        return hash_hmac('sha256', "decline-invitation-$this->id", config('app.key'));
    }

    public function hasKey(#[SensitiveParameter] string $key): bool
    {
        return $this->key_hash !== null && Hash::check($key, $this->key_hash);
    }
}
