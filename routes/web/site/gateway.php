<?php

use App\Enums\PreservationNetwork;
use App\Http\Controllers\Site\ManifestController;
use Illuminate\Support\Facades\Route;

/* For the programs of preservation networks. Included by routes/web/site.php. */

Route::controller(ManifestController::class)->whereIn('network', PreservationNetwork::cases())->group(function () {
    Route::get('index/gateway/{network}', 'site')->name('site.manifest');
    Route::get('{journal}/gateway/{network}', 'journal')->name('journal.manifest');
});
