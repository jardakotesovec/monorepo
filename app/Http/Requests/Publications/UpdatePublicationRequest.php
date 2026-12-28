<?php

namespace App\Http\Requests\Publications;

use App\Enums\IssueAssignment;
use App\Enums\MetadataRequirement;
use App\Enums\PublicationAccess;
use App\Enums\UpdateType;
use App\Enums\VersionStage;
use App\Events\CheckingMetadata;
use App\Fields\Field;
use App\Http\Requests\ApiRequest;
use App\Http\Requests\Concerns\TakesWebsiteFiles;
use App\Identifiers\PublicIdentifiers;
use App\Models\Category;
use App\Models\Contributor;
use App\Models\Issue;
use App\Models\Publication;
use App\Models\ReviewRound;
use App\Models\Section;
use App\Publications\ProblemList;
use App\Publications\TextRules;
use App\Rules\UnusedPublisherId;
use App\Rules\UrlPath;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * The metadata of a version. Authors do not know the properties that only the
 * editorial team sets. A draft can be incomplete, see SubmissionCheck.
 */
final class UpdatePublicationRequest extends ApiRequest
{
    use TakesWebsiteFiles;

    protected const array ATTRIBUTES = ['publicationDate' => 'date_published'];

    /** Fields that only the editorial team sets. */
    private const array MANAGED = [
        'summary_of_changes', 'copyright_holder', 'copyright_year', 'license_url', 'pages', 'hide_author', 'jats_public_visibility',
    ];

    public function rules(): array
    {
        $publication = $this->publication();
        $isManager = $this->isManager();
        $journal = $publication->submission->journal;

        return [
            ...$this->fieldRules(
                Publication::class,
                $publication->languages(),
                fn (Field $field) => $isManager || ! in_array($field->name, self::MANAGED, true),
            ),
            'publisherId' => ['nullable', 'string', 'max:255', new UnusedPublisherId(PublicIdentifiers::othersOf($publication, $journal))],
            'primaryContactId' => ['integer', Rule::exists(Contributor::class, 'author_id')->where('publication_id', $publication->id)],
            ...$isManager || $this->authorChoosesCategories() ? [
                'categoryIds' => ['array', 'list'],
                'categoryIds.*' => ['integer', 'distinct', Rule::exists(Category::class, 'category_id')->where('context_id', $journal->id)],
            ] : [],
            ...$isManager ? $this->placeRules($publication) : [],
            // What it is, together with its details: one step for the editor, and one line in the history.
            ...$this->user()->can('number', $publication) ? [
                'version' => ['array:versionStage,isMinor'],
                'version.versionStage' => ['required_with:version', $this->enumRule(VersionStage::class)],
                'version.isMinor' => ['boolean'],
            ] : [],
        ];
    }

    public function messages(): array
    {
        return ['issueId.exists' => __('publication.invalidIssue')];
    }

    /** @return list<\Closure> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $publication = $this->result();
            $this->checkIssue($publication, $validator);

            if (! $publication->submission->isDraft()) {
                $this->checkTexts($publication, $validator);
            }
        }];
    }

    public function changes(): array
    {
        $changes = parent::changes();

        if (array_key_exists('access', $changes)) {
            $changes['access_status'] = $this->enumCase(PublicationAccess::class, $changes['access']);
            unset($changes['access']);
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

        if (array_key_exists('issue_assignment', $changes)) {
            $changes['issue_assignment'] = $this->enumCase(IssueAssignment::class, $changes['issue_assignment']);
        }

        return $changes;
    }

    /** @return array<string, mixed> */
    private function placeRules(Publication $publication): array
    {
        $journalId = $publication->submission->context_id;

        return [
            'sectionId' => ['integer', Rule::exists(Section::class, 'section_id')->where('journal_id', $journalId)],
            'issueId' => ['nullable', 'integer', Rule::exists(Issue::class, 'issue_id')->where('journal_id', $journalId)],
            'issueAssignment' => ['nullable', $this->enumRule(IssueAssignment::class)],
            'publicationDate' => ['nullable', 'date_format:Y-m-d'],
            // UpdatePublication checks that no other article has it.
            'urlPath' => ['nullable', new UrlPath],
            'access' => ['filled', $this->enumRule(PublicationAccess::class)],
            'updateType' => ['filled', $this->enumRule(UpdateType::class)],
            'reviewRoundIds' => ['array', 'list'],
            'reviewRoundIds.*' => ['integer', 'distinct', Rule::exists(ReviewRound::class, 'review_round_id')->where('submission_id', $publication->submission_id)],
            ...$this->imageRules(['coverImage'], $publication->languages()),
        ];
    }

    private function checkIssue(Publication $publication, Validator $validator): void
    {
        $assignment = $this->enumCase(IssueAssignment::class, $this->input('issueAssignment'));

        if ($assignment === null) {
            return;
        }

        if ($publication->issue_id === null && $assignment !== IssueAssignment::NoIssue) {
            $validator->errors()->add('issueId', __('publication.required.issue'));
        } elseif ($publication->issue_id !== null && $assignment->needsPublishedIssue() !== (bool) $publication->issue->published) {
            $validator->errors()->add('issueId', __('publication.issueDoesNotFit'));
        }
    }

    /** What was sent has to be complete. Something else that is missing does not keep anybody from correcting this. */
    private function checkTexts(Publication $publication, Validator $validator): void
    {
        app(TextRules::class)->check($publication, $problems = new ProblemList);
        $submission = $publication->submission;

        // The only one of the metadata that a journal can require which stays required after the submission.
        if ($submission->journal->plain_language_summary === MetadataRequirement::Required && blank($publication->plain_language_summary->in($submission->locale))) {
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
    private function result(): Publication
    {
        $changes = array_diff_key($this->changes(), array_flip(['category_ids', 'review_round_ids', 'cover_image', 'version']));
        $publication = (clone $this->publication())->patch($changes);

        if ($publication->isDirty('issue_id')) {
            $publication->unsetRelation('issue');
        }

        return $publication->isDirty('section_id') ? $publication->unsetRelation('section') : $publication;
    }

    private function authorChoosesCategories(): bool
    {
        $submission = $this->publication()->submission;

        return $submission->isDraft() && $submission->journal->submit_with_categories;
    }

    private function isManager(): bool
    {
        return Gate::allows('manage', $this->publication());
    }

    private function publication(): Publication
    {
        return $this->route('publication');
    }
}
