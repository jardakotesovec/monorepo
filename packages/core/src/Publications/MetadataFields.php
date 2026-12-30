<?php

namespace Pkp\Core\Publications;

use Pkp\Core\Enums\MetadataRequirement;
use Pkp\Core\Models\Context;

/** Which metadata a context collects, by attribute of the publication. Titles and abstracts are always collected. */
final readonly class MetadataFields
{
    private const array NAMES = [
        'keywords', 'plain_language_summary', 'citations', 'data_citations', 'data_availability', 'funders', 'funding_statement',
        'subjects', 'disciplines', 'supporting_agencies', 'coverage', 'rights', 'source', 'type',
    ];

    public function __construct(private Context $context) {}

    public function requirement(string $name): MetadataRequirement
    {
        // The setting has a shorter name.
        return $this->context->getAttribute($name === 'supporting_agencies' ? 'agencies' : $name);
    }

    /** @return array<string, MetadataRequirement> */
    public function all(): array
    {
        return array_combine(self::NAMES, array_map($this->requirement(...), self::NAMES));
    }
}
