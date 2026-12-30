<?php

namespace Pkp\Core\Enums;

use Pkp\Core\Models\Context;
use Pkp\Core\Support\Localized;

/**
 * What an author goes through before submitting, in order. Plugins add theirs as a SubmissionStep, see WizardSteps. A
 * draft keeps the furthest one in submission_progress.
 */
enum WizardStep: string
{
    case Files = 'files';
    case Details = 'details';
    case Contributors = 'contributors';
    case Editors = 'editors';
    case ReviewerSuggestions = 'reviewerSuggestions';
    case Review = 'review';

    public function isUsedBy(Context $context): bool
    {
        return $this !== self::ReviewerSuggestions || $context->reviewer_suggestion_enabled;
    }

    public function label(): string
    {
        return __(match ($this) {
            self::Files => 'submission.upload.uploadFiles',
            self::Details => 'common.details',
            self::Contributors => 'publication.contributors',
            self::Editors => 'submission.forTheEditors',
            self::ReviewerSuggestions => 'submission.reviewerSuggestions',
            self::Review => 'submission.review',
        });
    }

    /** What the context has to say about it. */
    public function help(Context $context): Localized
    {
        return match ($this) {
            self::Files => $context->upload_files_help,
            self::Details => $context->details_help,
            self::Contributors => $context->contributors_help,
            self::Editors => $context->for_the_editors_help,
            self::ReviewerSuggestions => $context->reviewer_suggestions_help,
            self::Review => $context->review_help,
        };
    }

    /** The step in which a property is filled in. */
    public static function of(string $property): self
    {
        return match ($property) {
            'files' => self::Files,
            'contributors' => self::Contributors,
            'subjects', 'disciplines', 'supportingAgencies', 'coverage', 'rights', 'source', 'type',
            'publisherId', 'articleNumber', 'categoryIds', 'commentsForTheEditors' => self::Editors,
            'reviewerSuggestions' => self::ReviewerSuggestions,
            'copyrightAgreed', 'sectionId' => self::Review,
            default => self::Details,
        };
    }
}
