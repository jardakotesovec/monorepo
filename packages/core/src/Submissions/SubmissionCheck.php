<?php

namespace Pkp\Core\Submissions;

use Illuminate\Support\Str;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Enums\ContributorType;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\MetadataRequirement;
use Pkp\Core\Enums\WizardStep;
use Pkp\Core\Events\CheckingSubmission;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Models\Affiliation;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Genre;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Publications\MetadataFields;
use Pkp\Core\Publications\ProblemList;
use Pkp\Core\Publications\TextRules;

/** The one place that says what a draft still needs before it can be submitted. */
final readonly class SubmissionCheck
{
    public function __construct(private TextRules $texts, private ApplicationDefinition $application) {}

    public function problems(Submission $submission, User $user): ProblemList
    {
        $problems = new ProblemList;
        $publication = $submission->currentPublication()
            ->with(['section', 'contributors.affiliations', 'citations', 'dataCitations'])
            ->firstOrFail()
            ->setRelation('submission', $submission);

        if (! $this->isSectionOpen($publication, new StartOptions($submission->context, $user))) {
            $problems->add('sectionId', __('submission.wizard.sectionClosed.message', [
                'contextName' => (string) $submission->context->name,
                'section' => (string) $publication->section?->name(),
                'email' => $submission->context->contact_email,
                'name' => $submission->context->contact_name,
            ]));
        }

        $this->checkFiles($submission, $problems);
        $this->texts->check($publication, $problems);
        $this->checkMetadata($submission, $publication, $problems);
        $this->checkContributors($submission, $publication, $problems);
        CheckingSubmission::dispatch($submission, $problems);

        return $problems;
    }

    private function isSectionOpen(Publication $publication, StartOptions $options): bool
    {
        return $publication->section === null ? ! Section::isRequired() : $options->sections()->contains($publication->section);
    }

    private function checkFiles(Submission $submission, ProblemList $problems): void
    {
        if (! in_array(WizardStep::Files, $this->application->wizardSteps(), true)) {
            return;
        }

        $missing = $submission->context->genres()->enabled()->where('required', 1)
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
        foreach (new MetadataFields($submission->context)->all() as $name => $requirement) {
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
