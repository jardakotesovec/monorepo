<?php

namespace Pkp\Core\Http\Requests\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Enums\MetadataRequirement;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\UpdateType;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Events\CheckingMetadata;
use Pkp\Core\Fields\Field;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Section;
use Pkp\Core\Publications\ProblemList;
use Pkp\Core\Publications\Release;
use Pkp\Core\Publications\TextRules;
use Pkp\Core\Rules\UnusedPublisherId;
use Pkp\Core\Rules\UrlPath;

/**
 * The metadata of a version, as every application has it. Authors do not know the properties that only the editorial team
 * sets. A draft can be incomplete, see SubmissionCheck. A request with more adds its own rules and changes to these.
 *
 * @phpstan-require-extends ApiRequest
 */
trait WritesVersion
{
    use TakesWebsiteFiles;

    /** Fields that only the editorial team sets. */
    private const array MANAGED = [
        'summary_of_changes', 'copyright_holder', 'copyright_year', 'license_url', 'pages', 'hide_author', 'jats_public_visibility',
    ];

    /** @return array<string, mixed> */
    protected function versionRules(): array
    {
        $publication = $this->publication();
        $isManager = $this->isManager();
        $context = $publication->submission->context;

        return [
            ...$this->fieldRules(
                Publication::class,
                $publication->languages(),
                fn (Field $field) => $isManager || ! in_array($field->name, self::MANAGED, true),
            ),
            'publisherId' => ['nullable', 'string', 'max:255', new UnusedPublisherId($this->othersOf($publication))],
            'primaryContactId' => ['integer', Rule::exists(Contributor::class, 'author_id')->where('publication_id', $publication->id)],
            ...$isManager || $this->authorChoosesCategories() ? [
                'categoryIds' => ['array', 'list'],
                'categoryIds.*' => ['integer', 'distinct', Rule::exists(Category::class, 'category_id')->where('context_id', $context->id)],
            ] : [],
            ...$isManager ? $this->placeRules($publication) : [],
            // What it is, together with its details: one step for the editor, and one line in the history.
            ...$this->user()->can('number', $publication) ? [
                'version' => ['array:versionStage,isMinor'],
                'version.versionStage' => ['required_with:version', $this->enumRule(ApplicationDefinition::current()->versionStages())],
                'version.isMinor' => ['boolean'],
            ] : [],
        ];
    }

    /** For after(). */
    protected function checkVersion(Validator $validator): void
    {
        if ($validator->errors()->isEmpty() && ! $this->publication()->submission->isDraft()) {
            $this->checkTexts($this->result(), $validator);
        }
    }

    /** For after(), where versions wait for their date: without one they would wait for ever. */
    protected function checkDate(Validator $validator): void
    {
        if ($this->has('publicationDate') && $this->input('publicationDate') === null && $this->publication()->status === PublicationStatus::Scheduled) {
            $validator->errors()->add('publicationDate', __('publication.scheduled.needsDate'));
        }
    }

    /** @return array<string, mixed> as UpdatePublication takes them */
    protected function versionChanges(): array
    {
        $changes = parent::changes();

        if (array_key_exists('publication_date', $changes)) {
            $changes['date_published'] = $changes['publication_date'];
            unset($changes['publication_date']);
        }

        if (array_key_exists('update_type', $changes)) {
            $changes['update_type'] = $this->enumCase(UpdateType::class, $changes['update_type']);
        }

        if (isset($changes['version'])) {
            $changes['version'] = [
                'stage' => $this->enumCase(VersionStage::class, $changes['version']['versionStage']),
                'isMinor' => $this->boolean('version.isMinor', true),
            ];
        }

        if (array_key_exists('section_id', $changes)) {
            $changes[Section::keyName()] = $changes['section_id'];
            Section::keyName() === 'section_id' || $changes = Arr::except($changes, 'section_id');
        }

        return $changes;
    }

    /** @return array<string, list<mixed>> what only those who manage the version can set */
    private function placeRules(Publication $publication): array
    {
        return [
            'sectionId' => [
                ...Section::isRequired() ? [] : ['nullable'], 'integer',
                Rule::exists(Section::class, Section::keyName())->where(ApplicationDefinition::current()->section()->contextKey, $publication->submission->context_id),
            ],
            'publicationDate' => ['nullable', 'date_format:Y-m-d'],
            // UpdatePublication checks that no other article has it.
            'urlPath' => ['nullable', new UrlPath],
            'updateType' => ['filled', $this->enumRule(UpdateType::class)],
            'reviewRoundIds' => ['array', 'list'],
            'reviewRoundIds.*' => ['integer', 'distinct', Rule::exists(ReviewRound::class, 'review_round_id')->where('submission_id', $publication->submission_id)],
            ...$this->imageRules(['coverImage'], $publication->languages()),
        ];
    }

    /** What was sent has to be complete. Something else that is missing does not keep anybody from correcting this. */
    private function checkTexts(Publication $publication, Validator $validator): void
    {
        app(TextRules::class)->check($publication, $problems = new ProblemList);
        $submission = $publication->submission;

        // The only one of the metadata that a context can require which stays required after the submission.
        if ($submission->context->plain_language_summary === MetadataRequirement::Required && blank($publication->plain_language_summary->in($submission->locale))) {
            $problems->add("plainLanguageSummary.$submission->locale", __('validator.required'));
        }

        CheckingMetadata::dispatch($publication, $ofPlugins = new ProblemList);
        CheckingMetadata::dispatch($this->publication(), $before = new ProblemList);

        $errors = [
            ...Arr::where([...$problems->all(), ...$ofPlugins->all()], fn (array $messages, string $key) => $this->has(strtok($key, '.'))),
            // One choice can make another field necessary that was not sent.
            ...array_diff_key($ofPlugins->all(), $before->all()),
        ];

        foreach ($errors as $key => $messages) {
            $validator->errors()->add($key, $messages[0]);
        }
    }

    /** As it would be. */
    protected function result(): Publication
    {
        $changes = array_diff_key($this->changes(), array_flip(['category_ids', 'review_round_ids', 'cover_image', 'version']));
        $publication = (clone $this->publication())->patch($changes);

        // Loaded again where something else was chosen.
        array_map($publication->unsetRelation(...), ['section', ...app(Release::class)->relations()]);

        return $publication;
    }

    private function authorChoosesCategories(): bool
    {
        $submission = $this->publication()->submission;

        return $submission->isDraft() && $submission->context->submit_with_categories;
    }

    /** @return Builder<Publication> those of other submissions, which cannot have the same id */
    private function othersOf(Publication $publication): Builder
    {
        return Publication::query()->where('submission_id', '<>', $publication->submission_id)
            ->whereRelation('submission', 'context_id', $publication->submission->context_id);
    }

    protected function isManager(): bool
    {
        return Gate::allows('manage', $this->publication());
    }

    protected function publication(): Publication
    {
        return $this->route('publication');
    }
}
