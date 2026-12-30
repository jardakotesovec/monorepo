<?php

namespace Crossref\Ojs;

use Crossref\CrossrefPlugin as SharedPlugin;
use Pkp\Core\Context\PublishedContext;
use Pkp\Core\Dois\DoiSettings;
use Pkp\Core\Dois\RegistrationAgencies;
use Pkp\Core\Enums\DoiCreationTime;
use Pkp\Core\Events\CheckingPublication;
use Pkp\Core\Extensions\Contracts\DoiRegistrationAgency;
use Pkp\Core\Extensions\Contracts\WorkBlock;
use Pkp\Core\Fields\Field;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Queries\WorkPage;
use Pkp\Core\Rules\DoiName;

/** Articles, issues and reviews, Crossmark, and what cites an article. */
final class CrossrefPlugin extends SharedPlugin
{
    public static function settings(): array
    {
        $form = 'plugins.importexport.crossref.settings.form';
        $generic = 'plugins.generic.crossref.settings';

        return [
            ...parent::settings(),
            Field::string('update_policy_doi')->rules(new DoiName)
                ->label("$form.updatePolicy")->description("$form.updatePolicy.description"),
            Field::boolean('crossmark')
                ->label("$generic.crossmark.label")->description("$generic.crossmark.description"),
            Field::boolean('cited_by')
                ->label("$generic.form.enableCitedBy")->description("$generic.form.enableCitedBy.description"),
        ];
    }

    public static function checkSettings(array $settings, ?Journal $journal): array
    {
        $form = 'plugins.generic.crossref.settings.form';

        return array_filter([
            'username' => $settings['cited_by'] && blank($settings['username']) ? __("$form.username.requiredIfCitedByEnabled") : null,
            'password' => $settings['cited_by'] && blank($settings['password']) ? __("$form.password.requiredIfCitedByEnabled") : null,
            'update_policy_doi' => ($settings['crossmark'] || $journal?->doi_versioning) && blank($settings['update_policy_doi'])
                ? __("$form.updatePolicy.required")
                : null,
        ]);
    }

    public function boot(): void
    {
        parent::boot();

        $this->extend(DoiRegistrationAgency::class, CrossrefAgency::class);
        $this->extend(WorkBlock::class, CrossmarkBlock::class);
        $this->listen(CheckingPublication::class, $this->warn(...));
        $this->fill('work.main', 'crossref::cited-by', $this->citedBy(...));
    }

    /** What Crossref will miss. The version can be published all the same. */
    private function warn(CheckingPublication $event): void
    {
        $publication = $event->publication;
        $journal = $publication->submission->context;
        $dois = new DoiSettings($journal);

        // A DOI that is made with the publication is not there yet.
        if (! $dois->has(IdentifiedKind::WORK) || $dois->creationTime === DoiCreationTime::Publication
            || ! $this->app->make(RegistrationAgencies::class)->chosen($journal) instanceof CrossrefAgency) {
            return;
        }

        $identity = PublishedContext::of($publication, $journal);

        if ($identity->publisher === null) {
            $event->warnings->add('publisherInstitution', __('plugins.generic.crossref.publisherInstitution.required'));
        }

        if ($identity->issn() === null) {
            $event->warnings->add('onlineIssn', __('plugins.generic.crossref.issn.requiredWithout'));
        }

        if ($publication->doi_id === null) {
            $event->warnings->add('doi', __('plugins.generic.crossref.doi.required', ['publicationTitle' => $publication->fullTitle()]));
        }
    }

    /** @return array<string, mixed>|null */
    private function citedBy(WorkPage $work): ?array
    {
        $citing = CitingArticles::of($work->submission);

        return $citing === null ? null : ['citing' => $citing];
    }
}
