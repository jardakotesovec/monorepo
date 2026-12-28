<?php

namespace App\Installation;

use App\Exceptions\StateConflict;
use App\Models\Journal;
use App\Models\Site;
use Closure;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The languages of the installation. An installed language brings its emails, an
 * enabled one is offered to visitors and to the journals.
 *
 * A language that goes away also goes from the website and the forms of the
 * journals. What they wrote in it stays, and so do the languages of submissions,
 * which have nothing to do with those of the site.
 */
final readonly class SiteLanguages
{
    public function __construct(private EmailTexts $emails) {}

    /** @param list<string> $locales */
    public function install(array $locales): void
    {
        $this->change(function (Site $site) use ($locales) {
            $site->installed_locales = $this->with($site->installed_locales, ...$locales);
            $site->supported_locales = $this->with($site->supported_locales, ...$locales);
            $this->emails->install($locales);
        });
    }

    public function remove(string $locale): void
    {
        $this->change(function (Site $site) use ($locale) {
            $this->ensureNotNeeded($site, $locale);
            $site->installed_locales = $this->without($site->installed_locales, $locale);
            $site->supported_locales = $this->without($site->supported_locales, $locale);
            $this->removeFromJournals($locale);
            $this->emails->remove($locale);
        });
    }

    public function enable(string $locale): void
    {
        $this->change(fn (Site $site) => $site->supported_locales = $this->with($site->supported_locales, $locale));
    }

    public function disable(string $locale): void
    {
        $this->change(function (Site $site) use ($locale) {
            $this->ensureNotNeeded($site, $locale);
            $site->supported_locales = $this->without($site->supported_locales, $locale);
            $this->removeFromJournals($locale);
        });
    }

    public function makePrimary(string $locale): void
    {
        $this->change(function (Site $site) use ($locale) {
            $site->primary_locale = $locale;
            $site->supported_locales = $this->with($site->supported_locales, $locale);
        });
    }

    /** Two administrators can change the lists at the same time, so read them again under a lock. */
    private function change(Closure $change): void
    {
        $site = Site::current();

        DB::transaction(function () use ($site, $change) {
            Site::query()->lockForUpdate()->first();
            $site->refresh();
            $change($site);
            $site->save();
        });
    }

    private function ensureNotNeeded(Site $site, string $locale): void
    {
        $isNeeded = $site->primary_locale === $locale || Journal::query()->where('primary_locale', $locale)->exists();

        if ($isNeeded) {
            throw new StateConflict('language_in_use', __('admin.languages.inUse'));
        }
    }

    private function removeFromJournals(string $locale): void
    {
        $fields = ['supported_locales', 'supported_form_locales'];

        Journal::query()
            ->whereHas('settingRows', fn (Builder $rows) => $rows
                ->whereIn('setting_name', ['supportedLocales', 'supportedFormLocales'])
                ->where('setting_value', 'like', '%"'.addcslashes($locale, '_%\\').'"%'))
            ->each(function (Journal $journal) use ($fields, $locale) {
                foreach ($fields as $field) {
                    $journal->setAttribute($field, $this->without($journal->getAttribute($field), $locale));
                }
                $journal->save();
            });
    }

    /**
     * @param  list<string>|null  $locales
     * @return list<string>
     */
    private function with(?array $locales, string ...$added): array
    {
        return array_values(array_unique([...$locales ?? [], ...$added]));
    }

    /**
     * @param  list<string>|null  $locales
     * @return list<string>
     */
    private function without(?array $locales, string $removed): array
    {
        return array_values(array_diff($locales ?? [], [$removed]));
    }
}
