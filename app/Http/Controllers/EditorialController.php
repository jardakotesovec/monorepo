<?php

namespace App\Http\Controllers;

use App\Files\PublicFiles;
use App\Http\Middleware\RewriteUrl;
use App\Localization\Languages;
use App\Models\Journal;
use App\Models\Site;
use App\Plugins\EditorialPlugins;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The one page of the editorial interface. What is on it comes from the API:
 * here are only the addresses and the language it needs to start.
 */
final readonly class EditorialController
{
    public function __construct(private EditorialPlugins $plugins, private PublicFiles $files) {}

    public function journal(Journal $journal): View
    {
        $locale = app()->getLocale();

        return $this->page((string) $journal->name, [
            'apiUrl' => url("api/v2/journals/$journal->path"),
            'baseUrl' => url($journal->path),
            // Without the language, which url() adds for journals that have several.
            'languageUrl' => preg_replace('~/'.preg_quote($locale, '~').'$~', '', url($journal->path)),
            'logoutUrl' => route('journal.logout', $journal),
        ], $this->files->url($journal, $journal->favicon->best()));
    }

    /** The administration, which belongs to no journal. */
    public function site(Request $request): View|RedirectResponse
    {
        // The language was in the address to choose it. It is remembered now.
        if ($request->attributes->get(RewriteUrl::LOCALE) !== null) {
            return redirect()->to($request->fullUrl());
        }

        return $this->page((string) Site::current()->title, [
            'apiUrl' => url('api/v2/site'),
            'baseUrl' => url('index'),
            'languageUrl' => url('index'),
            'logoutUrl' => route('site.logout'),
        ]);
    }

    /** @param array<string, string> $addresses */
    private function page(string $title, array $addresses, ?string $favicon = null): View
    {
        $locale = app()->getLocale();

        return view('editorial', [
            'title' => $title,
            'language' => Languages::toBcp47($locale),
            'favicon' => $favicon,
            'direction' => Languages::isRightToLeft($locale) ? 'rtl' : 'ltr',
            'config' => [
                ...$addresses,
                'siteUrl' => rtrim(config('app.url'), '/'),
                'locale' => $locale,
                'csrfToken' => csrf_token(),
                'plugins' => $this->plugins->all(),
                // From where the person was led here, e.g. from ORCID.
                'notices' => array_filter(['success' => session('status'), 'warning' => session('error')]),
                'startError' => __('common.unknownError'),
            ],
        ]);
    }
}
