<?php

namespace App\Http\Resources;

use App\Enums\IssueAccess;
use App\Enums\PublicationAccess;
use App\Models\Issue;
use App\Queries\IssueSection;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;

/**
 * The table of contents of an issue, for the editors with everything that they can arrange.
 *
 * @mixin Issue
 */
final class IssueContentsResource extends Resource
{
    /** @param Collection<int, IssueSection> $sections */
    public function __construct(Issue $issue, private readonly Collection $sections, private readonly bool $hasCustomOrder, private readonly bool $forEditors)
    {
        parent::__construct($issue);
    }

    public function toArray(Request $request): array
    {
        $canUpdate = $request->user()->can('update', $this->resource);
        app(AccessResolver::class)->preload($request->user(), $this->sections->flatMap->articles->map->submission);

        return [
            'issueId' => $this->id,
            'hasCustomSectionOrder' => $this->hasCustomOrder,
            'sections' => $this->sections->map(fn (IssueSection $section) => [
                'sectionId' => $section->section->id,
                'title' => $section->section->title,
                'showTitle' => ! $section->section->hide_title,
                'articles' => $section->articles->map(fn (Publication $article) => $this->article($section, $article, $request->user()))->values(),
            ])->values(),
            'can' => [
                'update' => $canUpdate,
                // Otherwise all articles are free to read anyway.
                'setAccess' => $canUpdate
                    && $this->context->publishing_mode === PublishingMode::Subscription
                    && $this->access_status === IssueAccess::Subscription,
            ],
        ];
    }

    private function article(IssueSection $section, Publication $article, User $reader): array
    {
        // It can be under review again, or still.
        $isAnonymous = ! $article->isPublished() && $reader->accessTo($article->submission)->reviewsWith?->hidesAuthor();

        return [
            'submissionId' => $article->submission_id,
            'publicationId' => $article->id,
            'title' => $article->fullTitle(),
            'authorsShort' => ! $isAnonymous && ($this->forEditors || $section->showsAuthorsOf($article)) ? $article->authorsShort() : null,
            'pages' => $article->pages,
            'status' => $this->enum($article->status),
            'publicationDate' => $article->date_published?->toDateString(),
            'access' => $this->enum(PublicationAccess::of($article)),
        ];
    }
}
