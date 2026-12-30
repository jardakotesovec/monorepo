<?php

namespace Pkp\Core\Localization;

use Collator;
use Pkp\Core\Package;
use Symfony\Component\Intl\Exception\MissingResourceException;
use Symfony\Component\Intl\Languages as LanguageCodes;
use Symfony\Component\Intl\Locales;

/** The languages the application knows: those with a directory in lang/. */
final class Languages
{
    /** Written from right to left. */
    private const array RIGHT_TO_LEFT = ['ar', 'ckb', 'fa', 'fa_AF', 'he', 'kk_Arab', 'ps', 'ug', 'ur'];

    /** Codes of earlier versions, as they are in old files. */
    private const array RENAMED = [
        'ar_IQ' => 'ar', 'az_AZ' => 'az', 'be@cyrillic' => 'be', 'be_BY@cyrillic' => 'be', 'bg_BG' => 'bg', 'bs' => 'bs_Latn',
        'bs_BA' => 'bs_Latn', 'ca_ES' => 'ca', 'cs_CZ' => 'cs', 'da_DK' => 'da', 'de_DE' => 'de', 'el_GR' => 'el',
        'en_US' => 'en', 'es_ES' => 'es', 'eu_ES' => 'eu', 'fa_IR' => 'fa', 'fi_FI' => 'fi', 'fr_FR' => 'fr',
        'gd_GB' => 'gd', 'gl_ES' => 'gl', 'he_IL' => 'he', 'hi_IN' => 'hi', 'hr_HR' => 'hr', 'hu_HU' => 'hu',
        'hy_AM' => 'hy', 'id_ID' => 'id', 'is_IS' => 'is', 'it_IT' => 'it', 'ja_JP' => 'ja', 'ka_GE' => 'ka',
        'kk_KZ' => 'kk', 'ko_KR' => 'ko', 'ku_IQ' => 'ku', 'lt_LT' => 'lt', 'lv_LV' => 'lv', 'mk_MK' => 'mk',
        'mn_MN' => 'mn', 'ms_MY' => 'ms', 'nb' => 'nb_NO', 'nl_NL' => 'nl', 'pl_PL' => 'pl', 'pt_PT' => 'pt',
        'ro_RO' => 'ro', 'ru_RU' => 'ru', 'si_LK' => 'si', 'sk_SK' => 'sk', 'sl_SI' => 'sl', 'sr@cyrillic' => 'sr_Cyrl',
        'sr@latin' => 'sr_Latn', 'sr_RS@cyrillic' => 'sr_Cyrl', 'sr_RS@latin' => 'sr_Latn', 'sv_SE' => 'sv', 'sw_KE' => 'sw', 'tr_TR' => 'tr',
        'uk_UA' => 'uk', 'ur_PK' => 'ur', 'uz@cyrillic' => 'uz', 'uz@latin' => 'uz_Latn', 'uz_UZ@cyrillic' => 'uz', 'uz_UZ@latin' => 'uz_Latn',
        'vi_VN' => 'vi', 'zh_CN' => 'zh_Hans', 'zh_TW' => 'zh_Hant',
    ];

    /** Where libraries write a language as it is called in English, and not as in the language itself. */
    private const array BIBLIOGRAPHIC = [
        'bod' => 'tib', 'ces' => 'cze', 'cym' => 'wel', 'deu' => 'ger', 'ell' => 'gre', 'eus' => 'baq', 'fas' => 'per',
        'fra' => 'fre', 'hye' => 'arm', 'isl' => 'ice', 'kat' => 'geo', 'mkd' => 'mac', 'mri' => 'mao', 'msa' => 'may',
        'mya' => 'bur', 'nld' => 'dut', 'ron' => 'rum', 'slk' => 'slo', 'sqi' => 'alb', 'zho' => 'chi',
    ];

    /** What Symfony has no name for. */
    private const array NAMES = ['cnr' => 'Montenegrin', 'und' => 'Unknown language'];

    /** @var list<string>|null */
    private static ?array $codes = null;

    /** @return list<string> */
    public static function codes(): array
    {
        return self::$codes ??= collect([Package::path('lang'), lang_path()])
            ->flatMap(fn (string $path) => array_map(basename(...), glob("$path/*", GLOB_ONLYDIR) ?: []))->unique()->sort()->values()->all();
    }

