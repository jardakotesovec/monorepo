<?php

namespace App\Http\Resources;

use App\Models\PublicationFormat;
use Illuminate\Http\Request;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;

/**
 * A book that was found, with what everybody can know about it.
 *
 * @mixin Publication
 */
final class SearchResultResource extends Resource
{
    public function toArray(Request $request): array
    {
        $press = $this->submission->context;

        return [
            'submissionId' => $this->submission_id,
            'publicationId' => $this->id,
            'urlPath' => $this->url_path,
            'title' => $this->title->all(),
            'subtitle' => $this->subtitle->all(),
            'prefix' => $this->prefix->all(),
            'abstract' => $this->abstract->all(),
            // Single contributors can be left out.
            'authors' => $this->hide_author
                ? []
                : $this->contributors->where('include_in_browse', true)->values()->map(fn (Contributor $contributor) => $contributor->name())->all(),
            'publicationDate' => $this->date_published?->toDateString(),
            'pages' => $this->pages,
            'press' => ['path' => $press->path, 'name' => $press->name->all()],
            'series' => $this->section ? ['id' => $this->section->id, 'title' => $this->section->name()->all(), 'path' => $this->section->getAttribute('path')] : null,
            'publicationFormats' => $this->publicationFormats->filter(fn (PublicationFormat $format) => $format->isOffered())->values()->map(fn (PublicationFormat $format) => [
                'id' => $format->id,
                'name' => $format->name->all(),
                'isPhysical' => $format->physical_format,
                'remoteUrl' => $format->remote_url,
            ])->all(),
        ];
    }
}
