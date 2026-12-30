<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Pkp\Core\Http\Requests\AddLanguagesRequest;
use Pkp\Core\Http\Requests\UpdateContextLanguageRequest;
use Pkp\Core\Http\Resources\ContextLanguagesResource;
use Pkp\Core\Installation\ContextDefaults;
use Pkp\Core\Installation\ContextLanguages;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Models\Context;

/** A change answers with the whole list, as one switch can move another. */
final readonly class ContextLanguageController
{
    public function __construct(private ContextLanguages $languages) {}

    public function index(Context $context): ContextLanguagesResource
    {
        return new ContextLanguagesResource($context);
    }

    /** Languages that can be added for submissions, whether or not the interface has a translation. */
    public function available(Context $context): JsonResponse
    {
        $used = [...$context->submissionLocales(), ...$context->submissionMetadataLocales(), ...$context->supported_added_submission_locales];
        $languages = collect(Languages::all())
            ->except($used)
            ->map(fn (string $name, string $locale) => ['locale' => $locale, 'name' => $name, 'nativeName' => Languages::name($locale)])
            ->values();

        return response()->json(['data' => $languages]);
    }

    /** Offer more languages for submissions. */
    public function store(AddLanguagesRequest $request, Context $context): ContextLanguagesResource
    {
        $this->languages->add($context, $request->validated('locales'));

        return new ContextLanguagesResource($context);
    }

    public function update(UpdateContextLanguageRequest $request, Context $context, string $locale): ContextLanguagesResource
    {
        $this->languages->update($context, $locale, array_map(boolval(...), $request->changes()));

        return new ContextLanguagesResource($context);
    }

    /** No longer for submissions. Those that are in the language stay as they are. */
    public function destroy(Context $context, string $locale): Response
    {
        $this->languages->remove($context, $locale);

        return response()->noContent();
    }

    /** Replace the texts of the settings in this language by those a new context has. */
    public function restore(Context $context, string $locale, ContextDefaults $defaults): ContextLanguagesResource
    {
        abort_unless(in_array($locale, $context->formLocales(), true), 404);
        $defaults->restoreLanguage($context, $locale);

        return new ContextLanguagesResource($context);
    }
}
