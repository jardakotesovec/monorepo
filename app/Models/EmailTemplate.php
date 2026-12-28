<?php

namespace App\Models;

use App\Fields\Field;
use App\Models\Concerns\HasSettings;
use App\Support\Localized;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A journal's own version of an email, or an additional text to choose from
 * when `alternate_to` names the email it is for.
 *
 * It keeps only what the journal wrote. Languages and texts that are missing
 * come from the installed defaults, see text(). An empty text is one that the
 * journal does not want, so the email is not sent in this language.
 */
final class EmailTemplate extends Model
{
    use HasFactory, HasSettings;

    protected $primaryKey = 'email_id';

    protected string $settingsTable = 'email_templates_settings';

    protected function casts(): array
    {
        return ['restrict_to_user_groups' => 'boolean'];
    }

    public static function fields(): array
    {
        return [
            Field::string('name')->localized()->rules('required', 'max:255'),
            Field::string('subject')->localized()->rules('required'),
            // Emails have buttons and other styled elements, which cleaning would remove.
            Field::html('body')->trusted()->localized()->rules('required'),
        ];
    }

    /** @return BelongsTo<Journal, $this> */
    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'context_id');
    }

    /**
     * The installed texts, one for each language.
     *
     * @return HasMany<DefaultEmailTemplate, $this>
     */
    public function defaults(): HasMany
    {
        return $this->hasMany(DefaultEmailTemplate::class, 'email_key', 'email_key');
    }

    /**
     * Who may use it, if `restrict_to_user_groups` is set.
     *
     * @return BelongsToMany<UserGroup, $this>
     */
    public function userGroups(): BelongsToMany
    {
        return $this->belongsToMany(UserGroup::class, 'email_template_user_groups', 'email_id', 'user_group_id');
    }

    /**
     * The template in use for an email: the journal's own or, if there is none,
     * an unsaved one that has only the defaults. Null if the key is unknown.
     */
    public static function inUse(string $key, ?Journal $journal): ?self
    {
        $own = $journal === null ? null : self::query()->where('context_id', $journal->id)->where('email_key', $key)->first();
        $template = $own ?? new self(['email_key' => $key, 'context_id' => $journal?->id, 'alternate_to' => null]);
        $template->load('defaults');

        return $own || $template->defaults->isNotEmpty() ? $template : null;
    }

    /** @param 'name'|'subject'|'body' $field in every language, the journal's text before the installed one */
    public function text(string $field): Localized
    {
        return new Localized([
            ...$this->defaults->pluck($field, 'locale')->all(),
            ...$this->getAttribute($field)->all(),
        ]);
    }

    /** The language to send in: the first with a subject and a body, so that the two never differ. */
    public function bestLocale(?string $locale = null): ?string
    {
        $bodies = $this->text('body');

        return new Localized(array_filter(
            $this->text('subject')->all(),
            fn (string $locale) => filled($bodies->in($locale)),
            ARRAY_FILTER_USE_KEY,
        ))->bestLocale($locale);
    }

    /** An additional template, not a changed default. */
    public function isAdditional(): bool
    {
        return $this->alternate_to !== null;
    }
}
