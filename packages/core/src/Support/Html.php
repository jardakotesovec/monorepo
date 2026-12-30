<?php

namespace Pkp\Core\Support;

use Illuminate\Support\Str;
use Pkp\Core\Localization\Languages;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerAction;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Makes text from users safe to show. Rich text is cleaned when it is saved and
 * again when a page prints it, because older data was saved as it came.
 */
final class Html
{
    /**
     * As in HTML only a letter begins an element, else all that follows "P<0.01" would be lost. An address in angle
     * brackets is none either: they are how many lists of references write "<https://example.org>".
     */
    private const string NO_ELEMENT = '/<(?![a-z\/!?])|<(?=[a-z][a-z0-9+.-]*:\/\/|www\.|doi:|mailto:|[^\s<>"\'=\/]+@)/i';

    /** @var array<string, HtmlSanitizer> */
    private static array $sanitizers = [];

    /** Rich text, e.g. an abstract. */
    public static function clean(?string $html): string
    {
        return self::sanitize($html, 'text');
    }

    /** One line with little formatting, e.g. a title. */
    public static function inline(?string $html): string
    {
        return self::sanitize($html, 'inline');
    }

    /** Plain text, e.g. for a page title, an email subject or a file. */
    public static function text(?string $html): string
    {
        $html = preg_replace(['/<br\s*\/?>/i', '/<\/(p|div|h[1-6]|tr)>/i', '/<li[^>]*>/i', '/<\/li>/i'], ["\n", "\n", '• ', "\n"], $html ?? '');

        $html = preg_replace(self::NO_ELEMENT, '&lt;', $html);

        return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5));
    }

    /** Tells browsers and screen readers the language of a text, if it is not that of the page. */
    public static function inLanguage(string $html, ?string $locale, string $element = 'bdi'): string
    {
        if ($html === '' || $locale === null || $locale === app()->getLocale()) {
            return $html;
        }

        return sprintf(
            '<%1$s lang="%2$s" dir="%3$s">%4$s</%1$s>',
            $element,
            e(Languages::toBcp47($locale)),
            Languages::isRightToLeft($locale) ? 'rtl' : 'ltr',
            $html,
        );
    }

    private static function sanitize(?string $html, string $kind): string
    {
        if ($html === null || ! str_contains($html, '<')) {
            return $html ?? '';
        }

        $html = preg_replace(self::NO_ELEMENT, '&lt;', $html) ?? '';

        return (self::$sanitizers[$kind] ??= self::sanitizer(config("pkp.allowed_html.$kind")))->sanitize($html);
    }

    /** @param string $allowed e.g. "a[href|title],em,p" */
    private static function sanitizer(string $allowed): HtmlSanitizer
    {
        $config = (new HtmlSanitizerConfig)
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->allowLinkSchemes(['http', 'https', 'mailto'])
            ->withMaxInputLength(-1)
            ->defaultAction(HtmlSanitizerAction::Block);

        // An element that is not allowed disappears, its text stays, also after "Turbidity <methods> for seas".
        // These go completely, because what they contain is not text.
        foreach (['script', 'style', 'head', 'title', 'template', 'noscript', 'iframe', 'object', 'embed', 'svg', 'math', 'textarea', 'select'] as $element) {
            $config = $config->dropElement($element);
        }

        foreach (array_map(trim(...), explode(',', $allowed)) as $element) {
            $attributes = Str::contains($element, '[') ? explode('|', Str::between($element, '[', ']')) : [];
            $config = $config->allowElement(Str::before($element, '['), $attributes);
        }

        return new HtmlSanitizer($config);
    }
}
