<?php

namespace Pkp\Core\OpenApi;

use Dedoc\Scramble\Diagnostics\DiagnosticsCollector;
use Dedoc\Scramble\Support\Generator\TypeTransformer;
use Dedoc\Scramble\Support\OperationExtensions\ParameterExtractor\FormRequestParametersExtractor;
use Dedoc\Scramble\Support\OperationExtensions\ParameterExtractor\TypeBasedRulesDocumentationRetriever;
use Dedoc\Scramble\Support\OperationExtensions\RulesExtractor\GeneratesParametersFromRules;
use Dedoc\Scramble\Support\OperationExtensions\RulesExtractor\ParametersExtractionResult;
use Dedoc\Scramble\Support\RouteInfo;
use Dedoc\Scramble\Support\SchemaClassDocReflector;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Reference\MethodCallReferenceType;
use Illuminate\Support\Str;
use PhpParser\PrettyPrinter;
use Pkp\Core\Http\Requests\OrderRequest;
use Pkp\Core\Http\Requests\UpdatePluginSettingsRequest;
use ReflectionClass;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/** What a request accepts, by asking the request for its rules with an example in the address. */
final class RequestRulesExtractor extends FormRequestParametersExtractor
{
    use GeneratesParametersFromRules;

    public function __construct(
        PrettyPrinter $printer,
        private readonly TypeTransformer $transformer,
        DiagnosticsCollector $diagnostics,
        private readonly ExampleRoute $example,
    ) {
        parent::__construct($printer, $transformer, $diagnostics);
    }

    public function extractFormRequestParameters(string $requestClassName, RouteInfo $routeInfo): ParametersExtractionResult
    {
        $method = strtoupper($routeInfo->method);

        try {
            $rules = $this->example->rules($requestClassName, $method, $routeInfo->route);
        } catch (HttpExceptionInterface) {
            // Rules that need something that is stored: an invitation. Scramble reads the code instead.
            return parent::extractFormRequestParameters($requestClassName, $routeInfo);
        }

        return new ParametersExtractionResult(
            parameters: $this->makeParameters(
                // What can never be sent at this address needs no mention.
                rules: array_filter($rules, fn (mixed $rule) => $rule !== ['prohibited']),
                typeTransformer: $this->transformer,
                rulesDocsRetriever: new TypeBasedRulesDocumentationRetriever(
                    $routeInfo->getScope(),
                    new MethodCallReferenceType(new ObjectType($requestClassName), 'rules', []),
                ),
                in: in_array($method, ['GET', 'DELETE'], true) ? 'query' : 'body',
            ),
            // One request can have other rules for creating than for changing. An order is named after its list, and the settings of
            // plugins are others for the site, so these stand at their address and have no name.
            schemaName: is_a($requestClassName, OrderRequest::class, true) || $requestClassName === UpdatePluginSettingsRequest::class ? null : class_basename($requestClassName).($method === 'POST' ? '' : Str::studly(strtolower($method))),
            description: SchemaClassDocReflector::createFromDocString(new ReflectionClass($requestClassName)->getDocComment() ?: '')->getDescription(),
            sourceClass: $requestClassName,
        );
    }
}
