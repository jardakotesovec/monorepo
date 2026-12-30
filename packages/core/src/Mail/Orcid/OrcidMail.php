<?php

namespace Pkp\Core\Mail\Orcid;

use Pkp\Core\Mail\Submissions\SubmissionMail;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Models\Submission;
use SensitiveParameter;

/** Asks somebody to connect the submission with their ORCID record. */
abstract class OrcidMail extends SubmissionMail
{
    /** @param string $url where the person signs in to ORCID */
    public function __construct(Submission $submission, #[SensitiveParameter] private readonly string $url)
    {
        parent::__construct($submission);
    }

    #[Variable('emailTemplate.variable.authorOrcidUrl', secret: true)]
    public function authorOrcidUrl(): string
    {
        return $this->url;
    }

    #[Variable('emailTemplate.variable.orcidAboutUrl')]
    public function orcidAboutUrl(): string
    {
        return $this->page('orcid/about');
    }
}
