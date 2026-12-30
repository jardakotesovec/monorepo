<?php

namespace App\Http\Resources\Search;

use App\Payments\AccessDecision;
use Illuminate\Http\Request;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;
use Pkp\Galleys\Galley;

/**
 * An article that was found, with what everybody can know about it.
 *
 * @mixin Publication
 */
final class SearchResultResource extends Resource
{
    public function __construct(Publication $publication, private readonly AccessDecision $access)
    {
        parent::__construct($publication);
    }

    public function toArray(Request $request): array
    {
        $journal = $this->submission->context;

        return [
            'submissionId' => $this->submission_id,
            'publicationId' => $this->id,
            'urlPath' => $this->url_path,
            'title' => $this->title->all(),
            'subtitle' => $this->subtitle->all(),
            'prefix' => $this->prefix->all(),
            'abstract' => $this->abstract->all(),
            // Some sections do not name the authors in lists, e.g. for editorials, and single contributors can be left out.
            'authors' => $this->hide_author || $this->section?->hide_author
                ? []
                : $this->contributors->where('include_in_browse', true)->values()->map(fn (Contributor $contributor) => $contributor->name())->all(),
            'publicationDate' => $this->date_published?->toDateString(),
            'pages' => $this->pages,
            'journal' => ['path' => $journal->path, 'name' => $journal->name->all()],
            'section' => $this->section ? ['id' => $this->section->id, 'title' => $this->section->title->all()] : null,
            'issue' => $this->issue?->published ? ['id' => $this->issue->id, 'identification' => $this->issue->identification()] : null,
            'galleys' => $this->galleys->map(fn (Galley $galley) => [
                'id' => $galley->id,
                'label' => $galley->label,
                'locale' => $galley->locale,
                'urlPath' => $galley->url_path,
                // Who has no access learns on the page of the article how to get it.
                'remoteUrl' => $this->access->granted ? $galley->remote_url : null,
            ])->all(),
            'access' => $this->access->toArray(),
        ];
    }
}
