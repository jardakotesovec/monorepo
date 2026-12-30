<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pkp\Core\Enums\CitationProcessingStatus;
use Pkp\Core\Enums\CitationSourceType;
use Pkp\Core\Enums\CitationType;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\AppendsToList;
use Pkp\Core\Models\Concerns\HasSettings;
use Pkp\Core\Rules\Orcid;
use Pkp\Core\Support\Html;
use Pkp\Core\Support\Links;

/**
 * An entry of the reference list. `raw_citation` is what the author wrote, the
 * fields are what was found out about it. Two references of a publication
 * cannot have the same `seq`.
 */
final class Citation extends Model
{
    use AppendsToList, HasFactory, HasSettings;

    protected $primaryKey = 'citation_id';

    protected static function booted(): void
    {
        self::saving(function (self $citation) {
            $citation->is_structured = $citation->hasStructuredMetadata();
        });
    }

    public static function fields(): array
    {
        return [
            Field::string('title'),
            Field::list('authors', [
                'givenName' => ['nullable', 'string'],
                'familyName' => ['nullable', 'string'],
                'orcid' => ['nullable', new Orcid],
                'openAlex' => ['nullable', 'string'],
                'wikidata' => ['nullable', 'string'],
            ])->default([]),
            Field::date('publication_date')->storedAs('date'),
            Field::enum('type', CitationType::class),
            Field::string('volume'),
            Field::string('issue'),
            Field::string('first_page'),
            Field::string('last_page'),

            Field::string('source_name')->description('Name of the journal, book or repository.'),
            Field::enum('source_type', CitationSourceType::class),
            Field::string('source_issn'),
            Field::string('source_host'),

            // DOI, arXiv id and handle are kept without the address of their resolver.
            Field::string('doi'),
            Field::string('arxiv'),
            Field::string('handle'),
            Field::string('url')->rules('url:http,https'),
            Field::string('urn'),
            Field::string('open_alex')->rules('url:http,https'),
            Field::string('wikidata')->rules('url:http,https'),

            Field::enum('processing_status', CitationProcessingStatus::class)->default(CitationProcessingStatus::NotProcessed)->readOnly(),
            Field::boolean('is_structured')->default(false)->readOnly()
                ->description('Whether enough is known to print the reference in any citation style.'),
        ];
    }

    /** @return BelongsTo<Publication, $this> */
    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class, 'publication_id');
    }

    /** What the author wrote as HTML, with the web addresses in it as links. */
    public function withLinks(): string
    {
        return Links::add(Html::clean($this->raw_citation));
    }

    protected function listKey(): string
    {
        return 'publication_id';
    }

    private function hasStructuredMetadata(): bool
    {
        return filled($this->title)
            && filled($this->authors)
            && (filled($this->doi) || filled($this->arxiv) || filled($this->handle) || filled($this->url) || filled($this->urn));
    }
}
