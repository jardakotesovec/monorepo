<?php

namespace Funding;

use Illuminate\Support\Facades\Gate;
use Pkp\Core\Enums\Role;
use Pkp\Core\Events\CheckingMetadata;
use Pkp\Core\Events\CheckingPublication;
use Pkp\Core\Events\CheckingSubmission;
use Pkp\Core\Events\PublicationPublished;
use Pkp\Core\Events\SearchComposing;
use Pkp\Core\Extensions\Contracts\SubmissionFilter;
use Pkp\Core\Extensions\Contracts\SubmissionStep;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Plugins\Plugin;
use Pkp\Core\Publications\ProblemList;
use Pkp\Core\Queries\WorkPage;

/**
 * Grants with the reports that funders want for them, and what the funders had to do with the research.
 *
 * The example of docs/refactor/plugins.md: it uses each part of the platform once, and works in every application. What only one of them has
 * is in src/Ojs, see plugin.json.
 */
class FundingPlugin extends Plugin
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
        $this->listen(SearchComposing::class, fn (SearchComposing $event) => $event->add($event->work->getAttribute('funder_role')));

        $this->fill('work.sidebar', view: 'funding::grants', data: $this->shownWith(...));
        $this->extend(SubmissionFilter::class, GrantFilter::class);
        $this->extend(SubmissionStep::class, FundingStep::class);
        $this->addMail(GrantReportDue::class);
        $this->addNotifications(FundingNotification::class);
        $this->commands([ListReports::class]);
        $this->repeat('reminders', 'daily', fn (Context $context) => $this->app->make(ReportReminders::class)->send($context, $this->setting('remind_days_before')));
    }

    /** @return array<string, mixed>|null what readers see beside the work */
    private function shownWith(WorkPage $work): ?array
    {
        $role = $work->publication->getAttribute('funder_role')->best();
        $grants = Grant::of($work->submission)->orderBy('grant_id')->get();

        return blank($role) && $grants->isEmpty() ? null : ['role' => $role, 'grants' => $grants];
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
