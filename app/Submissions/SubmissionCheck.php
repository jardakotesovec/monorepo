<?php

namespace App\Submissions;

use App\Enums\ContributorType;
use App\Enums\FileStage;
use App\Enums\MetadataRequirement;
use App\Events\CheckingSubmission;
use App\Localization\Languages;
use App\Models\Affiliation;
use App\Models\Contributor;
use App\Models\Genre;
use App\Models\Publication;
use App\Models\Submission;
use App\Models\User;
use App\Publications\MetadataFields;
use App\Publications\ProblemList;
use App\Publications\TextRules;
use Illuminate\Support\Str;

/** The one place that says what a draft still needs before it can be submitted. */
final readonly class SubmissionCheck
{
    public function __construct(private TextRules $texts) {}

    public function problems(Submission $submission, User $user): ProblemList
    {
        $problems = new ProblemList;
        $publication = $submission->currentPublication()
            ->with(['section', 'contributors.affiliations', 'citations', 'dataCitations'])
            ->firstOrFail()
            ->setRelation('submission', $submission);

        if (! new StartOptions($submission->journal, $user)->sections()->contains('section_id', $publication->section_id)) {
            $problems->add('sectionId', __('submission.wizard.sectionClosed.message', [
                'contextName' => (string) $submission->journal->name,
                'section' => (string) $publication->section?->title,
                'email' => $submission->journal->contact_email,
                'name' => $submission->journal->contact_name,
            ]));
        }

        $this->checkFiles($submission, $problems);
        $this->texts->check($publication, $problems);
        $this->checkMetadata($submission, $publication, $problems);
        $this->checkContributors($submission, $publication, $problems);
        CheckingSubmission::dispatch($submission, $problems);

        return $problems;
    }

    private function checkFiles(Submission $submission, ProblemList $problems): void
    {
        $missing = $submission->journal->genres()->enabled()->where('required', 1)
            ->whereDoesntHave('submissionFiles', fn ($files) => $files
                ->where('submission_id', $submission->id)
                ->where('file_stage', FileStage::Submission))
            ->get()
            ->map(fn (Genre $genre) => (string) $genre->name);

        if ($missing->isNotEmpty()) {
            $problems->add('files', $missing->count() === 1
                ? __('submission.files.required.genre', ['genre' => $missing->first()])
                : __('submission.files.required.genres', ['genres' => $missing->implode(__('common.commaListSeparator'))]));
        }
    }

    private function checkMetadata(Submission $submission, Publication $publication, ProblemList $problems): void
    {
        foreach (new MetadataFields($submission->journal)->all() as $name => $requirement) {
            if ($requirement !== MetadataRequirement::Required) {
                continue;
            }

            $isLocalized = Publication::field($name)->localized ?? false;
            $isMissing = match (true) {
                $name === 'funders' => ! $submission->funders()->exists(),
                $isLocalized => blank($publication->getAttribute($name)->in($submission->locale)),
                default => $publication->getRelation(Str::camel($name))->isEmpty(),
            };

            if ($isMissing) {
                $problems->add(
                    Str::camel($name).($isLocalized ? ".$submission->locale" : ''),
                    $name === 'funders' ? __('submission.funders.required') : __('validator.required'),
                );
            }
        }
    }

    /** Everybody needs a name in the language of the submission. */
    private function checkContributors(Submission $submission, Publication $publication, ProblemList $problems): void
    {
        $locale = $submission->locale;
        $language = ['language' => Languages::name($locale)];
        $lacksName = fn (ContributorType $type, string $field) => $publication->contributors->contains(
            fn (Contributor $contributor) => $contributor->contributor_type === $type && blank($contributor->getAttribute($field)->in($locale)),
        );

        if ($lacksName(ContributorType::Person, 'given_name')) {
            $problems->add('contributors', __('submission.wizard.missingContributorLanguage', $language));
        }

        if ($lacksName(ContributorType::Organization, 'organization_name')) {
            $problems->add('contributors', __('submission.wizard.missingContributorLanguageOrganization', $language));
        }

        $lacksAffiliation = $publication->contributors
            ->flatMap(fn (Contributor $contributor) => $contributor->affiliations)
            ->contains(fn (Affiliation $affiliation) => blank($affiliation->ror) && blank($affiliation->name->in($locale)));

        if ($lacksAffiliation) {
            $problems->add('contributors', __('submission.wizard.missingContributorAffiliationLanguage', $language));
        }
    }
}
