<?php

namespace Pkp\Core\Mail\News;

use Carbon\CarbonInterface;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\Concerns\Unsubscribable;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Models\Context;

/** The monthly report for editors. */
#[MailType(
    key: 'STATISTICS_REPORT_NOTIFICATION',
    name: 'mailable.statisticsReportNotify.name',
    description: 'mailable.statisticsReportNotify.description',
    to: [Role::SectionEditor],
)]
final class StatisticsReport extends TemplateMail
{
    use Unsubscribable;

    /** The numbers are those of the month, apart from $total. */
    public function __construct(
        Context $context,
        private readonly CarbonInterface $reportedMonth,
        private readonly int $received,
        private readonly int $accepted,
        private readonly int $declined,
        private readonly int $skipped,
        private readonly int $total,
    ) {
        parent::__construct($context);
    }

    public static function isEnabledIn(Context $context): bool
    {
        return $context->editorial_stats_email;
    }

    #[Variable('emailTemplate.variable.statisticsReportNotify.newSubmissions')]
    public function newSubmissions(): string
    {
        return (string) $this->received;
    }

    #[Variable('emailTemplate.variable.statisticsReportNotify.declinedSubmissions')]
    public function declinedSubmissions(): string
    {
        return (string) $this->declined;
    }

    #[Variable('emailTemplate.variable.statisticsReportNotify.acceptedSubmissions')]
    public function acceptedSubmissions(): string
    {
        return (string) $this->accepted;
    }

    #[Variable('emailTemplate.variable.statisticsReportNotify.otherSubmissions')]
    public function skippedSubmissions(): string
    {
        return (string) $this->skipped;
    }

    #[Variable('emailTemplate.variable.statisticsReportNotify.totalSubmissions')]
    public function totalSubmissions(): string
    {
        return (string) $this->total;
    }

    #[Variable('emailTemplate.variable.statisticsReportNotify.month')]
    public function month(): string
    {
        return $this->reportedMonth->translatedFormat('F');
    }

    #[Variable('emailTemplate.variable.statisticsReportNotify.year')]
    public function year(): string
    {
        return $this->reportedMonth->format('Y');
    }

    #[Variable('emailTemplate.variable.statisticsReportNotify.editorialStatsLink')]
    public function editorialStatsLink(): string
    {
        return $this->page('stats/editorial');
    }

    #[Variable('emailTemplate.variable.statisticsReportNotify.publicationStatsLink')]
    public function publicationStatsLink(): string
    {
        return $this->page('stats/publications');
    }
}
