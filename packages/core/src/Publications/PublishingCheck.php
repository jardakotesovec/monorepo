<?php

namespace Pkp\Core\Publications;

use Illuminate\Validation\ValidationException;
use Pkp\Core\Enums\MetadataRequirement;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Events\CheckingPublication;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;

/** What stands in the way of publishing a version, in every application. One with more adds it to the same lists. */
final readonly class PublishingCheck
{
    /** @return array{problems: ProblemList, warnings: ProblemList} warnings do not prevent publishing */
    public function check(Publication $publication, User $user): array
    {
        $submission = $publication->submission;
        $locale = $submission->locale;
        [$problems, $warnings] = [new ProblemList, new ProblemList];

        if ($submission->status === SubmissionStatus::Declined) {
            $problems->add('status', __('publication.required.declined'));
        }

        if (blank($publication->title->in($locale))) {
            $problems->add("title.$locale", $this->missing('common.title'));
        }

        if ($submission->context->plain_language_summary === MetadataRequirement::Required && blank($publication->plain_language_summary->in($locale))) {
            $problems->add("plainLanguageSummary.$locale", $this->missing('submission.plainLanguageSummary'));
        }

        if ($publication->version_stage === VersionStage::UnderReview && ! $submission->reviewRounds()->where('publication_id', $publication->id)->exists()) {
            $problems->add('reviewRoundIds', __('publication.required.pmurReview'));
        }

        // Who can publish a version but not change it needs somebody else to say what it is.
        if ($publication->version_stage === null && $user->cannot('update', $publication)) {
            $problems->add('versionStage', __('publication.required.versionStage'));
        }

        $this->checkOrcids($publication, $warnings);
        CheckingPublication::dispatch($publication, $problems, $warnings);

        return ['problems' => $problems, 'warnings' => $warnings];
    }

    private function missing(string $label): string
    {
        return __('semicolon', ['label' => __($label)]).__('validator.required');
    }

    /** Refuses to publish it. What is in the wrong state is no problem but a conflict, which the action finds. */
    public function stop(Publication $publication, ProblemList $problems): void
    {
        if (! $problems->isEmpty() && ! $publication->status->isLocked() && ! $publication->submission->isDraft()) {
            throw ValidationException::withMessages($problems->all());
        }
    }

    private function checkOrcids(Publication $publication, ProblemList $warnings): void
    {
        if (! Site::current()->orcid_enabled && ! $publication->submission->context->orcid_enabled) {
            return;
        }

        $withOrcid = $publication->contributors->filter(fn (Contributor $contributor) => filled($contributor->orcid));

        [$verified, $others] = $withOrcid->partition(fn (Contributor $contributor) => $contributor->is_orcid_verified);

        if ($others->isNotEmpty()) {
            $warnings->add('contributors', __('orcid.verify.hasUnauthenticatedOrcid'));
        }

        if ($verified->duplicates('orcid')->isNotEmpty()) {
            $warnings->add('contributors', __('orcid.verify.duplicateOrcidAuthor'));
        }
    }
}
