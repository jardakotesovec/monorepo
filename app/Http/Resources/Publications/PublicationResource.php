<?php

namespace App\Http\Resources\Publications;

use App\Enums\PublishingMode;
use App\Fields\Field;
use App\Http\Resources\Resource;
use App\Models\Category;
use App\Models\Publication;
use App\Publications\CoverImages;
use App\Publications\DefaultRights;
use App\Publications\MetadataFields;
use App\Publications\TextRules;
use App\Routing\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * One version with its metadata. Load Publication relations in RELATIONS before.
 *
 * Reviewers get only what is named in FOR_REVIEWERS. Whatever is added later
 * stays hidden from them until somebody decides that it cannot give away the
 * authors.
 *
 * @mixin Publication
 */
final class PublicationResource extends Resource
{
    public const array RELATIONS = ['section', 'issue', 'categories', 'contributors', 'doi', 'submission.journal', 'submission.reviewRounds'];

    private const array FOR_REVIEWERS = [
        'title', 'subtitle', 'prefix', 'abstract', 'plain_language_summary',
        'keywords', 'subjects', 'disciplines', 'coverage', 'type',
    ];

    protected array $abilities = ['update', 'manage', 'manageFullText', 'number', 'publish', 'delete', 'manageGalleys', 'preview', 'viewAuthors', 'viewDetails'];

    public function toArray(Request $request): array
    {
        $isComplete = Gate::allows('viewDetails', $this->resource);

        return [
            'id' => $this->id,
            'submissionId' => $this->submission_id,
            'locale' => $this->submission->locale,
            'status' => $this->enum($this->status),
            'versionStage' => $this->enum($this->version_stage),
            'versionMajor' => $this->version_major,
            'versionMinor' => $this->version_minor,
            'versionName' => $this->versionName(),
            'fullTitle' => $this->fullTitle(),
            ...$this->fields($isComplete ? null : fn (Field $field) => in_array($field->name, self::FOR_REVIEWERS, true)),
            ...$isComplete ? $this->details() : [],
            ...$this->can(),
        ];
    }

    private function details(): array
    {
        $journal = $this->submission->journal;
        $metadata = new MetadataFields($journal);
        $texts = app(TextRules::class);
        $page = Page::article($journal, $this->resource);

        return [
            'sourcePublicationId' => $this->source_publication_id,
            'sectionId' => $this->section_id,
            'issueId' => $this->issue_id,
            'issueAssignment' => $this->enum($this->issueAssignment()),
            'categoryIds' => $this->categories->map(fn (Category $category) => $category->id)->values(),
            /** @var list<int> */
            'reviewRoundIds' => $this->submission->reviewRounds->where('publication_id', $this->id)->pluck('review_round_id')->values(),
            'primaryContactId' => $this->primary_contact_id,
            'publicationDate' => $this->date_published?->toDateString(),
            'createdAt' => $this->created_at->toIso8601String(),
            'updatedAt' => $this->last_modified?->toIso8601String(),
            'urlPath' => $this->url_path,
            'access' => $this->enum($this->access_status),
            'updateType' => $this->enum($this->update_type),
            /** @var array<string, array{name: string, url: string|null, width: int|null, height: int|null, altText: string|null}> */
            'coverImage' => app(CoverImages::class)->describe($this->resource),
            'doi' => $this->doi?->doi,
            'url' => $this->resource->isPublished() ? $page : null,
            'previewUrl' => ! $this->resource->isPublished() && Gate::allows('preview', $this->resource) ? $page : null,
            // What the journal sets if the version has no rights of its own when it is published.
            'defaultRights' => [
                ...$this->camel(app(DefaultRights::class)->of($this->resource)),
                // Where the year comes from: issue or submission
                'copyrightYearBasis' => $journal->copyright_year_basis,
            ],
            /** @var list<string> What a form needs to know. */
            'languages' => $this->resource->languages(),
            'requirements' => [
                'abstract' => $texts->needsAbstract($this->resource),
                'wordLimit' => $texts->wordLimit($this->resource),
                'metadata' => $this->camel(array_map($this->enum(...), $metadata->all())),
                'publisherId' => in_array('publication', $journal->enable_publisher_id, true),
                'galleyPublisherId' => in_array('galley', $journal->enable_publisher_id, true),
                'articleNumber' => $journal->enable_article_number,
                // Whether the article can be open although the journal, or its issue, is not.
                'access' => $journal->publishing_mode === PublishingMode::Subscription,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function camel(array $values): array
    {
        return collect($values)->mapWithKeys(fn (mixed $value, string $name) => [Str::camel($name) => $value])->all();
    }
}
