<?php

namespace Pkp\ReviewExport;

use Illuminate\Support\ServiceProvider;

/** The application names it in bootstrap/providers.php, and routes/api.php in its own routes. */
final class ReviewExportServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(dirname(__DIR__).'/resources/views', 'review-export');
    }
}
