<?php

namespace Pkp\Core\References;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Pkp\Core\Enums\CitationSourceType;
use Pkp\Core\Enums\CitationType;
use Pkp\Core\Rules\Orcid;

/** What is known about a publication with a DOI. See https://docs.openalex.org/api-entities/works. */
final readonly class OpenAlex
{
    /** @return array<string, mixed> attributes of a Citation, only those that are known */
    public function about(string $doi, ?string $email): array
    {
        $work = Service::get('openalex', 50, 'https://api.openalex.org/works/doi:'.rawurlencode($doi), array_filter(['mailto' => $email]));

        if ($work === null) {
            return [];
        }

        $place = $work['locations'][0] ?? [];
        $text = fn (mixed $value) => is_scalar($value) && trim((string) $value) !== '' ? trim((string) $value) : null;

        return array_filter([
            'title' => $text($work['title'] ?? null),
            'authors' => array_values(array_filter(array_map($this->author(...), $work['authorships'] ?? []))),
            'publication_date' => rescue(fn () => CarbonImmutable::createFromFormat('!Y-m-d', $work['publication_date'] ?? ''), report: false) ?: null,
            'type' => $this->type($text($work['type_crossref'] ?? null) ?? $text($work['type'] ?? null)),
            'volume' => $text($work['biblio']['volume'] ?? null),
            'issue' => $text($work['biblio']['issue'] ?? null),
            'first_page' => $text($work['biblio']['first_page'] ?? null),
            'last_page' => $text($work['biblio']['last_page'] ?? null),
            'source_name' => $text($place['source']['display_name'] ?? null) ?? $text($place['raw_source_name'] ?? null),
            'source_type' => CitationSourceType::tryFrom((string) $text($place['source']['type'] ?? null)),
            'source_issn' => $text($place['source']['issn_l'] ?? null),
            'source_host' => $text($place['source']['host_organization_name'] ?? null),
            'wikidata' => $this->url($work['ids']['wikidata'] ?? null),
            'open_alex' => $this->url($work['id'] ?? null),
        ]);
    }

    private function type(?string $type): ?CitationType
    {
        return $type === 'article' ? CitationType::JournalArticle : CitationType::tryFrom((string) $type);
    }

    private function url(mixed $value): ?string
    {
        return is_string($value) && preg_match('~^https?://\S+$~D', $value) ? $value : null;
    }

    /**
     * @param  array<string, mixed>  $authorship
     * @return array{givenName: string, familyName: string|null, orcid: string|null, openAlex: string|null}|null
     */
    private function author(array $authorship): ?array
    {
        $name = trim((string) (($authorship['author']['display_name'] ?? null) ?: ($authorship['raw_author_name'] ?? '')));

        if ($name === '') {
            return null;
        }

        if (str_contains($name, ', ')) {
            [$family, $given] = explode(', ', $name, 2);
        } else {
            // Somebody with one name, or an organisation, has only the first.
            $parts = explode(' ', $name);
            $family = count($parts) > 1 ? array_pop($parts) : null;
            $given = implode(' ', $parts);
        }

        $orcid = Orcid::normalize($authorship['author']['orcid'] ?? null);

        return [
            'givenName' => $given,
            'familyName' => $family,
            'orcid' => Validator::make(['orcid' => $orcid], ['orcid' => ['required', new Orcid]])->passes() ? $orcid : null,
            'openAlex' => $this->url($authorship['author']['id'] ?? null),
        ];
    }
}
