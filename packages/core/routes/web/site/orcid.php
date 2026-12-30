<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Site\OrcidController;

/*
| Included by ../site.php. The addresses are registered at ORCID and are
| in emails that were sent long ago. They work for authors who cannot read the
| journal yet as well.
*/

Route::controller(OrcidController::class)->withoutMiddleware('readers')->group(function () {
    Route::get('index/orcid/about', 'about')->name('site.orcid.about');
    Route::get('{context}/orcid/about', 'about')->name('context.orcid.about');

    Route::middleware('throttle:30,1')->group(function () {
        Route::get('{context}/orcid/verify', 'verify')->name('orcid.verify');
        Route::get('{context}/orcid/updateScope', 'updateScope')->name('orcid.updateScope');

        foreach (['index' => 'site.', '{context}' => 'context.'] as $prefix => $name) {
            Route::get("$prefix/orcid/connect", 'connect')->name("{$name}orcid.connect");
            Route::get("$prefix/orcid/authorizeOrcid", 'authorizeOrcid')->name("{$name}orcid.return");
        }
    });
});
