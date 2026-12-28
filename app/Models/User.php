<?php

namespace App\Models;

use App\Access\AccessResolver;
use App\Access\JournalAccess;
use App\Access\SubmissionAccess;
use App\Access\SubmissionFileRules;
use App\Enums\Role;
use App\Fields\Field;
use App\Fields\Stores\ReviewingInterests;
use App\Models\Concerns\HasOrcid;
use App\Models\Concerns\HasPersonName;
use App\Models\Concerns\HasSettings;
use Illuminate\Auth\Authenticatable;
use Illuminate\Auth\MustVerifyEmail;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

/** An account. It is the same in all journals, the roles in them are the memberships. */
final class User extends Model implements AuthenticatableContract, AuthorizableContract, CanResetPasswordContract, HasLocalePreference
{
    use Authenticatable, Authorizable, CanResetPassword, HasApiTokens, HasFactory, HasOrcid, HasPersonName, HasSettings, MustVerifyEmail, Notifiable;

    protected $primaryKey = 'user_id';

    protected $hidden = ['password', 'remember_token', 'auth_str'];

    protected $attributes = ['inline_help' => true, 'locales' => '[]'];

    protected static function booted(): void
    {
        self::creating(fn (self $user) => $user->date_registered ??= now());
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'locales' => 'array',
            'date_last_email' => 'datetime',
            'date_registered' => 'datetime',
            'date_validated' => 'datetime',
            'date_last_login' => 'datetime',
            'must_change_password' => 'boolean',
            'disabled' => 'boolean',
            'inline_help' => 'boolean',
        ];
    }

    public static function fields(): array
    {
        return [
            Field::string('given_name')->localized()->rules('required', 'max:255'),
            Field::string('family_name')->localized()->rules('max:255'),
            Field::string('preferred_public_name')->localized()->rules('max:255')
                ->description('How the name is shown to readers, if it differs from given and family name.'),
            Field::string('preferred_avatar_initials')->rules('max:2'),
            Field::string('affiliation')->localized()->rules('max:255'),
            Field::html('biography')->localized(),
            Field::html('signature')->localized(),
            Field::object('profile_image')->hidden()->readOnly(),
            Field::list('interests', ['string', 'max:255'])->default([])->storedIn(new ReviewingInterests)
                ->description('What the user would like to review.'),

            ...self::orcidFields(),
            Field::string('orcid_review_put_code')->hidden(),

            Field::string('date_end_membership')->hidden()->description('Memberships of the journal are no longer sold. Those that were are good until they end.'),

            // Tokens of the first API. Still accepted, never shown.
            Field::string('api_key')->hidden(),
            Field::boolean('api_key_enabled')->hidden(),
        ];
    }

    /** People of a journal: those who have, had or will have a role in it. */
    #[Scope]
    protected function ofJournal(Builder $query, Journal $journal): void
    {
        $query->whereHas('memberships.userGroup', fn (Builder $groups) => $groups->where('context_id', $journal->id));
    }

    /** Those who can sign in and have one of these roles in the journal now, or any role if none is named. */
    #[Scope]
    protected function inRole(Builder $query, Journal $journal, Role ...$roles): void
    {
        $query->where('disabled', 0)->whereHas('memberships', fn (Builder $memberships) => $memberships->scopes('active')
            ->whereHas('userGroup', fn (Builder $groups) => $groups
                ->where('context_id', $journal->id)
                ->when($roles, fn (Builder $groups) => $groups->whereIn('role_id', $roles))));
    }

    /**
     * Upper and lower case are the same in usernames and addresses. On MySQL the
     * column compares so by itself, and LOWER() would keep it from using the index.
     *
     * @param  'username'|'email'  $column
     */
    #[Scope]
    protected function whereLogin(Builder $query, string $column, string $value): void
    {
        $this->getConnection()->getDriverName() === 'pgsql'
            ? $query->whereRaw("LOWER($column) = ?", [Str::lower($value)])
            : $query->where($column, $value);
    }

    /** Finds an account by its address, in whatever case it is written. */
    public static function findByEmail(string $email): ?self
    {
        return self::query()->whereLogin('email', $email)->first();
    }

    // Roles

    /** @return HasMany<UserGroupMembership, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(UserGroupMembership::class, 'user_id');
    }

    /** @return HasMany<StageAssignment, $this> */
    public function stageAssignments(): HasMany
    {
        return $this->hasMany(StageAssignment::class, 'user_id');
    }

    // Work

    /** @return HasMany<AutomaticAssignment, $this> */
    public function automaticAssignments(): HasMany
    {
        return $this->hasMany(AutomaticAssignment::class, 'user_id');
    }

    /** @return HasMany<ReviewAssignment, $this> */
    public function reviewAssignments(): HasMany
    {
        return $this->hasMany(ReviewAssignment::class, 'reviewer_id');
    }

    /**
     * Tasks and discussions that the user takes part in.
     *
     * @return BelongsToMany<EditorialTask, $this>
     */
    public function tasks(): BelongsToMany
    {
        return $this->belongsToMany(EditorialTask::class, 'edit_task_participants', 'user_id', 'edit_task_id')
            ->withPivot('is_responsible');
    }

    /** @return HasMany<TemporaryFile, $this> */
    public function temporaryFiles(): HasMany
    {
        return $this->hasMany(TemporaryFile::class, 'user_id');
    }

    // Messages

    /**
     * Invitations to this person. Those to an address without an account have no user.
     *
     * @return HasMany<Invitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class, 'user_id');
    }

    /**
     * Takes the place of Laravel's relation of the same name, which needs a table of another shape.
     *
     * @return HasMany<UserNotification, $this>
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(UserNotification::class, 'user_id')->latest('date_created')->latest('notification_id');
    }

    /** @return HasMany<NotificationOptOut, $this> */
    public function notificationOptOuts(): HasMany
    {
        return $this->hasMany(NotificationOptOut::class, 'user_id');
    }

    // As a reader

    /** @return HasMany<UserComment, $this> */
    public function userComments(): HasMany
    {
        return $this->hasMany(UserComment::class, 'user_id');
    }

    /** @return HasMany<Subscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'user_id');
    }

    /** @return HasMany<CompletedPayment, $this> */
    public function completedPayments(): HasMany
    {
        return $this->hasMany(CompletedPayment::class, 'user_id');
    }

    // Interests as a reviewer

    /**
     * Load this for a list of users whose interests are read.
     *
     * @return HasMany<TermRow, $this>
     */
    public function termRows(): HasMany
    {
        return $this->newHasMany(TermRow::ofUsers(), $this, 'user_interests.user_id', 'user_id');
    }

    /**
     * To find users by interest. The names are in `$user->interests`.
     *
     * @return BelongsToMany<VocabularyEntry, $this>
     */
    public function interestEntries(): BelongsToMany
    {
        return $this->belongsToMany(VocabularyEntry::class, 'user_interests', 'user_id', 'controlled_vocab_entry_id');
    }

    // Access, name and account

    /** What this user may do in a journal. Without a journal only the site role counts. */
    public function accessIn(Journal|int|null $journal): JournalAccess
    {
        return app(AccessResolver::class)->journal($this, $journal);
    }

    /** What this user may do with a submission. */
    public function accessTo(Submission $submission): SubmissionAccess
    {
        return app(AccessResolver::class)->submission($this, $submission);
    }

    /** What this user may do with the files of a submission. */
    public function fileRulesFor(Submission $submission): SubmissionFileRules
    {
        return app(AccessResolver::class)->fileRules($this, $submission);
    }

    public function isSiteAdmin(): bool
    {
        return app(AccessResolver::class)->isSiteAdmin($this);
    }

    /** Until the reviews are over, whatever would show who wrote the submissions stays closed. */
    public function reviewsAnonymously(): bool
    {
        return app(AccessResolver::class)->reviewsAnonymously($this);
    }

    /** What the user wants to be called in this language, else "Ana Maria Silva", in this language if the user gave it. */
    public function name(?string $locale = null): string
    {
        return $this->preferred_public_name->in($locale ?? app()->getLocale()) ?: $this->givenAndFamilyName($locale) ?? $this->username;
    }

    /** For the avatar: the two letters the user chose, or those of the name. */
    public function initials(): string
    {
        return Str::upper($this->preferred_avatar_initials
            ?: Str::substr((string) $this->given_name->best(), 0, 1).Str::substr((string) $this->family_name->best(), 0, 1)
            ?: Str::substr($this->email, 0, 1));
    }

    /** Laravel reads the property when it writes to a user. */
    public function getNameAttribute(): string
    {
        return $this->name();
    }

    public function preferredLocale(): ?string
    {
        return $this->locales[0] ?? null;
    }

    public function hasVerifiedEmail(): bool
    {
        return $this->date_validated !== null;
    }

    public function markEmailAsVerified(): bool
    {
        return $this->forceFill(['date_validated' => now()])->save();
    }
}
