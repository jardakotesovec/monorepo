<?php

namespace App\Http\Resources;

use App\Access\SubmissionPermission;
use App\Dois\DoiInventory;
use App\Dois\VersionDois;
use App\Models\Submission;
use App\Routing\Page;
use App\Support\CurrentJournal;
use Illuminate\Http\Request;

/** @mixin Submission */
final class SubmissionDoisResource extends Resource
{
    public function __construct(Submission $submission, private readonly DoiInventory $inventory)
    {
        parent::__construct($submission);
    }

    public function toArray(Request $request): array
    {
        $publication = $this->currentPublication;

        return [
            'id' => $this->id,
            'title' => $publication?->title->all() ?? [],
            // Managers can be reviewers, too.
            'authorsShort' => $request->user()->accessTo($this->resource)->has(SubmissionPermission::ViewAuthorIdentity) ? $publication?->authorsShort() : null,
            'status' => $this->enum($this->status),
            'stage' => $this->enum($this->stage_id),
            'versions' => array_map(fn (VersionDois $version) => [
                'publicationId' => $version->publication->id,
                'stage' => $this->enum($version->publication->version_stage),
                'major' => $version->publication->version_major,
                'minor' => $version->publication->version_minor,
                'name' => $version->publication->versionName(),
                'url' => Page::article(app(CurrentJournal::class)->get(), $version->publication),
                'publicationDate' => $version->publication->date_published?->toDateString(),
                'isPublished' => $version->publication->isPublished(),
                /** @var bool */
                'isCurrent' => $version->isCurrent,
                'dois' => DoiEntryResource::collection($version->entries),
            ], $this->inventory->versions($this->resource)),
        ];
    }
}
