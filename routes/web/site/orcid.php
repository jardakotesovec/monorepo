<?php

use App\Http\Controllers\Site\OrcidController;
use Illuminate\Support\Facades\Route;

/*
| Included by routes/web/site.php. The addresses are registered at ORCID and are
| in emails that were sent long ago. They work for authors who cannot read the
| journal yet as well.
*/

Route::controller(OrcidController::class)->withoutMiddleware('readers')->group(function () {
    Route::get('index/orcid/about', 'about')->name('site.orcid.about');
    Route::get('{journal}/orcid/about', 'about')->name('journal.orcid.about');

    Route::middleware('throttle:30,1')->group(function () {
        Route::get('{journal}/orcid/verify', 'verify')->name('orcid.verify');
        Route::get('{journal}/orcid/updateScope', 'updateScope')->name('orcid.updateScope');

        foreach (['index' => 'site.', '{journal}' => 'journal.'] as $prefix => $name) {
            Route::get("$prefix/orcid/connect", 'connect')->name("{$name}orcid.connect");
            Route::get("$prefix/orcid/authorizeOrcid", 'authorizeOrcid')->name("{$name}orcid.return");
        }
    });
});
