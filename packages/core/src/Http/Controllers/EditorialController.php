<?php

namespace Pkp\Core\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Http\Middleware\RewriteUrl;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Plugins\EditorialPlugins;

/**
 * The one page of the editorial interface. What is on it comes from the API:
 * here are only the addresses and the language it needs to start.
 */
final readonly class EditorialController
{
    public function __construct(private EditorialPlugins $plugins, private PublicFiles $files, private ApplicationDefinition $application) {}

    public function context(Context $context): View
    {
        $locale = app()->getLocale();

        return $this->page((string) $context->name, [
            'apiUrl' => url('api/v2/'.$this->application->context()->api."/$context->path"),
            'baseUrl' => url($context->path),
            // Without the language, which url() adds for contexts that have several.
            'languageUrl' => preg_replace('~/'.preg_quote($locale, '~').'$~', '', url($context->path)),
            'logoutUrl' => route('context.logout', $context),
        ], $this->files->url($context, $context->favicon->best()));
    }

    /** The administration, which belongs to no context. */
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
                'contextsApiUrl' => url('api/v2/'.$this->application->context()->api),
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
