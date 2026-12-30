<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\Response;
use Pkp\Core\Http\Requests\InstallLanguagesRequest;
use Pkp\Core\Http\Requests\UpdateSiteLanguageRequest;
use Pkp\Core\Http\Resources\SiteLanguagesResource;
use Pkp\Core\Installation\SiteLanguages;
use Pkp\Core\Models\Site;

/** A change answers with the whole list. */
final readonly class SiteLanguageController
{
    public function __construct(private SiteLanguages $languages) {}

    public function index(): SiteLanguagesResource
    {
        return new SiteLanguagesResource(Site::current());
    }

    /** Install languages. They can be used at once. */
    public function store(InstallLanguagesRequest $request): SiteLanguagesResource
    {
        $this->languages->install($request->validated('locales'));

        return $this->index();
    }

    public function update(UpdateSiteLanguageRequest $request, string $locale): SiteLanguagesResource
    {
        $this->ensureInstalled($locale);

        if ($request->has('isPrimary')) {
            $this->languages->makePrimary($locale);
        }

        if ($request->has('isEnabled')) {
            $request->boolean('isEnabled') ? $this->languages->enable($locale) : $this->languages->disable($locale);
        }

        return $this->index();
    }

    /** Texts that contexts wrote in the language stay. */
    public function destroy(string $locale): Response
    {
        $this->ensureInstalled($locale);
        $this->languages->remove($locale);

        return response()->noContent();
    }

    private function ensureInstalled(string $locale): void
    {
        abort_unless(in_array($locale, Site::current()->installed_locales ?? [], true), 404);
    }
}
