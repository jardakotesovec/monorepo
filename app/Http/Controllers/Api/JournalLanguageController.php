<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\AddLanguagesRequest;
use App\Http\Requests\UpdateJournalLanguageRequest;
use App\Http\Resources\JournalLanguagesResource;
use App\Installation\JournalDefaults;
use App\Installation\JournalLanguages;
use App\Localization\Languages;
use App\Models\Journal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/** A change answers with the whole list, as one switch can move another. */
final readonly class JournalLanguageController
{
    public function __construct(private JournalLanguages $languages) {}

    public function index(Journal $journal): JournalLanguagesResource
    {
        return new JournalLanguagesResource($journal);
    }

    /** Languages that can be added for submissions, whether or not the interface has a translation. */
    public function available(Journal $journal): JsonResponse
    {
        $used = [...$journal->submissionLocales(), ...$journal->submissionMetadataLocales(), ...$journal->supported_added_submission_locales];
        $languages = collect(Languages::all())
            ->except($used)
            ->map(fn (string $name, string $locale) => ['locale' => $locale, 'name' => $name, 'nativeName' => Languages::name($locale)])
            ->values();

        return response()->json(['data' => $languages]);
    }

    /** Offer more languages for submissions. */
    public function store(AddLanguagesRequest $request, Journal $journal): JournalLanguagesResource
    {
        $this->languages->add($journal, $request->validated('locales'));

        return new JournalLanguagesResource($journal);
    }

    public function update(UpdateJournalLanguageRequest $request, Journal $journal, string $locale): JournalLanguagesResource
    {
        $this->languages->update($journal, $locale, array_map(boolval(...), $request->changes()));

        return new JournalLanguagesResource($journal);
    }

    /** No longer for submissions. Those that are in the language stay as they are. */
    public function destroy(Journal $journal, string $locale): Response
    {
        $this->languages->remove($journal, $locale);

        return response()->noContent();
    }

    /** Replace the texts of the settings in this language by those a new journal has. */
    public function restore(Journal $journal, string $locale, JournalDefaults $defaults): JournalLanguagesResource
    {
        abort_unless(in_array($locale, $journal->formLocales(), true), 404);
        $defaults->restoreLanguage($journal, $locale);

        return new JournalLanguagesResource($journal);
    }
}
