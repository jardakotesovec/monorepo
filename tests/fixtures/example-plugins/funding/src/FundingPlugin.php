<?php

namespace Funding;

use App\Enums\Role;
use App\Events\CheckingMetadata;
use App\Events\CheckingPublication;
use App\Events\CheckingSubmission;
use App\Events\JatsComposing;
use App\Events\PublicationPublished;
use App\Events\SearchComposing;
use App\Extensions\Contracts\ArticleBlock;
use App\Extensions\Contracts\SubmissionFilter;
use App\Extensions\Contracts\SubmissionStep;
use App\Fields\Field;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Submission;
use App\Models\User;
use App\Plugins\Plugin;
use App\Publications\ProblemList;
use Illuminate\Support\Facades\Gate;

/**
 * Grants with the reports that funders want for them, and what the funders had to do with the research.
 *
 * The example of docs/refactor/plugins.md: it uses each part of the platform once.
 */
final class FundingPlugin extends Plugin
{
    public static function settings(): array
    {
        return [
            Field::boolean('role_required')->default(false)
                ->label('plugins.funding.settings.roleRequired'),
            Field::integer('remind_days_before')->default(14)->rules('required', 'min:0', 'max:365')
                ->label('plugins.funding.settings.remindDaysBefore')
                ->description('plugins.funding.settings.remindDaysBefore.description'),
        ];
    }

    public function boot(): void
    {
        $this->addFields(Publication::class, Field::string('funder_role')->localized()->rules('max:2000'));
        Submission::resolveRelationUsing('grants', Grant::of(...));

        // For `->can('confirmGrants', 'submission')` in routes/api.php.
        $this->grant(FundingPermission::ConfirmGrants, Role::Manager, Role::SectionEditor);
        Gate::define('confirmGrants', $this->mayConfirm(...));

        // Before a draft is submitted, before a version is published, and when somebody changes it in between.
        $this->listen(CheckingSubmission::class, fn (CheckingSubmission $event) => $this->checkRole($event->submission->currentPublication, $event->problems));
        $this->listen(CheckingPublication::class, fn (CheckingPublication $event) => $this->checkRole($event->publication, $event->problems));
        $this->listen(CheckingMetadata::class, fn (CheckingMetadata $event) => $this->checkRole($event->publication, $event->problems));
        $this->listen(PublicationPublished::class, ExpectReports::class);
        $this->listen(SearchComposing::class, fn (SearchComposing $event) => $event->add($event->article->getAttribute('funder_role')));
        $this->listen(JatsComposing::class, AddToJats::class);

        $this->extend(ArticleBlock::class, FundingBlock::class);
        $this->extend(SubmissionFilter::class, GrantFilter::class);
        $this->extend(SubmissionStep::class, FundingStep::class);
        $this->addMail(GrantReportDue::class);
        $this->addNotifications(FundingNotification::class);
        $this->commands([ListReports::class]);
        $this->repeat('reminders', 'daily', fn (Journal $journal) => $this->app->make(ReportReminders::class)->send($journal, $this->setting('remind_days_before')));
    }

    /** Not for a submission in which they are an author or a reviewer. */
    private function mayConfirm(User $user, Submission $submission): bool
    {
        $access = $user->accessTo($submission);

        return $access->has(FundingPermission::ConfirmGrants) && ! $access->hasStake;
    }

    /** The message is shown at the field, in the language of the submission. */
    private function checkRole(Publication $publication, ProblemList $problems): void
    {
        $locale = $publication->submission->locale;

        if ($this->setting('role_required') && blank($publication->getAttribute('funder_role')->in($locale))) {
            $problems->add("funderRole.$locale", __('plugins.funding.role.required'));
        }
    }
}
