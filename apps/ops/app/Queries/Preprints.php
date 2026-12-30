<?php

namespace App\Queries;

use App\Enums\UsageType;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context as Server;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\SubmissionMetric;
use Pkp\Core\Queries\WorkPage;
use Pkp\Core\Queries\Works;

/** Preprints as readers find them: each once, with its current version. */
final readonly class Preprints
{
    private const array PAGE = [
        'section', 'categories.parent', 'termRows', 'citations', 'dataCitations', 'doi',
        'contributors.affiliations', 'contributors.roles', 'contributors.creditRoles',
        'galleys.submissionFile.genre', 'galleys.submissionFile.file',
    ];

    public function __construct(private Works $works) {}

    /** @return Builder<Publication> the newest first */
    public function latest(Server $server): Builder
    {
        return $this->works->latest($server)->with($this->summary());
    }

    /** @return Builder<Publication> the newest first */
    public function inSection(Section $section): Builder
    {
        return $this->works->latest($section->context)->where('section_id', $section->id)->with($this->summary());
    }

    /** @return Builder<Publication> in the order that the editors chose for this category */
    public function inCategory(Category $category): Builder
    {
        return $this->works->ordered($this->works->inCategory($category), $category->sort_option)->with($this->summary());
    }

    /** All that the page of this version shows. */
    public function page(Publication $publication): WorkPage
    {
        return $this->works->page($publication, self::PAGE);
    }

    /**
     * The relations that lists of preprints show. The submission has its `versions_count` and `downloads`, which count what
     * comes with a preprint as well, unlike the chart on its page.
     *
     * @return array<int|string, string|Closure>
     */
    public function summary(): array
    {
        return [
            'submission' => fn (BelongsTo $submissions) => $submissions
                ->withCount(['publications as versions_count' => fn (Builder $versions) => $versions->where('status', PublicationStatus::Published)])
                ->addSelect(['downloads' => SubmissionMetric::query()->selectRaw('sum(metric)')
                    ->whereColumn('submission_id', 'submissions.submission_id')->whereIn('assoc_type', [UsageType::Galley, UsageType::SupplementaryFile])]),
            'submission.context', 'section', 'contributors.roles', 'termRows', 'doi',
            'galleys.submissionFile.genre', 'galleys.submissionFile.file',
        ];
    }
}
