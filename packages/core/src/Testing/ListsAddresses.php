<?php

namespace Pkp\Core\Testing;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Routes;
use Pkp\Core\Models\Submission;

/** Every address of the website and of the API that can be read, for tests that look for something in all answers. */
trait ListsAddresses
{
    /** @return array<string, int|string> what can be in the place of a parameter, by its name */
    private function idsOf(Submission $submission): array
    {
        $path = $submission->context->path;

        return [
            'context' => $path, 'contextOrSite' => $path, 'submission' => $submission->id, 'address' => $submission->id,
            'publication' => $submission->current_publication_id, 'format' => 'rss', 'style' => 'apa', 'locale' => 'en', 'number' => 1, 'part' => 1,
        ];
    }

    /**
     * @param  array<string, int|string>  $ids  addresses with other parameters are left out
     * @param  string  $searched  what the searches look for
     * @return list<string>
     */
    private function addressesOf(array $ids, string $searched): array
    {
        $pages = collect(Routes::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => in_array('GET', $route->methods(), true))
            ->map(function (Route $route) use ($ids) {
                // A parameter that nobody knows can only be left out at the end.
                $uri = preg_replace_callback('/\{(\w+)\??}/', fn (array $parameter) => (string) ($ids[$parameter[1]] ?? $parameter[0]), $route->uri());

                return '/'.ltrim(preg_replace('/\/?\{\w+\?}$/', '', $uri), '/');
            })
            ->reject(fn (string $address) => str_contains($address, '{') || str_ends_with($address, '/signOut'));
        $searches = $pages->filter(fn (string $address) => str_contains($address, 'search'))->map(fn (string $address) => "$address?query=$searched");
        $harvests = collect([$ids['context'], 'index'])->crossJoin(['ListRecords', 'ListIdentifiers'])->map(fn (array $of) => "/$of[0]/oai?verb=$of[1]&metadataPrefix=oai_dc");

        return $pages->concat($searches)->concat($harvests)->unique()->values()->all();
    }
}
