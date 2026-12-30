<?php

namespace App\Queries;

use App\Models\Issue;
use Illuminate\Support\Collection;
use Pkp\Core\Models\Section;

/** The table of contents of issues. An article is in an issue with one version, see Articles. */
final readonly class IssueContents
{
    public function __construct(private Articles $articles) {}

    /**
     * @param  bool  $scheduled  with the articles that wait for the issue to be published
     * @param  list<string>  $with  relations of the publications
     * @return Collection<int, IssueSection> sections without articles are left out
     */
    public function of(Issue $issue, bool $scheduled, array $with = []): Collection
    {
        $bySection = ($scheduled ? $this->articles->inIssues() : $this->articles->online())
            ->where('issue_id', $issue->id)
            ->with($with)
            ->orderBy('seq')
            ->orderBy('publication_id')
            ->get()
            ->each->setRelation('issue', $issue)
            ->groupBy('section_id');

        return $this->sections($issue, $bySection->keys()->all())
            ->map(fn (Section $section) => new IssueSection($section, $bySection[$section->id]->each->setRelation('section', $section)))
            ->values();
    }

    /**
     * As readers see it.
     *
     * @param  bool  $preview  of an issue that is not published
     * @return Collection<int, IssueSection>
     */
    public function forReaders(Issue $issue, bool $preview = false): Collection
    {
        return $this->of($issue, $preview, array_values(array_diff(Articles::SUMMARY, ['issue', 'section'])));
    }

    /**
     * In the order of the issue. Sections that came later than this order follow in that of the journal.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Section>
     */
    private function sections(Issue $issue, array $ids): Collection
    {
        $custom = $issue->customSectionOrder()->toBase()->pluck('custom_section_orders.seq', 'custom_section_orders.section_id');

        return Section::query()->whereKey($ids)->get()->sortBy([
            fn (Section $a, Section $b) => ($custom[$a->id] ?? PHP_INT_MAX) <=> ($custom[$b->id] ?? PHP_INT_MAX),
            ['seq', 'asc'],
            ['section_id', 'asc'],
        ]);
    }
}
