<?php

namespace Pkp\Core\Http\Controllers\Site;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pkp\Core\Http\Middleware\SetLocale;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Routing\Page;

/**
 * Addresses that change the language, from before every page had one for each
 * language. They are in texts and in the menus of older themes.
 */
final readonly class LanguageController
{
    public function context(Request $request, Context $context, string $locale): RedirectResponse
    {
        return $this->change($request, $context, $locale);
    }

    public function site(Request $request, string $locale): RedirectResponse
    {
        return $this->change($request, null, $locale);
    }

    private function change(Request $request, ?Context $context, string $locale): RedirectResponse
    {
        if (! in_array($locale, $context?->locales() ?? Site::current()->locales(), true)) {
            return redirect()->to(url($context->path ?? '/'));
        }

        app()->setLocale($locale);

        return redirect()->away($this->source($request, $context) ?? url($context->path ?? '/'))
            ->withCookie(SetLocale::remember($locale));
    }

    /** The page that the link was on, or null if it is none of this site. */
    private function source(Request $request, ?Context $context): ?string
    {
        $source = $request->query('source');

        if (! is_string($source)) {
            return null;
        }

        // "example.org/context/about" is the same as "/context/about".
        $path = Page::local(preg_replace('~^(https?://)?'.preg_quote($request->getHttpHost(), '~').'(?=/)~', '', $source));

        // The language in it is the old one. Without any, the page itself adds the new one.
        // What is left is another address, so it is looked at again: "/en//example.org" would lead away.
        return Page::local(preg_replace('~^((?:/[^/?]+)*?)/'.$this->pattern($context).'(?=/|\?|$)~', '$1', (string) $path));
    }

    private function pattern(?Context $context): string
    {
        $locales = $context?->locales() ?? Site::current()->locales();

        return '(?:'.implode('|', array_map(fn (string $locale) => preg_quote($locale, '~'), $locales)).')';
    }
}
