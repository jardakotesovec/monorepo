<?php

namespace Crossref\Ojs;

use Crossref\Account;
use Crossref\Ojs\Jobs\FindCitingArticles;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Cache;
use Pkp\Core\Dois\RegistrationAgencies;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Xml\XmlDocument;

/**
 * What cites an article, as far as Crossref knows. Readers get the last
 * answer. If it is older than a day, a job asks for a new one.
 *
 * @phpstan-type Citing array{title: string, authors: string, source: list<string>, doi: string|null}
 */
final readonly class CitingArticles
{
    /** Crossref is not asked more often, also if it does not answer. */
    private const int PAUSE = 3600;

    public function __construct(private Submission $submission) {}

    /** @return list<Citing>|null null if the journal does not want it or nothing is known yet */
    public static function of(Submission $submission): ?array
    {
        $account = Account::of($submission->context);

        if (! ReaderServices::of($submission->context)->hasCitedBy || ! $account->canSignIn()
            || ! app(RegistrationAgencies::class)->of($submission->context) instanceof CrossrefAgency
            || self::dois($submission) === []) {
            return null;
        }

        return new self($submission)->known($account);
    }

    /** @return list<string> of the published versions */
    public static function dois(Submission $submission): array
    {
        return $submission->loadMissing('publications.doi')->publications
            ->filter(fn (Publication $version) => $version->isPublished())
            ->map(fn (Publication $version) => $version->doi?->doi)
            ->filter()->unique(fn (string $doi) => strtolower($doi))
            ->values()->all();
    }

    /** @param array<int, string> $answers of Crossref, for each DOI */
    public function keep(array $answers): void
    {
        $articles = collect($answers)->flatMap($this->read(...))
            // Somebody can cite several versions.
            ->unique(fn (array $article) => strtolower($article['doi'] ?? '') ?: mb_strtolower(implode('|', [$article['title'], $article['authors'], ...$article['source']])))
            ->values()->all();

        Cache::forever($this->key(), ['articles' => $articles, 'time' => now()->getTimestamp()]);
    }

    /** @return list<Citing>|null */
    private function known(Account $account): ?array
    {
        $known = Cache::get($this->key());

        if (($known['time'] ?? 0) < now()->subDay()->getTimestamp() && $account->canAsk() && Cache::add($this->key().':asked', true, self::PAUSE)) {
            FindCitingArticles::dispatch($this->submission->withoutRelations());
        }

        return $known['articles'] ?? null;
    }

    private function key(): string
    {
        return "crossref:cited-by:{$this->submission->id}";
    }

    /** @return list<Citing> */
    private function read(string $xml): array
    {
        $answer = XmlDocument::parse($xml);

        return $answer === null ? [] : array_map(
            fn (DOMElement $item) => $this->article($item, $answer),
            iterator_to_array($answer->query("//*[local-name() = 'forward_link']/*[substring(local-name(), string-length(local-name()) - 4) = '_cite']"), false),
        );
    }

    /** @return Citing */
    private function article(DOMElement $item, DOMXPath $xpath): array
    {
        $value = fn (string $name, ?DOMElement $of = null) => trim((string) $xpath->evaluate("string(*[local-name() = '$name'][1])", $of ?? $item));
        [$title, $source] = match ($item->localName) {
            'journal_cite' => ['article_title', 'journal_title'],
            'dissertation_cite', 'database_cite' => ['title', ''],
            default => ['volume_title', 'series_title'],
        };
        $authors = [];

        foreach ($xpath->query("*[local-name() = 'contributors']/*[local-name() = 'contributor']", $item) as $contributor) {
            /** @var DOMElement $contributor */
            $name = trim($value('surname', $contributor).' '.$value('given_name', $contributor));
            $contributor->getAttribute('first-author') === 'true' ? array_unshift($authors, $name) : $authors[] = $name;
        }

        foreach ($xpath->query("*[local-name() = 'contributors']/*[local-name() = 'organization']", $item) as $organization) {
            $authors[] = trim((string) $organization->textContent);
        }

        return [
            'title' => $value($title),
            'authors' => implode(', ', array_filter($authors)),
            'source' => array_values(array_filter([
                $source === '' ? '' : $value($source),
                $value('institution_name'),
                $value('year'),
                $this->place($value('volume'), $value('issue'), $value('first_page')),
            ])),
            'doi' => $value('doi') ?: null,
        ];
    }

    /** E.g. "vol 4(2), p17". Volumes are abbreviated in the language of the journal. */
    private function place(string $volume, string $issue, string $page): string
    {
        $text = fn (string $key, array $values) => __("plugins.generic.crossref.citedBy.citationSource.$key", $values, $this->submission->context->primary_locale);

        return implode(', ', array_filter([
            match (true) {
                $volume !== '' && $issue !== '' => $text('volumeWithIssue', ['volume' => $volume, 'issue' => $issue]),
                $volume !== '' => $text('volume', ['volume' => $volume]),
                $issue !== '' => $text('issueWithoutVolume', ['issue' => $issue]),
                default => null,
            },
            $page === '' ? null : $text('firstPage', ['page' => $page]),
        ]));
    }
}
