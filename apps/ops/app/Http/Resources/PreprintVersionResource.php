<?php

namespace App\Http\Resources;

use App\Access\Posting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Pkp\Core\Http\Resources\Publications\PublicationResource;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\Publication;

/**
 * One version of a preprint: that of the core, and what the form of its galleys needs to know. Load
 * PublicationResource::relations() before.
 *
 * @mixin Publication
 */
final class PreprintVersionResource extends Resource
{
    public function toArray(Request $request): array
    {
        $version = new PublicationResource($this->resource);
        $data = $version->toArray($request);

        return [
            ...$data,
            // Of a draft, whether whoever submits it can post it without a moderator.
            'can' => [...$data['can'], 'postOnceSubmitted' => app(Posting::class)->canPost($request->user(), $this->resource)],
            ...Gate::allows('viewDetails', $this->resource) ? ['requirements' => [
                ...$version->requirements(),
                'galleyPublisherId' => in_array('galley', $this->submission->context->enable_publisher_id, true),
            ]] : [],
        ];
    }
}
