<?php

namespace App\Providers;

use App\Oai\Formats\DublinCore;
use App\Oai\Formats\MarcXml;
use App\Oai\Formats\OaiMarc;
use App\Payments\Access;
use Illuminate\Support\ServiceProvider;
use Pkp\Core\Extensions\Contracts\OaiFormat;
use Pkp\Core\Extensions\Contracts\PaymentMethod;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Payments\ManualPayment;

/** Payments and OAI. */
final class BusinessServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Remembers what it loaded about a reader for as long as the request lasts.
        $this->app->scoped(Access::class);
    }

    public function boot(Extensions $extensions): void
    {
        $extensions->add(PaymentMethod::class, ManualPayment::class);
        $extensions->add(OaiFormat::class, DublinCore::class);
        $extensions->add(OaiFormat::class, MarcXml::class);
        $extensions->add(OaiFormat::class, OaiMarc::class);
    }
}
