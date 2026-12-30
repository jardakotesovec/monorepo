<?php

use Illuminate\Support\Facades\Schedule;
use Pkp\Core\Actions\Accounts\DeleteUnconfirmedAccounts;
use Pkp\Core\Actions\Review\SendReviewReminders;
use Pkp\Core\Actions\Submissions\SendEditorialReminders;
use Pkp\Core\Console\Commands\CheckForUpdates;
use Pkp\Core\Files\Uploads;
use Pkp\Core\Jobs\DepositAllDois;
use Pkp\Core\Jobs\UpdateRorOrganizations;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Invitation;
use Pkp\Core\Models\OaiResumptionToken;
use Pkp\Core\Models\ToolRun;
use Pkp\Core\Support\CacheFiles;

/* Recurring tasks of every application. Included by its routes/console.php, which says when they run. */

Schedule::command('queue:work --stop-when-empty --max-time=55 --tries=3 --backoff=5')
    ->everyMinute()
    ->withoutOverlapping(15)
    ->when(fn () => config('pkp.queue_in_schedule') && ! config('pkp.sandbox'));

Schedule::command('queue:prune-failed --hours='.config('pkp.keep_failed_jobs') * 24)
    ->daily()
    ->when(fn () => config('pkp.keep_failed_jobs') > 0);

Schedule::command('queue:prune-batches --hours=48 --unfinished=168 --cancelled=168')->daily();

// Those who registered and never opened the link in the mail.
Schedule::call(fn (DeleteUnconfirmedAccounts $delete) => $delete->handle())->name('accounts:delete-unconfirmed')
    ->daily()
    ->withoutOverlapping()
    ->when(fn () => config('pkp.delete_unvalidated_days') > 0);

// Reviewers who have not answered or not finished, as each context wants it.
Schedule::call(fn (SendReviewReminders $send) => $send->handle())->name('reviews:remind')
    ->daily()
    ->withoutOverlapping()
    ->when(fn () => ! config('pkp.sandbox'));

// Editors, about their submissions that wait for something.
Schedule::call(fn (SendEditorialReminders $send) => $send->handle())->name('submissions:remind-editors')
    ->monthlyOn(1)
    ->withoutOverlapping()
    ->when(fn () => ! config('pkp.sandbox'));

// What was published since yesterday, in contexts that want that.
Schedule::call(fn () => Context::query()->where('enabled', 1)->get()
    ->filter(fn (Context $context) => $context->enable_dois && $context->automatic_doi_deposit && filled($context->registration_agency))
    ->each(fn (Context $context) => DepositAllDois::dispatch($context->id)))->name('dois:deposit')
    ->daily()
    ->withoutOverlapping()
    ->when(fn () => ! config('pkp.sandbox'));

// Names and ids of research organisations, for affiliations and funders.
Schedule::job(new UpdateRorOrganizations)->monthlyOn(5, '03:00')
    ->when(fn () => ! config('pkp.sandbox'));

Schedule::call(fn (Uploads $uploads) => $uploads->prune())->name('uploads:prune')->daily()->withoutOverlapping();

Schedule::call(fn (CacheFiles $files) => $files->deleteExpired())->name('cache:delete-expired')
    ->daily()
    ->withoutOverlapping()
    ->when(fn () => config('cache.default') === 'file');

Schedule::command('sanctum:prune-expired --hours=24')->daily();

Schedule::command('auth:clear-resets')->daily();

Schedule::command(CheckForUpdates::class)
    ->daily()
    ->when(fn () => config('pkp.updates.check') && ! config('pkp.sandbox'));

// What has expired: prunable() in the models of the application, which Laravel finds if it has some, and in those of the core.
Schedule::command('model:prune')->daily()->withoutOverlapping()->when(fn () => is_dir(app_path('Models')));
Schedule::command('model:prune', ['--model' => [Invitation::class, OaiResumptionToken::class, ToolRun::class]])->daily()->withoutOverlapping();
