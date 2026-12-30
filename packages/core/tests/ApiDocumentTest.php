<?php

namespace Pkp\Core\Tests;

use Illuminate\Routing\Route;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Fields\Field;
use Pkp\Core\OpenApi\Document;
use Pkp\Core\OpenApi\ExampleRoute;
use Pkp\Core\OpenApi\FieldTypes;
use Pkp\Core\Testing\RefreshDatabase;
use Pkp\Core\Testing\TestCase;

/** The description of the API is made from the code. This shows that it still can be, in every application. */
final class ApiDocumentTest extends TestCase
{
    use RefreshDatabase;

    /** By itself, because Scramble keeps what it has read about the code. */
    #[RunInSeparateProcess]
    public function test_it_describes_every_address_with_what_goes_in_and_comes_out(): void
    {
        $this->createSite();
        ini_set('memory_limit', '1G');
        $document = app(Document::class)->make();
        $schemas = $document['components']['schemas'];

        $described = collect($document['paths'])->flatMap(fn (array $operations, string $path) => array_map(
            fn (string $method) => strtoupper($method)." $path", array_intersect(array_keys($operations), ['get', 'post', 'put', 'patch', 'delete']),
        ));
        $routes = collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => str_starts_with($route->uri(), 'api/v2/'))
            ->map(fn (Route $route) => $route->methods()[0].' '.str_replace('/{site}/', '/site/', Str::after($route->uri(), 'api/v2')));
        $withoutNames = fn (string $address) => preg_replace('/\{\w+\}/', '{}', $address);
        $this->assertSame([], $routes->map($withoutNames)->diff($described->map($withoutNames))->values()->all());
        $this->assertStringNotContainsString('Cannot generate', json_encode($document), 'The rules of a request need something that ExampleRoute does not have.');
        $this->assertSame([], collect($document['tags'])->where('description', '')->pluck('name')->all(), 'Say in a comment on the controller what it is about.');

        // It speaks of journals, presses or servers. Only the code says "context".
        $name = Str::singular(ApplicationDefinition::current()->context()->api);
        $this->assertSame(ApplicationDefinition::current()->name(), $document['info']['title']);
        $this->assertContains(Str::ucfirst($name).' settings', array_column($document['tags'], 'name'));
        $this->assertSame([], $this->texts($document)->filter(fn (string $text) => preg_match('/(?<!`)\bcontexts?\b/i', $text) === 1)->values()->all());

        // Also what only editors may send, and fields of plugins.
        $changes = collect($schemas)->only(['UpdateArticleRequestPatch', 'UpdateBookRequestPatch', 'UpdatePreprintRequestPatch'])->sole();
        $this->assertSame([], array_diff(['title', 'sectionId', 'funderRole'], array_keys($changes['properties'])));
        $this->assertArrayHasKey('email', $schemas['UserResource']['properties']);
        $this->assertStringNotContainsString(ExampleRoute::LOCALE, json_encode($document));
        // A label is no list of the keys that it is made from.
        $this->assertSame(['type' => 'string'], $schemas['WizardResource']['properties']['steps']['items']['properties']['label']);

        // Rules that ask for the user, or for a word in the address.
        $this->assertSame('boolean', $schemas['AssignParticipantRequest']['properties']['recommendOnly']['type']);
        $this->assertSame([], array_diff(['name', 'doiSuffixType', 'orcidEnabled'], array_keys($schemas['UpdateContextSettingsRequestPatch']['properties'])));
        $this->assertSame('string', $schemas['CitationResource']['properties']['authors']['items']['properties']['orcid']['type'][0]);

        // One rule for the names of moments and days, see docs/refactor/conventions.md.
        $this->assertSame([], $this->names($document)->filter(fn (string $name) => preg_match('/^date(?!Format)[A-Z]|[a-z]On$/', $name) === 1)->values()->all());

        // The site has other plugins than the contexts.
        $contexts = ApplicationDefinition::current()->context()->api;
        $settings = fn (string $owner) => array_keys($document['paths']["/$owner/plugins/{plugin}/settings"]['patch']['requestBody']['content']['application/json']['schema']['properties']);
        $this->assertContains('roleRequired', $settings("$contexts/{context}"));
        $this->assertNotContains('roleRequired', $settings('site'));

        // Errors.
        $conflict = $document['paths']["/$contexts/{context}/submissions/{submission}/decisions"]['post']['responses']['409']['$ref'];
        $this->assertSame('#/components/responses/Conflict', $conflict);
        $this->assertArrayHasKey('application/problem+json', $document['components']['responses']['Conflict']['content']);

        // Who has to be signed in.
        $this->assertSame([], $document['paths']['/search']['get']['security']);
        $this->assertArrayNotHasKey('security', $document['paths']["/$contexts/{context}/submissions"]['get']);
    }

    /** @return Collection<int, string> of all properties and parameters */
    private function names(array $node): Collection
    {
        $names = is_array($node['properties'] ?? null) ? array_keys($node['properties']) : array_column($node['parameters'] ?? [], 'name');

        return collect($node)->filter(fn (mixed $value) => is_array($value))->flatMap($this->names(...))->merge($names)->unique()->values();
    }

    /** @return Collection<int, string> for people */
    private function texts(array $node): Collection
    {
        return collect($node)->only(['summary', 'description'])->filter(fn (mixed $value) => is_string($value))->values()
            ->merge(collect($node)->filter(fn (mixed $value) => is_array($value))->flatMap($this->texts(...)));
    }

    public function test_a_field_with_options_takes_only_these(): void
    {
        $types = app(FieldTypes::class);
        $mode = fn () => Field::string('mode')->options(['test' => 'Test', 'live' => 'Live']);

        $this->assertSame('string(test)|string(live)|null', $types->type($mode())->toString());
        $this->assertSame('string|null', $types->type($mode()->open())->toString());
    }
}
