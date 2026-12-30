<?php

namespace Pkp\Core\Providers;

use Dedoc\Scramble\Configuration\InferConfig;
use Dedoc\Scramble\Configuration\ParametersExtractors;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\OperationExtensions\ParameterExtractor\PathParametersExtractor;
use Dedoc\Scramble\Support\OperationExtensions\ParameterExtractor\ValidateCallParametersExtractor;
use Illuminate\Support\ServiceProvider;
use Pkp\Core\OpenApi\ArrayFunctionsExtension;
use Pkp\Core\OpenApi\ModelExtension;
use Pkp\Core\OpenApi\PackageClasses;
use Pkp\Core\OpenApi\RequestRulesExtractor;
use Pkp\Core\OpenApi\ResourceExtension;
use Pkp\Core\Package;

/** The description of the API, see Pkp\Core\OpenApi\Document. */
final class OpenApiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Its page loads scripts of another site. Installations offer the document only.
        Scramble::ignoreDefaultRoutes();
        // The package has its own file with all the settings, and reads them when it starts, which is later.
        config(['scramble' => [...config('scramble'), ...require Package::path('config/scramble.php')]]);
        Scramble::registerExtensions([ArrayFunctionsExtension::class, ModelExtension::class, ResourceExtension::class]);
        Scramble::configure()->withParametersExtractors(fn (ParametersExtractors $extractors) => $extractors->use([
            PathParametersExtractor::class,
            RequestRulesExtractor::class,
            ValidateCallParametersExtractor::class,
        ]));
        $this->app->afterResolving(InferConfig::class, fn (InferConfig $config) => $config->buildDefinitionsUsingAstFor([new PackageClasses]));
    }
}
