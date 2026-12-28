<?php

namespace Funding;

use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;
use App\Mail\Submissions\SubmissionMail;
use App\Mail\Variable;
use App\Models\Submission;

/** The texts can also use the variables of the submission and the journal. */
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
