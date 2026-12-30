<?php

namespace Pkp\Core\Localization;

use Illuminate\Support\Str;
use Pkp\Core\Models\Context;

/** How dates are written, in the notation of PHP. */
final class DateFormats
{
    private const array SETTINGS = [
        'date_short' => 'date_format_short',
        'date_long' => 'date_format_long',
        'time' => 'time_format',
        'datetime_short' => 'datetime_format_short',
        'datetime_long' => 'datetime_format_long',
    ];

    /** The order of a long date is that of English unless the installation has another. */
    private const string ENGLISH = 'F j, Y';

    private const array YEAR_FIRST = ['hu', 'ja', 'ko', 'lt', 'mn', 'zh'];

    /**
     * What the context chose for the language, and the usual formats for the rest.
     *
     * @param  string|null  $locale  null for the present one
     * @return array{date_short: string, date_long: string, time: string, datetime_short: string, datetime_long: string}
     */
    public static function of(?Context $context, ?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $formats = self::usual($locale);

        foreach ($context === null ? [] : self::SETTINGS as $name => $setting) {
            $formats[$name] = $context->getAttribute($setting)->in($locale) ?? $formats[$name];
        }

        return $formats;
    }

    /**
     * For contexts that chose none.
     *
     * @return array{date_short: string, date_long: string, time: string, datetime_short: string, datetime_long: string}
     */
    public static function usual(string $locale): array
    {
        $language = Str::before($locale, '_');
        $long = match (true) {
            $language === 'en' => self::ENGLISH,
            in_array($language, self::YEAR_FIRST, true) => 'Y F j',
            default => 'j F Y',
        };

        return str_replace(self::ENGLISH, $long, config('pkp.date_formats'));
    }
}
