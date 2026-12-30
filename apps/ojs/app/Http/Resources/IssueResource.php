<?php

namespace App\Http\Resources;

use App\Identifiers\KindsOfJournals;
use App\Models\Issue;
use Illuminate\Http\Request;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Fields\Field;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Identifiers\PublicIdentifiers;
use Pkp\Core\Support\Localized;

/**
 * @mixin Issue
 *
 * @property-read int $article_count from IssueList
 */
final class IssueResource extends Resource
{
    protected array $abilities = ['update', 'delete'];

    public function toArray(Request $request): array
    {
        $journal = $this->context;
        $covers = $this->cover_image->all();
        array_walk($covers, fn (&$cover, string $locale) => $cover = app(PublicFiles::class)->describe($journal, $this->resource->cover($locale)));
        $can = $this->can()['can'];

        return [
            'id' => $this->id,
            'identification' => $this->resource->identification(),
            'volume' => $this->volume,
            'number' => $this->number,
            'year' => $this->year,
            ...$this->fields(fn (Field $field) => ! in_array($field->name, ['cover_image', 'cover_image_alt_text'], true)),
            'showVolume' => $this->show_volume,
            'showNumber' => $this->show_number,
            'showYear' => $this->show_year,
            'showTitle' => $this->show_title,
            'coverImage' => new Localized($covers),
            'urlPath' => $this->url_path,
            'isPublished' => $this->published,
            'publicationDate' => $this->date_published?->toDateString(),
            'notifiedAt' => $this->date_notified?->toIso8601String(),
            'updatedAt' => $this->last_modified?->toIso8601String(),
            'isCurrent' => $journal->getAttribute('current_issue_id') === $this->id,
            'access' => $this->enum($this->access_status),
            'openAccessDate' => $this->open_access_date?->toDateString(),
            'articleCount' => $this->article_count,
            'doi' => $this->doi?->doi,
            /** @var list<string> For its galleys. */
            'languages' => $journal->submissionLocales(),
            // What the journal keeps about its issues beside the DOI.
            'requirements' => [
                'publisherId' => in_array('issue', $journal->enable_publisher_id, true),
                'galleyPublisherId' => in_array('issueGalley', $journal->enable_publisher_id, true),
                'identifiers' => app(PublicIdentifiers::class)->for(KindsOfJournals::ISSUE, $journal) !== [],
            ],
            'can' => [
                ...$can,
                'publish' => $can['update'] && ! $this->published,
                'notifyReaders' => $can['update'] && $journal->publishing_mode !== PublishingMode::None,
                'unpublish' => $can['update'] && $this->published,
                // Otherwise all issues are free to read anyway.
                'setAccess' => $can['update'] && $journal->publishing_mode === PublishingMode::Subscription,
                'makeCurrent' => $can['update'] && $this->published && $journal->getAttribute('current_issue_id') !== $this->id,
            ],
        ];
    }
}
