<?php

use App\Actions\Subscriptions\AnnounceOpenAccess;
use App\Actions\Subscriptions\SendExpiryReminders;
use Illuminate\Support\Facades\Schedule;
use Pkp\Core\Package;

/*
|--------------------------------------------------------------------------
| Recurring tasks
|--------------------------------------------------------------------------
|
| Run by cron (`* * * * * php artisan schedule:run`) or, on hosts without it,
| after a page was sent (Pkp\Core\Background\WebRunner). Times are in the time zone
| of the site.
|
*/

require Package::path('routes/console.php');
require Package::path('routes/console/payments.php');
require Package::path('routes/console/statistics.php');

Schedule::call(fn (SendExpiryReminders $send) => $send->handle())->name('subscriptions:remind')
    ->daily()
    ->withoutOverlapping()
    ->when(fn () => ! config('pkp.sandbox'));

Schedule::call(fn (AnnounceOpenAccess $announce) => $announce->handle())->name('issues:announce-open-access')
    ->daily()
    ->withoutOverlapping()
    ->when(fn () => ! config('pkp.sandbox'));
