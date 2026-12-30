<?php

use Illuminate\Support\Facades\Schedule;
use Pkp\Core\Actions\Publications\PublishDuePublications;

/* For applications in which a version can wait for a date. A journal does not take it: its articles wait for an issue. */

Schedule::call(fn (PublishDuePublications $publish) => $publish->handle())->name('publications:publish-due')
    ->hourly()
    ->withoutOverlapping();
