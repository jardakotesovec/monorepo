<?php

namespace Crossref;

use App\Dois\DoiSettings;
use App\Dois\RegistrationAgencies;
use App\Enums\DoiCreationTime;
use App\Enums\DoiType;
use App\Events\CheckingPublication;
use App\Extensions\Contracts\ArticleBlock;
use App\Extensions\Contracts\DoiRegistrationAgency;
use App\Fields\Field;
use App\Journal\PublishedJournal;
use App\Models\Citation;
use App\Models\Journal;
use App\Models\Submission;
use App\Plugins\Plugin;
use App\Queries\ArticlePage;
use App\References\Identifiers;
use App\Rules\DoiName;
use Crossref\Jobs\MatchReferences;

final class CrossrefPlugin extends Plugin
{
    public static function settings(): array
    {
        $form = 'plugins.importexport.crossref.settings.form';
        $generic = 'plugins.generic.crossref.settings';

        return [
            Field::string('depositor_name')->rules('required', 'max:60')
                ->label("$form.depositorName")->description("$form.depositorName.description"),
            Field::string('depositor_email')->rules('required', 'email', 'max:90')
                ->label("$form.depositorEmail")->description("$form.depositorEmail.description"),
            Field::string('username')->rules('max:120')
                ->label("$form.username")->description('plugins.importexport.crossref.registrationIntro'),
            Field::string('password')->encrypted()->hidden()->rules('max:50')
                ->label('plugins.importexport.common.settings.form.password'),
            Field::boolean('test_mode')
                ->label('plugins.importexport.common.settings.form.testMode.label')->description("$form.testMode.description"),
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
        $this->addFields(Submission::class, Field::boolean(MatchReferences::FIELD)->storedAs('crossref::checkCitationsDOIs')->default(false)->readOnly()->hidden());
        $this->extend(DoiRegistrationAgency::class, CrossrefAgency::class);
        $this->extend(ArticleBlock::class, CrossmarkBlock::class);
        $this->listen(CheckingPublication::class, $this->warn(...));
        $this->fill('article.main', 'crossref::cited-by', $this->citedBy(...));
        $this->fill('article.reference', 'crossref::reference', $this->reference(...));
        $this->repeat('references', 'hourly', fn (Journal $journal) => MatchReferences::dispatchIf(Account::of($journal)->canAsk(), $journal->id));
    }

    /** What Crossref will miss. The version can be published all the same. */
    private function warn(CheckingPublication $event): void
    {
        $publication = $event->publication;
        $journal = $publication->submission->journal;
        $dois = new DoiSettings($journal);

        // A DOI that is made with the publication is not there yet.
        if (! $dois->has(DoiType::Publication) || $dois->creationTime === DoiCreationTime::Publication
            || ! $this->app->make(RegistrationAgencies::class)->chosen($journal) instanceof CrossrefAgency) {
            return;
        }

        $identity = PublishedJournal::of($publication, $journal);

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
    private function citedBy(ArticlePage $article): ?array
    {
        $citing = CitingArticles::of($article->submission);

        return $citing === null ? null : ['citing' => $citing];
    }

    /**
     * The DOI of a reference, if it is not in its text anyway.
     *
     * @return array<string, mixed>|null
     */
    private function reference(Citation $citation): ?array
    {
        return filled($citation->doi) && $this->app->make(Identifiers::class)->in($citation->raw_citation)['doi'] === null
            ? ['doi' => $citation->doi]
            : null;
    }
}
