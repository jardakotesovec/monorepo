<?php

namespace App\Http\Resources\Publications;

use App\Http\Resources\Resource;
use App\Http\Resources\SubmissionFileResource;
use App\Models\Galley;
use App\Queries\SubmissionFileQuery;
use Illuminate\Http\Request;

/** @mixin Galley */
final class GalleyResource extends Resource
{
    /** @return array<array-key, mixed> to load before */
    public static function relations(): array
    {
        return ['doi', 'submissionFile' => fn ($files) => $files->with(SubmissionFileQuery::relations())->withCount('revisions')];
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'publicationId' => $this->publication_id,
            'label' => $this->label,
            'locale' => $this->locale,
            'urlPath' => $this->url_path,
            'remoteUrl' => $this->remote_url,
            'isApproved' => $this->is_approved,
            'doi' => $this->doi?->doi,
            ...$this->fields(),
            // Null as long as nothing was uploaded. Readers do not get it while there is a `remoteUrl`.
            'file' => $this->submissionFile ? new SubmissionFileResource($this->submissionFile) : null,
            // How many files it has had, the present one included.
            'revision' => $this->submissionFile?->revisions_count,
        ];
    }
}
