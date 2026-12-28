<?php

namespace App\Http\Resources\Submissions;

use App\Http\Resources\Resource;
use App\Models\Submission;
use App\Queries\SubmissionQuery;
use App\Routing\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * A submission in a list. SubmissionQuery::prepare() loads what is needed.
 *
 * @mixin Submission
 */
final class SubmissionSummaryResource extends Resource
{
    protected array $abilities = ['view', 'update', 'delete', 'viewWorkflow'];

    public function toArray(Request $request): array
    {
        return [
            ...self::describe($this->resource),
            ...$this->can(),
        ];
    }

    /** What SubmissionResource says too. */
    public static function describe(Submission $submission): array
    {
        $publication = $submission->currentPublication;
        $showsAuthors = Gate::allows('viewAuthors', $submission);

        return [
            'id' => $submission->id,
            'locale' => $submission->locale,
            'stage' => self::enum($submission->stage_id),
            'status' => self::enum($submission->status),
            'isDraft' => $submission->isDraft(),
            'submittedAt' => $submission->date_submitted?->toIso8601String(),
            'lastActivityAt' => $submission->date_last_activity?->toIso8601String(),
            'title' => $publication?->fullTitle(),
            // Null if the user must not know who wrote it.
            'authorsShort' => $showsAuthors ? $publication?->authorsShort() : null,
            'section' => $publication?->section ? ['id' => $publication->section->id, 'title' => $publication->section->title] : null,
            'currentPublication' => $publication ? [
                'id' => $publication->id,
                'status' => self::enum($publication->status),
                'versionName' => $publication->versionName(),
                'publicationDate' => $showsAuthors ? $publication->date_published?->toDateString() : null,
                'url' => $showsAuthors && $publication->isPublished() ? Page::article($submission->journal, $publication) : null,
            ] : null,
            'reviewRound' => self::reviewRound($submission),
        ];
    }

    /** The last one, for authors and editors. */
    private static function reviewRound(Submission $submission): ?array
    {
        $round = $submission->currentReviewRound;

        return $round !== null && Gate::allows('view', $round->setRelation('submission', $submission)) ? [
            'id' => $round->id,
            'round' => $round->round,
            'status' => self::enum($round->status),
            'statusText' => $round->status ? __($round->status->label(forAuthor: Gate::denies('viewWorkflow', $submission))) : null,
        ] : null;
    }
}
