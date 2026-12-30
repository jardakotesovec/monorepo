<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;
use Pkp\Galleys\Galley;

/**
 * A preprint that was found, with what everybody can know about it.
 *
 * @mixin Publication
 */
final class SearchResultResource extends Resource
{
    public function toArray(Request $request): array
    {
        $server = $this->submission->context;

        return [
            'submissionId' => $this->submission_id,
            'publicationId' => $this->id,
            'urlPath' => $this->url_path,
            'title' => $this->title->all(),
            'subtitle' => $this->subtitle->all(),
            'prefix' => $this->prefix->all(),
            'abstract' => $this->abstract->all(),
            // Some sections do not name the authors in lists, and single contributors can be left out.
            'authors' => $this->hide_author || $this->section?->hide_author
                ? []
                : $this->contributors->where('include_in_browse', true)->values()->map(fn (Contributor $contributor) => $contributor->name())->all(),
            'publicationDate' => $this->date_published?->toDateString(),
            'server' => ['path' => $server->path, 'name' => $server->name->all()],
            'section' => $this->section ? ['id' => $this->section->id, 'title' => $this->section->title->all()] : null,
            'galleys' => $this->galleys->filter(fn (Galley $galley) => $galley->isListed())->values()->map(fn (Galley $galley) => [
                'id' => $galley->id,
                'label' => $galley->label,
                'locale' => $galley->locale,
                'urlPath' => $galley->url_path,
                'remoteUrl' => $galley->remote_url,
            ])->all(),
        ];
    }
}
