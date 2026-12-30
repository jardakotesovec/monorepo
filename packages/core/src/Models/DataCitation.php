<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pkp\Core\Enums\DataIdentifierType;
use Pkp\Core\Enums\DataRelationship;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\AppendsToList;
use Pkp\Core\Models\Concerns\HasSettings;
use Pkp\Core\Rules\Orcid;
use Pkp\Core\Support\Links;

/** A dataset that the article is based on or refers to. */
final class DataCitation extends Model
{
    use AppendsToList, HasFactory, HasSettings;

    protected $primaryKey = 'data_citation_id';

    public static function fields(): array
    {
        return [
            Field::string('title')->rules('required'),
            Field::enum('relationship_type', DataRelationship::class)->rules('required'),
            Field::string('identifier')->rules('required_with:identifierType'),
            Field::enum('identifier_type', DataIdentifierType::class)->rules('required_with:identifier'),
            Field::string('repository'),
            Field::string('url')->rules('url:http,https'),
            Field::integer('year')->rules('digits:4'),
            Field::list('authors', [
                'givenName' => ['nullable', 'string'],
                'familyName' => ['nullable', 'string'],
                'orcid' => ['nullable', new Orcid],
            ])->default([]),
        ];
    }

    /** @return BelongsTo<Publication, $this> */
    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class, 'publication_id');
    }

    /** As readers see it below the references: HTML with a link to the data. */
    public function withLinks(): string
    {
        $names = array_map(
            fn (array $author) => implode(', ', array_filter([$author['familyName'] ?? null, $author['givenName'] ?? null])),
            $this->authors,
        );
        $address = match ($this->identifier_type) {
            DataIdentifierType::Doi => 'https://doi.org/'.preg_replace('~^(https?://(dx\.)?doi\.org/|doi:\s*)~i', '', (string) $this->identifier),
            null => $this->url,
            default => $this->url ?? "{$this->identifier_type->value} {$this->identifier}",
        };
        $parts = array_filter([
            implode('; ', array_filter($names)),
            $this->year === null ? null : "($this->year)",
            $this->title,
            $this->repository,
        ]);

        return Links::add(e(implode('. ', array_map(fn (string $part) => rtrim($part, '. '), $parts)).'. '.$address));
    }

    protected function listKey(): string
    {
        return 'publication_id';
    }
}
