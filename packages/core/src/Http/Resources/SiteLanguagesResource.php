<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Models\Site;
use Pkp\Core\Translation\PoLoader;

/**
 * All languages that have a translation of the interface.
 *
 * @mixin Site
 */
final class SiteLanguagesResource extends Resource
{
    public function toArray(Request $request): array
    {
        $installed = $this->installed_locales ?? $this->locales();

        return array_map(fn (string $locale) => [
            'locale' => $locale,
            'name' => Languages::name($locale, app()->getLocale()),
            'nativeName' => Languages::name($locale),
            'isInstalled' => in_array($locale, $installed, true),
            'isEnabled' => in_array($locale, $this->locales(), true),
            'isPrimary' => $locale === $this->primary_locale,
            // Whether at least nine in ten messages of the interface are translated. Null if it is not installed.
            'isComplete' => in_array($locale, $installed, true) ? app(PoLoader::class)->completeness($locale) >= 0.9 : null,
        ], array_values(array_unique([...$installed, ...Languages::codes()])));
    }
}
