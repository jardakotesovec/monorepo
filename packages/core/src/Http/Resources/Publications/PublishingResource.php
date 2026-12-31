<?php

namespace Pkp\Core\Http\Resources\Publications;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\Publication;
use Pkp\Core\Publications\ProblemList;
use Pkp\Core\Publications\VersionNumbers;

/**
 * Everything for the window in which a version is published, as every application has it. The same loaded relations as
 * PublicationResource.
 *
 * @mixin Publication
 */
final class PublishingResource extends Resource
{
    /** @param string $message what an editor is told if there are no problems */
    public function __construct(
        Publication $publication,
        private readonly ProblemList $problems,
        private readonly ProblemList $warnings,
        private readonly string $message,
    ) {
        parent::__construct($publication);
    }

    public function toArray(Request $request): array
    {
        return [
            'publicationId' => $this->id,
            'status' => $this->enum($this->status),
            // What would happen now: `published`, or in some applications `scheduled`.
            'outcome' => 'published',
            'message' => $this->problems->isEmpty() ? $this->message : __('publication.publish.requirements'),
            // Whether an editor should look at them first. Without details the version gets the next number of its last stage.
            'needsDetails' => $this->version_stage === null || $this->date_published !== null,
            // What it is called then, if nobody says it before.
            'versionNameToCome' => app(VersionNumbers::class)->nameToCome($this->resource, $this->submission),
            'problems' => $this->problems->describe(),
            'warnings' => $this->warnings->describe(),
            'versions' => $this->versions(),
            'can' => [
                'publish' => Gate::allows('publish', $this->resource)
                    && $this->problems->isEmpty()
                    && ! $this->submission->isDraft()
                    && ! $this->status->isLocked(),
                'unpublish' => Gate::allows('publish', $this->resource) && $this->status->isLocked(),
            ],
        ];
    }

    /** @return list<array<string, mixed>> the numbers this version could get */
    private function versions(): array
    {
        return app(VersionNumbers::class)->choices($this->submission, except: $this->resource);
    }
}
