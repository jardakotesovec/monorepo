<?php

namespace PublicationFacts;

use App\Events\PluginSettingsChanged;
use App\Fields\Field;
use App\Models\Contributor;
use App\Models\Journal;
use App\Models\Publication;
use App\Plugins\Plugin;
use App\Queries\ArticlePage;

/**
 * Tells readers how an article and its journal compare to others, as the label
 * on food does: https://pkp.sfu.ca/information-on-pfl/
 *
 * What comes from elsewhere is fetched once a day, see Refresh. The page of an
 * article never waits for it.
 */
final class PublicationFactsPlugin extends Plugin
{
    public static function settings(): array
    {
        $form = 'plugins.generic.pflPlugin.settings';

        return [
            Field::string('academic_society')->rules('max:255')->label('plugins.generic.pfl.academicSociety.fieldLabel'),
            Field::string('academic_society_url')->rules('url:http,https', 'max:2000')->label('plugins.generic.pfl.academicSociety.url'),
            Field::date('start_date')->storedAs('dateStart')->label("$form.dateStart")->description("$form.dateStart.description"),
            Field::boolean('include_doaj')->default(false)->label("$form.indexes.automatic.doaj")->description("$form.indexes.description"),
            Field::boolean('include_medline')->default(false)->label("$form.indexes.automatic.medline"),
            Field::boolean('include_latindex')->default(false)->label("$form.indexes.automatic.latindex"),
            Field::boolean('include_scholar')->default(false)->label("$form.indexes.automatic.scholar"),
            Field::string('scopus_url')->rules('regex:~^https://www\.scopus\.com/sourceid/[0-9]+$~')
                ->label('plugins.generic.pfl.scopus')->description('plugins.generic.pfl.scopus.description'),
            // Web of Science itself writes a colon without a port.
            Field::string('wos_url')->rules('regex:~^https://mjl\.clarivate\.com(:\d*)?/\S*$~', 'max:2000')
                ->label('plugins.generic.pfl.wos')->description('plugins.generic.pfl.wos.description'),
            Field::string('last_check')->multiline()->readOnly()
                ->label('plugins.generic.pfl.lastCheck')->description('plugins.generic.pfl.lastCheck.description'),
            // What Refresh has found: indexes that do not know the journal, and the numbers of other journals.
            Field::list('missing_indexes')->default([])->hidden()->readOnly(),
            Field::object('other_journals')->default([])->hidden()->readOnly(),
        ];
    }

    public function boot(): void
    {
        $this->fill('article.sidebar', 'publication-facts-label::label', $this->label(...));
        $this->fill('article.main', 'publication-facts-label::competing-interests', $this->competingInterests(...));

        $this->repeat('refresh', 'daily', fn (Journal $journal) => Refresh::dispatch($journal->id));
        $this->listen(PluginSettingsChanged::class, function (PluginSettingsChanged $event) {
            if ($event->plugin->name === $this->name() && $event->journal !== null) {
                Refresh::dispatch($event->journal->id);
            }
        });
    }

    /** @return array<string, mixed>|null */
    private function label(ArticlePage $article): ?array
    {
        return $this->isFor($article) ? $this->app->make(Label::class)->data($article) : null;
    }

    /** What the label says "Yes" to has to be there to read. */
    private function competingInterests(ArticlePage $article): ?array
    {
        $authors = self::withCompetingInterests($article->publication);

        return $authors !== [] && $this->isFor($article) ? ['authors' => $authors] : null;
    }

    /** Only for what is peer reviewed, and not for what was handed in before the journal worked with this software. */
    private function isFor(ArticlePage $article): bool
    {
        $start = $this->setting('start_date');

        return $article->publication->section?->meta_reviewed !== false
            && ($start === null || $article->submission->date_submitted?->lt($start) !== true);
    }

    /** @return list<Contributor> */
    public static function withCompetingInterests(Publication $publication): array
    {
        return $publication->contributors->reject(fn (Contributor $author) => $author->competing_interests->isEmpty())->values()->all();
    }
}
