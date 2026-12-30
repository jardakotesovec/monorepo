<?php

namespace Datacite;

use App\Identifiers\KindsOfJournals;
use App\Models\Issue;
use Pkp\Core\Dois\DoiDeposit;
use Pkp\Core\Dois\DoiInventory;
use Pkp\Core\Dois\DoiSettings;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Galleys\Galley;

/** Something with a DOI: a version of an article, one of its files, or an issue. */
final readonly class Item
{
    private const array OF_ARTICLES = [
        'funders', 'decisions', 'publications.issue.doi', 'publications.termRows', 'publications.dataCitations',
        'publications.contributors.affiliations', 'publications.contributors.roles',
        'publications.galleys.submissionFile.file', 'publications.galleys.submissionFile.genre',
    ];

    /**
     * @param  Publication|Issue  $published  for a file the version that it belongs to
     * @param  list<Publication>  $earlier  versions of the article with DOIs of their own
     */
    private function __construct(
        public Journal $journal,
        public Doi $doi,
        public Publication|Issue $published,
        public ?Galley $galley = null,
        public array $earlier = [],
    ) {}

    /** @return list<self> what the DOIs of a deposit stand for */
    public static function of(DoiDeposit $deposit): array
    {
        [$journal, $subject] = [$deposit->context, $deposit->subject];
        $isWanted = fn (?Doi $doi) => $doi !== null && $deposit->dois->contains('doi_id', $doi->doi_id);

        if ($subject instanceof Issue) {
            $subject->loadMissing(['doi', 'galleys.file']);

            return $isWanted($subject->doi) ? [new self($journal, $subject->doi, $subject)] : [];
        }

        if (! $subject instanceof Submission) {
            return [];
        }

        $items = [];
        $versions = new DoiInventory(new DoiSettings($journal))->versions($subject->setRelation('context', $journal)->loadMissing([...DoiInventory::relations(), ...self::OF_ARTICLES]));

        foreach ($versions as $position => $version) {
            $article = $version->publication->setRelation('submission', $subject);

            if ($isWanted($article->doi)) {
                $earlier = array_filter(array_column(array_slice($versions, $position + 1), 'publication'), fn (Publication $other) => $other->isPublished()
                    && $other->doi !== null && $other->doi_id !== $article->doi_id);
                $items[] = new self($journal, $article->doi, $article, earlier: array_values($earlier));
            }

            foreach ($article->galleys as $galley) {
                if ($isWanted($galley->doi)) {
                    $items[] = new self($journal, $galley->doi, $article, $galley);
                }
            }
        }

        return $items;
    }

    public function article(): ?Publication
    {
        return $this->published instanceof Publication ? $this->published : null;
    }

    public function issue(): ?Issue
    {
        return $this->published instanceof Issue ? $this->published : $this->published->issue;
    }

    /** Data and the like describe themselves. A full text is described by the article. */
    public function isSupplementary(): bool
    {
        return $this->galley?->isSupplementary() ?? false;
    }

    public function address(): string
    {
        return KindsOfJournals::address($this->galley ?? $this->published, $this->journal);
    }

    /** For the name of its file, e.g. "galley-12". */
    public function name(): string
    {
        return match (true) {
            $this->galley !== null => "galley-{$this->galley->id}",
            $this->published instanceof Issue => "issue-{$this->published->id}",
            default => "article-{$this->published->id}",
        };
    }
}
