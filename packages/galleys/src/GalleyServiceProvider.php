<?php

namespace Pkp\Galleys;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Pkp\Core\Events\ErasingSubmissions;
use Pkp\Core\Events\PublicationDeleting;
use Pkp\Core\Events\SubmissionFileChanging;
use Pkp\Core\Providers\RouteServiceProvider;

/**
 * Galleys go with their version, and keep their files. The application names it in bootstrap/providers.php, the relations of Galley
 * in its definition, and routes/api.php in its own routes. The tables are in its migrations.
 */
final class GalleyServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Route::pattern('galley', RouteServiceProvider::ID);
        Event::listen(PublicationDeleting::class, DeleteGalleysOfVersion::class);
        Event::listen(ErasingSubmissions::class, EraseGalleys::class);
        Event::listen(SubmissionFileChanging::class, KeepGalleyFiles::class);
    }
}
