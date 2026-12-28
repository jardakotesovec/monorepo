<?php

namespace App\Installation;

use App\Exceptions\StateConflict;
use App\Models\Journal;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * What a journal uses which language for:
 *
 * - its website and its forms, which can only be in languages of the site,
 * - the submissions and their metadata, which can be in any language.
 */
final readonly class JournalLanguages
{
    private const array SUBMISSION_LISTS = ['supported_added_submission_locales', 'supported_submission_locales', 'supported_submission_metadata_locales'];

    public function __construct(private JournalDefaults $defaults) {}

    /**
     * Offer languages for submissions, for the managers to switch on.
     *
     * @param  list<string>  $locales
     */
    public function add(Journal $journal, array $locales): void
    {
        $this->change($journal, fn () => $this->put($journal, 'supported_added_submission_locales', ...$locales));
    }

    /** @param array{is_on_website?: bool, is_in_forms?: bool, is_for_submissions?: bool, is_for_submission_metadata?: bool, is_primary?: bool, is_submission_default?: bool} $changes */
    public function update(Journal $journal, string $locale, array $changes): void
    {
        $this->change($journal, function () use ($journal, $locale, $changes) {
            $isForForms = ($changes['is_in_forms'] ?? false) || ($changes['is_primary'] ?? false);

            // First, because a name is only translated where the one in the main language, which may change now, is the default.
            if ($isForForms && ! in_array($locale, $journal->formLocales(), true)) {
                $this->defaults->addLanguage($journal, $locale);
            }

            if ($changes['is_primary'] ?? false) {
                $journal->primary_locale = $locale;
                $changes = ['is_on_website' => true, 'is_in_forms' => true, ...$changes];
            }

            if ($changes['is_submission_default'] ?? false) {
                $journal->supported_default_submission_locale = $locale;
                $changes = ['is_for_submissions' => true, ...$changes];
            }

            // A submission in a language always has its metadata in it.
            if ($changes['is_for_submissions'] ?? false) {
                $changes = [...$changes, 'is_for_submission_metadata' => true];
            } elseif (($changes['is_for_submission_metadata'] ?? null) === false) {
                $changes = [...$changes, 'is_for_submissions' => false];
            }

            $this->switch($journal, 'supported_locales', $locale, $changes['is_on_website'] ?? null, $journal->primary_locale);
            $this->switch($journal, 'supported_form_locales', $locale, $changes['is_in_forms'] ?? null, $journal->primary_locale);

            $default = $journal->supported_default_submission_locale;
            $this->switch($journal, 'supported_submission_locales', $locale, $changes['is_for_submissions'] ?? null, $default);
            $this->switch($journal, 'supported_submission_metadata_locales', $locale, $changes['is_for_submission_metadata'] ?? null, $default);

            if (($changes['is_for_submissions'] ?? false) || ($changes['is_for_submission_metadata'] ?? false)) {
                $this->put($journal, 'supported_added_submission_locales', $locale);
            }
        });
    }

    /** Submissions that already are in the language stay as they are. */
    public function remove(Journal $journal, string $locale): void
    {
        $this->change($journal, function () use ($journal, $locale) {
            foreach (self::SUBMISSION_LISTS as $list) {
                $this->switch($journal, $list, $locale, false, $journal->supported_default_submission_locale);
            }
        });
    }

    /** Two managers can change the lists at the same time, so read them again under a lock. */
    private function change(Journal $journal, Closure $change): void
    {
        DB::transaction(function () use ($journal, $change) {
            Journal::query()->without('settingRows')->lockForUpdate()->findOrFail($journal->id);
            $journal->refresh();
            $change();
            $journal->save();
        });
    }

    private function switch(Journal $journal, string $list, string $locale, ?bool $isOn, string $needed): void
    {
        if ($isOn === true) {
            $this->put($journal, $list, $locale);
        }

        if ($isOn === false) {
            if ($locale === $needed) {
                throw new StateConflict('language_in_use', __('admin.languages.inUse'));
            }

            $journal->setAttribute($list, array_values(array_diff($journal->getAttribute($list), [$locale])));
        }
    }

    private function put(Journal $journal, string $list, string ...$locales): void
    {
        $journal->setAttribute($list, array_values(array_unique([...$journal->getAttribute($list), ...$locales])));
    }
}
