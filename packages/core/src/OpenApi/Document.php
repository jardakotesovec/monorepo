<?php

namespace Pkp\Core\OpenApi;

use Dedoc\Scramble\Generator;
use Dedoc\Scramble\Scramble;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Support\Str;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Context\SettingsGroup;
use ReflectionClass;

/**
 * The description of API v2 as an OpenAPI 3.1 document.
 *
 * Scramble writes it from the routes, requests and resources. The classes next
 * to this one tell it what it cannot see: fields, enums and rules that depend
 * on the context. Nothing is written by hand, so the document fits the code
 * and the plugins of this installation. It takes some seconds and up to 1 GB of
 * memory, so it is written by a command and not in a request.
 */
final class Document
{
    /** Written names of the usual actions of a controller. */
    private const array SUMMARIES = [
        'index' => 'List', 'show' => 'Read', 'store' => 'Create', 'update' => 'Change', 'updateMany' => 'Change many',
        'destroy' => 'Delete', 'destroyAll' => 'Delete all', 'destroyDrafts' => 'Delete drafts', 'order' => 'Change the order',
    ];

    /** The parameters are called as the lists they come from, and not as the classes in the code. */
    private const array PARAMETERS = [
        'accessToken' => 'token', 'completedPayment' => 'payment', 'identifiedItem' => 'item', 'identifiedKind' => 'kind', 'membership' => 'role',
        'ownReview' => 'reviewAssignment', 'stageAssignment' => 'participant', 'statisticsReport' => 'report', 'userComment' => 'comment',
    ];

    /** The errors by the name of the exception that Scramble finds in the code. */
    private const array ERRORS = [
        'AuthenticationException' => ['Unauthenticated', 'Nobody is signed in.'],
        'AuthorizationException' => ['Forbidden', 'This user may not do it.'],
        'ModelNotFoundException' => ['NotFound', 'It does not exist, or not here.'],
        'StateConflict' => ['Conflict', 'It is not possible in the present state. `code` says why.'],
        'ValidationException' => ['Invalid', 'Something in the request is wrong. `errors` has the messages by property.'],
    ];

    /** @var array<array-key, array{name: string, description: string}> */
    private array $tags = [];

    public function __construct(private readonly Generator $generator, private readonly ApplicationDefinition $application) {}

    /** @return array<string, mixed> */
    public function make(): array
    {
        $document = $this->tidy($this->generator->generate(Scramble::getGeneratorConfig(Scramble::DEFAULT_API))->spec());

        $document['components']['schemas']['Localized'] = ['type' => 'object', 'description' => 'By language, e.g. `en` or `fr_CA`.', 'additionalProperties' => ['type' => 'string']];

        $document['components']['schemas']['Problem'] = [
            'type' => 'object',
            'description' => 'An error, as in RFC 9457.',
            'properties' => [
                'type' => ['type' => 'string', 'const' => 'about:blank'],
                'title' => ['type' => 'string'],
                'status' => ['type' => 'integer'],
                'code' => ['type' => 'string', 'description' => 'For programs. It stays the same.'],
                'detail' => ['type' => 'string', 'description' => 'For people, in the language of the request.'],
                'errors' => ['type' => 'object', 'additionalProperties' => ['type' => 'array', 'items' => ['type' => 'string']]],
            ],
            'required' => ['type', 'title', 'status', 'code'],
        ];
        unset($document['components']['schemas']['StateConflict']);
        $document['components']['responses'] = array_column(array_map(
            fn (array $error) => [$error[0], $this->problem($error[1])],
            self::ERRORS,
        ), 1, 0);
        $document['paths'] = $this->paths($document['paths']);
        $document['tags'] = $this->tags;
        $document['info']['title'] = $this->application->name();

        return $this->inOurWords($document);
    }

    /** What people read. Names that programs use, such as `contextIds`, are the same in every application and stay. */
    private function inOurWords(array $node): array
    {
        foreach ($node as $key => $value) {
            $node[$key] = match (true) {
                is_array($value) => $this->inOurWords($value),
                is_string($value) && in_array($key, ['description', 'summary'], true) => $this->ourWords($value),
                default => $value,
            };
        }

        return $node;
    }

