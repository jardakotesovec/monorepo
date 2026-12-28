<?php

namespace App\Publications;

use App\Enums\MetadataRequirement;
use App\Enums\SubmissionStatus;
use App\Enums\VersionStage;
use App\Events\CheckingPublication;
use App\Models\Contributor;
use App\Models\Publication;
use App\Models\Site;
use App\Models\User;
use App\Payments\Access;

/** What stands in the way of publishing a version. The one place that says it. */
final readonly class PublishingCheck
{
    public function __construct(private Access $payments) {}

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

        if ($submission->journal->plain_language_summary === MetadataRequirement::Required && blank($publication->plain_language_summary->in($locale))) {
            $problems->add("plainLanguageSummary.$locale", $this->missing('submission.plainLanguageSummary'));
        }

        if ($this->payments->isFeeDue($submission)) {
            $problems->add('publicationFee', __('editor.article.payment.publicationFeeNotPaid'));
        }

        if ($publication->version_stage === VersionStage::UnderReview && ! $submission->reviewRounds()->where('publication_id', $publication->id)->exists()) {
            $problems->add('reviewRoundIds', __('publication.required.pmurReview'));
        }

        if ($user->cannot('update', $publication)) {
            $this->checkDetails($publication, $problems);
        }

        $this->checkOrcids($publication, $warnings);
        CheckingPublication::dispatch($publication, $problems, $warnings);

        return ['problems' => $problems, 'warnings' => $warnings];
    }

    /** Nobody has said yet whether it appears in an issue. In a journal without issues there is nothing to say. */
    private function lacksIssueChoice(Publication $publication): bool
    {
        return $publication->issue_assignment === null && $publication->submission->journal->issues()->exists();
    }

    /** With the name of the field, because the message is shown far from it. */
    private function missing(string $label): string
    {
        return __('semicolon', ['label' => __($label)]).__('validator.required');
    }

    /** What the version is and where it appears has to be saved by somebody who may change it. */
    private function checkDetails(Publication $publication, ProblemList $problems): void
    {
        if ($publication->version_stage === null) {
            $problems->add('versionStage', __('publication.required.versionStage'));
        }

        if ($this->lacksIssueChoice($publication)) {
            $problems->add('issueAssignment', __('publication.required.issueAssignment'));
        }
    }

    private function checkOrcids(Publication $publication, ProblemList $warnings): void
    {
        if (! Site::current()->orcid_enabled && ! $publication->submission->journal->orcid_enabled) {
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
