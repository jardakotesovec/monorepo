<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Api\Statistics\CounterController;
use Pkp\Core\Http\Middleware\RecognizeUser;

/*
| COUNTER_SUSHI. Harvesters know these addresses from the standard. Included by
| routes/api.php inside contexts/{context}, outside the part for signed-in users.
*/

Route::middleware(['public', RecognizeUser::class, 'throttle:60,1'])->can('viewCounterReports', 'context')
    ->controller(CounterController::class)->prefix('sushi')->name('sushi.')->group(function () {
        Route::get('status', 'status')->name('status');
        Route::get('members', 'members')->name('members');
        Route::get('reports', 'reports')->name('reports');
        Route::get('reports/{reportType}', 'report')->name('report');
    });
