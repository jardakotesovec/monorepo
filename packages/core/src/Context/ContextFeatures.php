<?php

namespace Pkp\Core\Context;

use Pkp\Core\Actions\Publications\LookUpReferences;
use Pkp\Core\Dois\DoiSettings;
use Pkp\Core\Enums\MetadataRequirement;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Extensions\Contracts\PublicIdentifier;
use Pkp\Core\Identifiers\PublicIdentifiers;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Orcid\OrcidSettings;

/** What the context uses. The interface leaves out the rest. An application with further features binds a class of its own in its TopicServiceProvider. */
class ContextFeatures
{
    public function __construct(private readonly PublicIdentifiers $identifiers) {}

    /** @return array<string, bool> */
    public function of(Context $context): array
    {
        return [
            'submissions' => ! $context->disable_submissions,
            'announcements' => $context->enable_announcements,
            'comments' => $context->enable_public_comments,
            'bulkEmails' => in_array($context->id, Site::current()->enable_bulk_emails, true),
            // Whether the masthead lists who has a role with this mark. Reviewers have a choice of their own.
            'enrollmentMasthead' => $context->enable_enrollment_masthead,
            'enrollmentMastheadReviewers' => $context->enable_enrollment_masthead_reviewers,
            // Parts of a submission that have a page of their own in the workflow.
            'citations' => $context->citations !== MetadataRequirement::Off,
            // Whether references have more than their text, see `citationLookup`.
            'structuredCitations' => $context->citations_metadata_lookup,
            // Whether references are looked up in other services.
            'citationLookup' => LookUpReferences::isPossibleIn($context),
            'dataCitations' => $context->data_citations !== MetadataRequirement::Off,
            'dataAvailability' => $context->data_availability !== MetadataRequirement::Off,
            'funders' => $context->funders !== MetadataRequirement::Off,
            'fundingStatement' => $context->funding_statement !== MetadataRequirement::Off,
            'reviewerSuggestions' => $context->reviewer_suggestion_enabled && WorkflowStage::reviews() !== [],
            'orcid' => OrcidSettings::active($context) !== null,
            'dois' => $context->enable_dois && $context->enabled_doi_types !== [],
            // Public identifiers of works, or of what belongs to them, beside the DOI.
            'identifiers' => array_any($this->identifiers->all(), fn (PublicIdentifier $identifier) => array_diff($identifier->kinds($context), DoiSettings::typesBesideWorks()) !== []),
            // Institutions have usage statistics of their own.
            'institutions' => $context->hasInstitutionStatistics(),
            // Whether those who upload files are told how to take their names out of them.
            'anonymityGuidelines' => $context->show_ensuring_link,
        ];
    }
}
