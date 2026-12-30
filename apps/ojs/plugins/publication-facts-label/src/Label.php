<?php

namespace PublicationFacts;

use Illuminate\Contracts\Cache\Repository;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Queries\WorkPage;

/** What the label of one article says. */
final readonly class Label
{
    public const string INFORMATION = 'https://pkp.sfu.ca/information-on-pfl/';

    public function __construct(private PluginManager $plugins, private Repository $cache) {}

    /** @return array<string, mixed> */
    public function data(WorkPage $article): array
    {
        $publication = $article->publication;
        $journal = $article->submission->context;
        $settings = $this->plugins->settings('publication-facts-label', $journal);
        $since = $settings->get('start_date');
        $competing = PublicationFactsPlugin::withCompetingInterests($publication) !== [];

        return [
            'reviewers' => $article->submission->reviewAssignments()->whereNotNull('date_completed')->distinct()->count('reviewer_id'),
            'statements' => [
                $this->statement('dataAvailability', 'data-availability', ! $publication->data_availability->isEmpty(), $journal->data_availability->isEnabled()),
                $this->statement('externalFunding', 'funding', $article->submission->funders()->exists(), $journal->funders->isEnabled()),
                [
                    ...$this->statement('competingInterests', 'competing-interests', $competing, $journal->require_author_competing_interests),
                    ...($competing ? ['url' => $publication->url().'#competing-interests'] : []),
                ],
            ],
            'acceptance' => $this->cache->remember(
                "publication-facts:$journal->id:{$since?->format('Ymd')}",
                now()->addHour(),
                fn () => new JournalFacts($journal, $since)->acceptance(),
            ),
            'days' => $article->submission->date_submitted === null || $publication->date_published === null
                ? null
                : JournalFacts::days($article->submission->date_submitted, $publication->date_published),
            'others' => $settings->get('other_journals'),
            'indexes' => $this->indexes($journal),
            'society' => ['name' => $settings->get('academic_society'), 'url' => $settings->get('academic_society_url')],
            'publisher' => ['name' => $journal->publisher_institution, 'url' => $journal->publisher_url],
            'editors' => route('context.about.masthead', $journal),
        ];
    }

    /**
     * Yes, no, or that the journal does not ask for it.
     *
     * @return array{label: string, answer: string, url: string|null}
     */
    private function statement(string $label, string $chapter, bool $isGiven, bool $isAskedFor): array
    {
        return match (true) {
            $isGiven => ['label' => $label, 'answer' => 'yes', 'url' => null],
            $isAskedFor => ['label' => $label, 'answer' => 'no', 'url' => null],
            default => ['label' => $label, 'answer' => 'notAvailable', 'url' => self::INFORMATION."#$chapter"],
        };
    }

    /** @return list<array{name: string, title: string, url: string}> */
    private function indexes(Journal $journal): array
    {
        $settings = $this->plugins->settings('publication-facts-label', $journal);
        $issn = rawurlencode((string) $journal->online_issn);
        $missing = $settings->get('missing_indexes');
        $index = fn (string $name, string $title, string $url) => ['name' => $name, 'title' => $title, 'url' => $url];

        return array_values(array_filter([
            ...array_map(
                fn (Index $one) => $settings->get($one->setting()) && $issn !== '' && ! in_array($one->value, $missing, true)
                    ? $index($one->abbreviation(), $one->title(), $one->page($issn))
                    : null,
                Index::cases(),
            ),
            $settings->get('include_scholar') && $issn !== '' ? $index('GS', 'Google Scholar', "https://scholar.google.com/scholar?hl=en&as_sdt=0%2C5&q=$issn&btnG=") : null,
            filled($settings->get('scopus_url')) ? $index('S', 'Scopus', $settings->get('scopus_url')) : null,
            filled($settings->get('wos_url')) ? $index('WS', 'Web of Science', $settings->get('wos_url')) : null,
        ]));
    }
}