    /** The code of the core says "context". Whoever uses the API knows a journal, a press or a server. */
    private function ourWords(string $text): string
    {
        $many = $this->application->context()->api;
        $words = ['context' => $one = Str::singular($many), 'contexts' => $many, 'Context' => Str::ucfirst($one), 'Contexts' => Str::ucfirst($many)];

        return preg_replace_callback('/(?<!`)\b[Cc]ontexts?\b(?!`)/', fn (array $match) => $words[$match[0]], $text);
    }

    /**
     * Scramble calls the parameters as the controller does. Here they get the names of the address, where it is the
     * word "site" for what the site has as well as the contexts.
     *
     * @param  array<string, array<string, array<string, mixed>>>  $paths
     * @return array<string, array<string, array<string, mixed>>>
     */
    private function paths(array $paths): array
    {
        $named = [];
        $this->tags = [];

        foreach ($paths as $operations) {
            foreach ($operations as $method => $operation) {
                $route = Router::getRoutes()->getByName('api.'.$operation['operationId']);
                $names = array_values(array_diff($route->parameterNames(), ['site']));
                [$inPath, $others] = collect($operation['parameters'] ?? [])
                    ->reject(fn (array $parameter) => isset($route->wheres['site']) && $parameter === $operation['parameters'][0])
                    ->partition(fn (array $parameter) => $parameter['in'] === 'path')
                    ->map->values()->all();

                $operation['parameters'] = [
                    ...array_map(fn (string $name, int $position) => [
                        'name' => self::PARAMETERS[$name] ?? $name, 'in' => 'path', 'required' => true,
                        ...$name === 'context' ? ['description' => 'The path of the context, as in its address.'] : [],
                        'schema' => match (true) {
                            $name === 'group' => ['type' => 'string', 'enum' => array_keys(SettingsGroup::all())],
                            // Parts of a publication are ordered at its address, and this one says that it can be left out.
                            is_array($inPath[$position]['schema']['type'] ?? null) => ['type' => 'integer'],
                            default => $inPath[$position]['schema'] ?? ['type' => 'string'],
                        },
                    ], $names, array_keys($names)),
                    ...$others,
                ];
                // The comments in the code explain, they are no titles.
                $explanation = array_filter([$operation['summary'] ?? '', $operation['description'] ?? '']);
                $operation['description'] = implode("\n\n", array_map(fn (string $text) => rtrim($text, '.').'.', $explanation));
                $operation['summary'] = $this->summary($route, $method);
                $operation['tags'] = [$this->tag($route->getControllerClass())['name']];
                $operation['responses'] = $this->responses($operation['responses'], $method);
                $path = str_replace(['{site}', ...array_map(fn (string $name) => "{{$name}}", array_keys(self::PARAMETERS))], ['site', ...array_map(fn (string $name) => "{{$name}}", self::PARAMETERS)], $route->uri());
                $named[Str::after($path, 'api/v2')][$method] = $operation;
            }
        }

        usort($this->tags, fn (array $a, array $b) => strcmp($a['name'], $b['name']));

        return $named;
    }

    /** "reviewRounds.authorResponse.confirm" is "Author response: confirm". */
    private function summary(Route $route, string $method): string
    {
        $action = Str::afterLast($route->getName(), '.');
        $words = Str::ucfirst($this->words($action));

        // The name of what there is only to read, e.g. "masthead", says it all.
        return $method === 'get' && $route->getActionMethod() === '__invoke'
            ? $words
            : $this->tag($route->getControllerClass())['name'].': '.Str::lcfirst(self::SUMMARIES[$action] ?? $words);
    }