    public static function exists(string $code): bool
    {
        return in_array($code, self::codes(), true);
    }

    /**
     * What the languages of a file from an earlier version are called now.
     *
     * @param  list<string>  $inUse  codes that stay. A few old ones have a meaning today, e.g. "fr_FR" where "fr" is also used
     * @return array<string, string> by the old code
     */
    public static function renamed(array $inUse = []): array
    {
        return array_diff_key(self::RENAMED, array_flip($inUse));
    }

    /** @return array<string, string> the languages of the world by code, named in the current language and in alphabetical order */
    public static function all(): array
    {
        $current = app()->getLocale();
        $names = array_map(mb_ucfirst(...), Locales::getNames(self::toSymfony($current)));

        foreach (self::codes() as $code) {
            unset($names[self::toSymfony($code)]);
            $names[$code] = self::name($code, $current);
        }

        self::alphabet()->asort($names);

        return $names;
    }

    /** The order of names in the current language: "Écologie" is before "Zoologie", "Part 2" before "Part 10". */
    public static function alphabet(): Collator
    {
        $collator = new Collator(self::toSymfony(app()->getLocale()));
        $collator->setAttribute(Collator::NUMERIC_COLLATION, Collator::ON);

        return $collator;
    }

    /** The name of a language, by default in that language itself: "Français (Canada)". */
    public static function name(string $code, ?string $in = null): string
    {
        $name = self::nameInText($code, $in ?? $code);

        return $name === $code ? $code : mb_ucfirst($name);
    }

    /** The same inside of a text, where not every language has a capital letter: "PDF (anglais)". */
    public static function nameInText(string $code, string $in): string
    {
        [$locale, $in] = [self::toSymfony($code), self::toSymfony($in)];

        return match (true) {
            Locales::exists($locale) => Locales::getName($locale, $in),
            LanguageCodes::exists($locale) => LanguageCodes::getName($locale, $in),
            default => self::NAMES[$code] ?? $code,
        };
    }

    /** What a file is called, with its language where the page has another: "PDF (French (Canada))" on an English one. */
    public static function label(string $label, ?string $language): string
    {
        $page = app()->getLocale();

        return blank($language) || $language === $page ? $label : "$label (".self::nameInText($language, $page).')';
    }

    private static function toSymfony(string $code): string
    {
        return str_replace('@', '_', $code);
    }

    public static function isRightToLeft(string $code): bool
    {
        return in_array($code, self::RIGHT_TO_LEFT, true);
    }

    /** For the lang attribute in HTML and the Content-Language header. */
    public static function toBcp47(string $code): string
    {
        return str_replace(['_', '@'], '-', $code);
    }

    /** Three letters (ISO 639-3), e.g. "fra" for "fr_CA". Null if there is no such code. */
    public static function toIso3(string $code): ?string
    {
        $language = strtolower(strtok($code, '_@-') ?: '');

        try {
            return strlen($language) === 3 && LanguageCodes::alpha3CodeExists($language) ? $language : LanguageCodes::getAlpha3Code($language);
        } catch (MissingResourceException) {
            return null;
        }
    }

    /** Three letters as in library catalogues (ISO 639-2/B), e.g. "fre" for "fr_CA". Null if there is no such code. */
    public static function toBibliographic(string $code): ?string
    {
        $three = self::toIso3($code);

        return self::BIBLIOGRAPHIC[$three] ?? $three;
    }

    /**
     * The language that fits an Accept-Language header best. "en-US" fits "en"
     * and "fr" fits "fr_CA".
     *
     * @param  list<string>  $accepted  in order of preference, as given by the request
     * @param  list<string>  $available
     */
    public static function match(array $accepted, array $available): ?string
    {
        foreach ($accepted as $wanted) {
            $wanted = strtolower(str_replace('-', '_', $wanted));

            foreach ([$wanted, explode('_', $wanted)[0]] as $candidate) {
                foreach ($available as $code) {
                    $code_ = strtolower($code);

                    if ($code_ === $candidate || explode('_', $code_)[0] === $candidate) {
                        return $code;
                    }
                }
            }
        }

        return null;
    }
}
