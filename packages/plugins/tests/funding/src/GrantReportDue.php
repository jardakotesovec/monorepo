<?php

namespace Funding;

use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\Submissions\SubmissionMail;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Models\Submission;

/** The texts can also use the variables of the submission and the context. */
#[MailType(
    key: 'FUNDING_REPORT_DUE',
    name: 'plugins.funding.mail.reportDue.name',
    description: 'plugins.funding.mail.reportDue.description',
    groups: [MailGroup::Other],
    to: [Role::Author],
    subject: 'plugins.funding.mail.reportDue.subject',
    body: 'plugins.funding.mail.reportDue.body',
)]
final class GrantReportDue extends SubmissionMail
{
    public function __construct(Submission $submission, private readonly Grant $grant)
    {
        parent::__construct($submission);
    }

    #[Variable('plugins.funding.mail.reportDue.funder')]
    public function funder(): string
    {
        return $this->grant->funder;
    }

    #[Variable('plugins.funding.mail.reportDue.reportDue')]
    public function reportDue(): string
    {
        return (string) $this->longDate($this->grant->report_due_date);
    }
}
