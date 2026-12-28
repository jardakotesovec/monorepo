<?php

namespace Datacite;

use App\Dois\DoiAddress;
use App\Dois\DoiDeposit;
use App\Dois\DoiInventory;
use App\Dois\DoiSettings;
use App\Models\Doi;
use App\Models\Galley;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;

/** Something with a DOI: a version of an article, one of its files, or an issue. */
final readonly class Item
{
    private const array OF_ARTICLES = [
        ...DoiInventory::RELATIONS, 'funders', 'decisions', 'publications.issue.doi', 'publications.termRows', 'publications.dataCitations',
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
        [$journal, $subject] = [$deposit->journal, $deposit->subject];
        $isWanted = fn (?Doi $doi) => $doi !== null && $deposit->dois->contains('doi_id', $doi->doi_id);

        if ($subject instanceof Issue) {
            $subject->loadMissing(['doi', 'galleys.file']);

            return $isWanted($subject->doi) ? [new self($journal, $subject->doi, $subject)] : [];
        }

        $items = [];
        $versions = new DoiInventory(new DoiSettings($journal))->versions($subject->setRelation('journal', $journal)->loadMissing(self::OF_ARTICLES));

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
        $address = new DoiAddress($this->journal);

        return match (true) {
            $this->published instanceof Issue => $address->ofIssue($this->published),
            $this->galley !== null => $address->ofGalley($this->published, $this->galley),
            default => $address->ofArticle($this->published),
        };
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
