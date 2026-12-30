<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;

/**
 * What the context uses which language for: the languages of the site, and
 * those that were added for submissions.
 *
 * @mixin Context
 */
final class ContextLanguagesResource extends Resource
{
    public function toArray(Request $request): array
    {
        $site = Site::current()->locales();
        $submissions = $this->submissionLocales();
        $metadata = $this->submissionMetadataLocales();
        $locales = array_unique([
            ...$this->locales(), ...$this->formLocales(), ...$site,
            ...$submissions, ...$metadata, ...$this->supported_added_submission_locales,
        ]);

        $canRestore = Gate::allows('update', $this->resource);

        return array_map(fn (string $locale) => [
            'locale' => $locale,
            'name' => Languages::name($locale, app()->getLocale()),
            'nativeName' => Languages::name($locale),
            'isInstalled' => in_array($locale, $site, true),
            'isOnWebsite' => in_array($locale, $this->locales(), true),
            'isInForms' => in_array($locale, $this->formLocales(), true),
            'isOfferedForSubmissions' => in_array($locale, [...$submissions, ...$metadata, ...$this->supported_added_submission_locales], true),
            'isForSubmissions' => in_array($locale, $submissions, true),
            'isForSubmissionMetadata' => in_array($locale, $metadata, true),
            'isPrimary' => $locale === $this->primary_locale,
            'isSubmissionDefault' => $locale === $this->defaultSubmissionLocale(),
            'can' => ['restore' => $canRestore && in_array($locale, $this->formLocales(), true)],
        ], array_values($locales));
    }
}
