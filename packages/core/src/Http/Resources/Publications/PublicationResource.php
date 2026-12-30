<?php

namespace Pkp\Core\Http\Resources\Publications;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Pkp\Core\Fields\Field;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section;
use Pkp\Core\Publications\CoverImages;
use Pkp\Core\Publications\DefaultRights;
use Pkp\Core\Publications\MetadataFields;
use Pkp\Core\Publications\Release;
use Pkp\Core\Publications\TextRules;
use Pkp\Core\Routing\Page;

/**
 * One version with its metadata, as every application has it. One with more has a resource of its own, which puts this one
 * first. Load relations() before.
 *
 * Reviewers get only what is named in FOR_REVIEWERS. Whatever is added later
 * stays hidden from them until somebody decides that it cannot give away the
 * authors.
 *
 * @mixin Publication
 */
final class PublicationResource extends Resource
{
    private const array RELATIONS = ['section', 'categories', 'contributors', 'doi', 'submission.context', 'submission.reviewRounds'];

    private const array FOR_REVIEWERS = [
        'title', 'subtitle', 'prefix', 'abstract', 'plain_language_summary',
        'keywords', 'subjects', 'disciplines', 'coverage', 'type',
    ];

    /** @return list<string> what has to be loaded */
    public static function relations(): array
    {
        return [...self::RELATIONS, ...app(Release::class)->relations()];
    }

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
        $context = $this->submission->context;
        $page = Page::article($context, $this->resource);

        return [
            'sourcePublicationId' => $this->source_publication_id,
            'sectionId' => $this->getAttribute(Section::keyName()),
            'categoryIds' => $this->categories->map(fn (Category $category) => $category->id)->values(),
            /** @var list<int> */
            'reviewRoundIds' => $this->submission->reviewRounds->where('publication_id', $this->id)->pluck('review_round_id')->values(),
            'primaryContactId' => $this->primary_contact_id,
            'publicationDate' => $this->date_published?->toDateString(),
            'createdAt' => $this->created_at->toIso8601String(),
            'updatedAt' => $this->last_modified?->toIso8601String(),
            'urlPath' => $this->url_path,
            'updateType' => $this->enum($this->update_type),
            /** @var array<string, array{name: string, url: string|null, width: int|null, height: int|null, altText: string|null}> */
            'coverImage' => app(CoverImages::class)->describe($this->resource),
            'doi' => $this->doi?->doi,
            'url' => $this->resource->isPublished() ? $page : null,
            'previewUrl' => ! $this->resource->isPublished() && Gate::allows('preview', $this->resource) ? $page : null,
            // What the context sets if the version has no rights of its own when it is published.
            'defaultRights' => $this->defaultRights(),
            /** @var list<string> What a form needs to know. */
            'languages' => $this->resource->languages(),
            'requirements' => $this->requirements(),
        ];
    }

    /** @return array{copyrightHolder: array<string, string>, copyrightYear: int|null, licenseUrl: string|null} */
    public function defaultRights(): array
    {
        return $this->camel(app(DefaultRights::class)->of($this->resource));
    }

    /** @return array{abstract: bool, wordLimit: int|null, metadata: array<string, string>, publisherId: bool} */
    public function requirements(): array
    {
        $context = $this->submission->context;
        $texts = app(TextRules::class);

        return [
            'abstract' => $texts->needsAbstract($this->resource),
            'wordLimit' => $texts->wordLimit($this->resource),
            'metadata' => $this->camel(array_map($this->enum(...), new MetadataFields($context)->all())),
            'publisherId' => in_array('publication', $context->enable_publisher_id, true),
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
