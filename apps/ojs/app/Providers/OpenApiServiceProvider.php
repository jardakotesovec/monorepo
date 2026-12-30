<?php

namespace App\Providers;

use App\OpenApi\ArrayFunctionsExtension;
use App\OpenApi\ModelExtension;
use App\OpenApi\PackageClasses;
use App\OpenApi\RequestRulesExtractor;
use App\OpenApi\ResourceExtension;
use Dedoc\Scramble\Configuration\InferConfig;
use Dedoc\Scramble\Configuration\ParametersExtractors;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\OperationExtensions\ParameterExtractor\PathParametersExtractor;
use Dedoc\Scramble\Support\OperationExtensions\ParameterExtractor\ValidateCallParametersExtractor;
use Illuminate\Support\ServiceProvider;

/** The description of the API, see App\OpenApi\Document. */
final class OpenApiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Its page loads scripts of another site. Installations offer the document only.
        Scramble::ignoreDefaultRoutes();
        Scramble::registerExtensions([ArrayFunctionsExtension::class, ModelExtension::class, ResourceExtension::class]);
        Scramble::configure()->withParametersExtractors(fn (ParametersExtractors $extractors) => $extractors->use([
            PathParametersExtractor::class,
            RequestRulesExtractor::class,
            ValidateCallParametersExtractor::class,
        ]));
        $this->app->afterResolving(InferConfig::class, fn (InferConfig $config) => $config->buildDefinitionsUsingAstFor([new PackageClasses]));
    }
}
