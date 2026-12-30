<?php

namespace Pkp\Core\Installation;

use Closure;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Context;

/**
 * What a context uses which language for:
 *
 * - its website and its forms, which can only be in languages of the site,
 * - the submissions and their metadata, which can be in any language.
 */
final readonly class ContextLanguages
{
    private const array SUBMISSION_LISTS = ['supported_added_submission_locales', 'supported_submission_locales', 'supported_submission_metadata_locales'];

    public function __construct(private ContextDefaults $defaults) {}

    /**
     * Offer languages for submissions, for the managers to switch on.
     *
     * @param  list<string>  $locales
     */
    public function add(Context $context, array $locales): void
    {
        $this->change($context, fn () => $this->put($context, 'supported_added_submission_locales', ...$locales));
    }

    /** @param array{is_on_website?: bool, is_in_forms?: bool, is_for_submissions?: bool, is_for_submission_metadata?: bool, is_primary?: bool, is_submission_default?: bool} $changes */
    public function update(Context $context, string $locale, array $changes): void
    {
        $this->change($context, function () use ($context, $locale, $changes) {
            $isForForms = ($changes['is_in_forms'] ?? false) || ($changes['is_primary'] ?? false);

            // First, because a name is only translated where the one in the main language, which may change now, is the default.
            if ($isForForms && ! in_array($locale, $context->formLocales(), true)) {
                $this->defaults->addLanguage($context, $locale);
            }

            if ($changes['is_primary'] ?? false) {
                $context->primary_locale = $locale;
                $changes = ['is_on_website' => true, 'is_in_forms' => true, ...$changes];
            }

            if ($changes['is_submission_default'] ?? false) {
                $context->supported_default_submission_locale = $locale;
                $changes = ['is_for_submissions' => true, ...$changes];
            }

            // A submission in a language always has its metadata in it.
            if ($changes['is_for_submissions'] ?? false) {
                $changes = [...$changes, 'is_for_submission_metadata' => true];
            } elseif (($changes['is_for_submission_metadata'] ?? null) === false) {
                $changes = [...$changes, 'is_for_submissions' => false];
            }

            $this->switch($context, 'supported_locales', $locale, $changes['is_on_website'] ?? null, $context->primary_locale);
            $this->switch($context, 'supported_form_locales', $locale, $changes['is_in_forms'] ?? null, $context->primary_locale);

            $default = $context->supported_default_submission_locale;
            $this->switch($context, 'supported_submission_locales', $locale, $changes['is_for_submissions'] ?? null, $default);
            $this->switch($context, 'supported_submission_metadata_locales', $locale, $changes['is_for_submission_metadata'] ?? null, $default);

            if (($changes['is_for_submissions'] ?? false) || ($changes['is_for_submission_metadata'] ?? false)) {
                $this->put($context, 'supported_added_submission_locales', $locale);
            }
        });
    }

    /** Submissions that already are in the language stay as they are. */
    public function remove(Context $context, string $locale): void
    {
        $this->change($context, function () use ($context, $locale) {
            foreach (self::SUBMISSION_LISTS as $list) {
                $this->switch($context, $list, $locale, false, $context->supported_default_submission_locale);
            }
        });
    }

    /** Two managers can change the lists at the same time, so read them again under a lock. */
    private function change(Context $context, Closure $change): void
    {
        DB::transaction(function () use ($context, $change) {
            Context::query()->without('settingRows')->lockForUpdate()->findOrFail($context->id);
            $context->refresh();
            $change();
            $context->save();
        });
    }

    private function switch(Context $context, string $list, string $locale, ?bool $isOn, string $needed): void
    {
        if ($isOn === true) {
            $this->put($context, $list, $locale);
        }

        if ($isOn === false) {
            if ($locale === $needed) {
                throw new StateConflict('language_in_use', __('admin.languages.inUse'));
            }

            $context->setAttribute($list, array_values(array_diff($context->getAttribute($list), [$locale])));
        }
    }

    private function put(Context $context, string $list, string ...$locales): void
    {
        $context->setAttribute($list, array_values(array_unique([...$context->getAttribute($list), ...$locales])));
    }
}
