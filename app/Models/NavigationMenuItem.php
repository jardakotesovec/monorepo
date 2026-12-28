<?php

namespace App\Models;

use App\Enums\NavigationMenuItemType;
use App\Fields\Field;
use App\Models\Concerns\HasSettings;
use App\Models\Concerns\OfJournalOrSite;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Something a menu can link to. It can be in several menus or in none. Items of
 * the site have no journal.
 *
 * `type` is a plain string because plugins add types of their own.
 */
final class NavigationMenuItem extends Model
{
    use HasFactory, HasSettings, OfJournalOrSite;

    protected $primaryKey = 'navigation_menu_item_id';

    public static function fields(): array
    {
        return [
            Field::string('title')->localized()->rules('max:255')->description('Empty for the standard title of the type.'),
            Field::html('content')->trusted()->localized()->description('Text of the page, for the type "custom".'),
            Field::string('remote_url')->localized()->rules('url:http,https'),
            Field::string('query_params')->localized()->description('Added to the address of the page.'),
            Field::string('title_locale_key')->hidden(),
        ];
    }

    /** @return BelongsTo<Journal, $this> */
    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'context_id');
    }

    /** @return HasMany<NavigationMenuItemAssignment, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(NavigationMenuItemAssignment::class, 'navigation_menu_item_id');
    }

    /**
     * The places of other items below this one.
     *
     * @return HasMany<NavigationMenuItemAssignment, $this>
     */
    public function childAssignments(): HasMany
    {
        return $this->hasMany(NavigationMenuItemAssignment::class, 'parent_id');
    }

    /** Null if a plugin defined the type. */
    public function builtInType(): ?NavigationMenuItemType
    {
        return NavigationMenuItemType::tryFrom($this->type ?? '');
    }

    /**
     * The title given by the managers in this language. Without one, items that
     * came with the journal have a translated title, others that of another language.
     *
     * @param  User|null  $reader  whose name stands in the title of the account menu
     */
    public function displayTitle(?User $reader = null, ?string $locale = null): string
    {
        $title = $this->title->in($locale ?? app()->getLocale())
            ?? (filled($this->title_locale_key) ? __($this->title_locale_key, [], $locale) : null)
            ?? $this->title->best($locale)
            ?? __((string) $this->builtInType()?->title(), [], $locale);

        return str_replace('{$loggedInUsername}', (string) $reader?->username, $title);
    }
}
