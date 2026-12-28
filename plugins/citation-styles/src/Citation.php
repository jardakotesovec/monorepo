<?php

namespace CitationStyles;

use App\Localization\Languages;
use App\Support\Html;
use DateTimeInterface;
use Illuminate\Support\Facades\File;
use Locale;
use Seboettg\CiteProc\CiteProc;

/** Writes a citation in one of the styles, as HTML that is safe to show. */
final class Citation
{
    /** For languages that the styles know in more than one country. */
    private const array PREFERRED = [
        'de' => 'de-DE', 'en' => 'en-US', 'es' => 'es-ES', 'fr' => 'fr-FR', 'pt' => 'pt-PT', 'zh_Hans' => 'zh-CN', 'zh_Hant' => 'zh-TW',
    ];

    public static function html(CitationData $data, string $style): string
    {
        $file = dirname(__DIR__)."/styles/$style.csl";

        $citation = new CiteProc(File::get($file), self::language(app()->getLocale()), self::links())->render([self::item($data)]);

        // Some styles number the entries of a list, but this is one alone.
        $citation = (string) preg_replace('~<div class="csl-left-margin">.*?</div>~s', '', $citation);

        // The library leaves some values as they are, e.g. pages. Other sites put this into their pages.
        return trim(Html::clean($citation));
    }

    /** @see https://docs.citationstyles.org/en/stable/specification.html#appendix-iv-variables */
    private static function item(CitationData $data): object
    {
        $values = [
            'id' => $data->article->submission->id,
            'type' => 'article-journal',
            'title' => $data->title,
            'container-title' => $data->journal,
            'container-title-short' => $data->abbreviation,
            'author' => self::names($data->authors),
            'translator' => self::names($data->translators),
            'volume' => $data->volume,
            'issue' => $data->issue,
            'section' => $data->section,
            'page' => preg_replace('/(?<=\w)\s*-\s*(?=\w)/u', '–', (string) $data->pages),
            'number' => $data->articleNumber,
            'publisher-place' => $data->place,
            'issued' => self::date($data->date),
            // Styles write it as the year of the original work. A new version of the same year is no other work.
            'original-date' => $data->firstDate?->format('Y') === $data->date?->format('Y') ? null : self::date($data->firstDate),
            'accessed' => self::date(now()),
            'DOI' => $data->doi,
            'URL' => $data->url,
        ];

        return json_decode((string) json_encode(array_filter($values, filled(...))), flags: JSON_THROW_ON_ERROR);
    }

    /**
     * The library escapes everything but names.
     *
     * @param  list<array{family: string, given?: string}>  $names
     * @return list<array<string, string>>
     */
    private static function names(array $names): array
    {
        return array_map(fn (array $name) => array_map(fn (string $part) => htmlspecialchars($part, ENT_NOQUOTES), $name), $names);
    }

    /** @return array{raw: string}|null */
    private static function date(?DateTimeInterface $date): ?array
    {
        return $date === null ? null : ['raw' => $date->format('Y-m-d')];
    }

    /** @return array<string, array{function: \Closure, affixes: bool}> */
    private static function links(): array
    {
        return [
            'DOI' => [
                'function' => function (object $item, string $text) {
                    $doi = e($item->DOI);
                    $url = "https://doi.org/$doi";
                    $shown = str_contains($text, $url) ? $url : $doi;

                    return str_replace($shown, "<a href=\"$url\">$shown</a>", $text);
                },
                'affixes' => true,
            ],
            'URL' => [
                'function' => fn (object $item, string $text) => '<a href="'.e($item->URL).'">'.$text.'</a>',
                'affixes' => false,
            ],
        ];
    }

    /** The one of the library that is nearest to the language of the page. */
    private static function language(string $locale): string
    {
        static $known = null;
        $known ??= array_map(
            fn (string $file) => substr(basename($file, '.xml'), strlen('locales-')),
            glob(base_path('vendor/citation-style-language/locales/locales-*.xml')) ?: [],
        );
        $exact = Languages::toBcp47($locale);
        $language = (string) Locale::getPrimaryLanguage($locale);

        return in_array($exact, $known, true)
            ? $exact
            : self::PREFERRED[$locale] ?? self::PREFERRED[$language] ?? array_find($known, fn (string $tag) => str_starts_with($tag, "$language-")) ?? 'en-US';
    }
}
