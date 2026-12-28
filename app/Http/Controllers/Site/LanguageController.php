<?php

namespace App\Http\Controllers\Site;

use App\Http\Middleware\SetLocale;
use App\Models\Journal;
use App\Models\Site;
use App\Routing\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Addresses that change the language, from before every page had one for each
 * language. They are in texts and in the menus of older themes.
 */
final readonly class LanguageController
{
    public function journal(Request $request, Journal $journal, string $locale): RedirectResponse
    {
        return $this->change($request, $journal, $locale);
    }

    public function site(Request $request, string $locale): RedirectResponse
    {
        return $this->change($request, null, $locale);
    }

    private function change(Request $request, ?Journal $journal, string $locale): RedirectResponse
    {
        if (! in_array($locale, $journal?->locales() ?? Site::current()->locales(), true)) {
            return redirect()->to(url($journal->path ?? '/'));
        }

        app()->setLocale($locale);

        return redirect()->away($this->source($request, $journal) ?? url($journal->path ?? '/'))
            ->withCookie(SetLocale::remember($locale));
    }

    /** The page that the link was on, or null if it is none of this site. */
    private function source(Request $request, ?Journal $journal): ?string
    {
        $source = $request->query('source');

        if (! is_string($source)) {
            return null;
        }

        // "example.org/journal/about" is the same as "/journal/about".
        $path = Page::local(preg_replace('~^(https?://)?'.preg_quote($request->getHttpHost(), '~').'(?=/)~', '', $source));

        // The language in it is the old one. Without any, the page itself adds the new one.
        // What is left is another address, so it is looked at again: "/en//example.org" would lead away.
        return Page::local(preg_replace('~^((?:/[^/?]+)*?)/'.$this->pattern($journal).'(?=/|\?|$)~', '$1', (string) $path));
    }

    private function pattern(?Journal $journal): string
    {
        $locales = $journal?->locales() ?? Site::current()->locales();

        return '(?:'.implode('|', array_map(fn (string $locale) => preg_quote($locale, '~'), $locales)).')';
    }
}