    /**
     * A controller is a group. Its comment says what it is about.
     *
     * @param  class-string  $controller
     * @return array{name: string, description: string}
     */
    private function tag(string $controller): array
    {
        $subject = $this->ourWords($this->words(Str::beforeLast(class_basename($controller), 'Controller')));
        $comment = new ReflectionClass($controller)->getDocComment() ?: '';

        return $this->tags[$controller] ??= [
            'name' => Str::ucfirst(str_contains($controller, '\\Me\\') ? "my $subject" : $subject),
            'description' => trim(preg_replace('#^\s*/?\*+/?|\*/$#m', '', $comment)),
        ];
    }

    private function words(string $name): string
    {
        return preg_replace_callback('/\b(doi|jats|orcid|ror)\b/', fn (array $match) => strtoupper($match[0]), Str::lower(Str::headline($name)));
    }

    /**
     * What Scramble does not see: errors have one format, and every change can meet a state that does not allow it.
     *
     * @param  array<string, array<string, mixed>>  $responses  by status
     * @return array<string, array<string, mixed>>
     */
    private function responses(array $responses, string $method): array
    {
        foreach ($responses as $status => $response) {
            $error = self::ERRORS[Str::afterLast($response['$ref'] ?? '', '/')] ?? null;
            $responses[$status] = match (true) {
                $error !== null => ['$ref' => "#/components/responses/$error[0]"],
                $status >= 400 => $this->problem($response['description']),
                default => $response,
            };
        }

        return $method === 'get' ? $responses : $responses + ['409' => ['$ref' => '#/components/responses/Conflict']];
    }

    /** @return array{description: string, content: array<string, mixed>} */
    private function problem(string $description): array
    {
        return ['description' => $description, 'content' => ['application/problem+json' => ['schema' => ['$ref' => '#/components/schemas/Problem']]]];
    }

    /** The example has one language, the document means any. */
    private function tidy(array $node): array
    {
        $node = array_map(fn (mixed $value) => is_array($value) ? $this->tidy($value) : $value, $node);

        if (isset($node['properties'][ExampleRoute::LOCALE])) {
            $node['additionalProperties'] = $node['properties'][ExampleRoute::LOCALE];
            $node['description'] = $node['description'] ?? 'By language, e.g. `en` or `fr_CA`.';
            unset($node['properties'][ExampleRoute::LOCALE]);

            if (isset($node['required'])) {
                $node['required'] = array_values(array_diff($node['required'], [ExampleRoute::LOCALE]));
            }

            foreach (['properties', 'required'] as $key) {
                if (($node[$key] ?? null) === []) {
                    unset($node[$key]);
                }
            }
        }

        if (array_values(array_unique(array_filter($node['enum'] ?? []))) === [ExampleRoute::LOCALE]) {
            unset($node['enum']);
            $node['description'] = $node['description'] ?? 'A language, e.g. `en` or `fr_CA`.';
        }

        // What there is to choose from is stored, so the example has nothing.
        if (array_filter($node['enum'] ?? ['']) === []) {
            unset($node['enum']);
        }

        // Values are words. What has spaces or dots is a text for people, whose key Scramble has found in the code.
        if (array_any((array) ($node['enum'] ?? $node['const'] ?? []), fn (mixed $value) => is_string($value) && strpbrk($value, ' .') !== false)) {
            unset($node['enum'], $node['const']);
        }

        // The rule "accepted" of Laravel takes "yes" and "on" as well, for forms.
        if (in_array('yes', $node['enum'] ?? [], true)) {
            unset($node['enum']);
            $node = ['type' => 'boolean', ...$node, 'const' => true];
        }

        // "Or anything" is said of a property that only some of the answers have.
        if (isset($node['anyOf']) && count($known = array_values(array_filter($node['anyOf'], fn (array|object $schema) => ! in_array((array) $schema, [[], ['type' => 'object'], ['$ref' => '#/components/schemas/StateConflict']], true)))) < count($node['anyOf'])) {
            unset($node['anyOf']);
            $node = match (count($known)) {
                0 => ['type' => 'object', ...$node],
                1 => [...$known[0], ...$node],
                default => ['anyOf' => $known, ...$node],
            };
        }

        if (($node['default'] ?? null) === ExampleRoute::LOCALE) {
            unset($node['default']);
        }

        return $node;
    }
}
