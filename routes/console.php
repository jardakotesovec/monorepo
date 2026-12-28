<?php

use App\Actions\Accounts\DeleteUnconfirmedAccounts;
use App\Actions\Review\SendReviewReminders;
use App\Actions\Submissions\SendEditorialReminders;
use App\Actions\Subscriptions\AnnounceOpenAccess;
use App\Actions\Subscriptions\SendExpiryReminders;
use App\Files\Uploads;
use App\Jobs\DepositAllDois;
use App\Jobs\SendStatisticsReport;
use App\Jobs\UpdateGeoDatabase;
use App\Jobs\UpdateRorOrganizations;
use App\Models\Journal;
use App\Models\Site;
use App\Support\CacheFiles;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Recurring tasks
|--------------------------------------------------------------------------
|
| Run by cron (`* * * * * php artisan schedule:run`) or, on hosts without it,
| after a page was sent (App\Background\WebRunner). Times are in the time zone
| of the site.
|
*/

Schedule::command('queue:work --stop-when-empty --max-time=55 --tries=3 --backoff=5')
    ->everyMinute()
    ->withoutOverlapping(15)
    ->when(fn () => config('ojs.queue_in_schedule') && ! config('ojs.sandbox'));

Schedule::command('queue:prune-failed --hours='.config('ojs.keep_failed_jobs') * 24)
    ->daily()
    ->when(fn () => config('ojs.keep_failed_jobs') > 0);

Schedule::command('queue:prune-batches --hours=48 --unfinished=168 --cancelled=168')->daily();

// Those who registered and never opened the link in the mail.
Schedule::call(fn (DeleteUnconfirmedAccounts $delete) => $delete->handle())->name('accounts:delete-unconfirmed')
    ->daily()
    ->withoutOverlapping()
    ->when(fn () => config('ojs.delete_unvalidated_days') > 0);

// Reviewers who have not answered or not finished, as each journal wants it.
Schedule::call(fn (SendReviewReminders $send) => $send->handle())->name('reviews:remind')
    ->daily()
    ->withoutOverlapping()
    ->when(fn () => ! config('ojs.sandbox'));

// Editors, about their submissions that wait for something.
Schedule::call(fn (SendEditorialReminders $send) => $send->handle())->name('submissions:remind-editors')
    ->monthlyOn(1)
    ->withoutOverlapping()
    ->when(fn () => ! config('ojs.sandbox'));

// Expired invitations, OAI resumption tokens and requests for payments, see prunable() in the models.
Schedule::command('model:prune')->daily()->withoutOverlapping();

Schedule::call(fn (SendExpiryReminders $send) => $send->handle())->name('subscriptions:remind')
    ->daily()
    ->withoutOverlapping()
    ->when(fn () => ! config('ojs.sandbox'));

Schedule::call(fn (AnnounceOpenAccess $announce) => $announce->handle())->name('issues:announce-open-access')
    ->daily()
    ->withoutOverlapping()
    ->when(fn () => ! config('ojs.sandbox'));

// What was published since yesterday, in journals that want that.
Schedule::call(fn () => Journal::query()->where('enabled', 1)->get()
    ->filter(fn (Journal $journal) => $journal->enable_dois && $journal->automatic_doi_deposit && filled($journal->registration_agency))
    ->each(fn (Journal $journal) => DepositAllDois::dispatch($journal->id)))->name('dois:deposit')
    ->daily()
    ->withoutOverlapping()
    ->when(fn () => ! config('ojs.sandbox'));

// What readers have opened yesterday.
Schedule::command('ojs:usage:process')->dailyAt('00:30')->withoutOverlapping();

// What the editors did last month, in journals that want that.
Schedule::call(fn () => Journal::query()->where('enabled', 1)->get()
    ->filter(fn (Journal $journal) => $journal->editorial_stats_email)
    ->each(fn (Journal $journal) => SendStatisticsReport::dispatch($journal, now()->subMonthNoOverflow()->format('Y-m'))))->name('statistics:report')
    ->monthly()
    ->withoutOverlapping()
    ->when(fn () => ! config('ojs.sandbox'));

// Where they are. The database comes out at the start of a month.
Schedule::job(new UpdateGeoDatabase)->monthlyOn(3, '02:00')
    ->when(fn () => ! config('ojs.sandbox') && (Site::query()->first()->enable_geo_usage_stats ?? 'disabled') !== 'disabled');

// Names and ids of research organisations, for affiliations and funders.
Schedule::job(new UpdateRorOrganizations)->monthlyOn(5, '03:00')
    ->when(fn () => ! config('ojs.sandbox'));

Schedule::call(fn (Uploads $uploads) => $uploads->prune())->name('uploads:prune')->daily()->withoutOverlapping();

Schedule::call(fn (CacheFiles $files) => $files->deleteExpired())->name('cache:delete-expired')
    ->daily()
    ->withoutOverlapping()
    ->when(fn () => config('cache.default') === 'file');

Schedule::command('sanctum:prune-expired --hours=24')->daily();

Schedule::command('auth:clear-resets')->daily();

Schedule::command('ojs:updates:check')
    ->daily()
    ->when(fn () => config('ojs.updates.check') && ! config('ojs.sandbox'));
