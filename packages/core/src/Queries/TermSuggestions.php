<?php

namespace Pkp\Core\Queries;

use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\VocabularyType;
use Pkp\Core\Extensions\Contracts\TermSource;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Publication;
use Pkp\Core\Support\SearchPhrase;
use Pkp\Core\Support\Term;

/** Keywords, subjects etc. of the published articles of a context, so that authors use the same words, and those of a classification. */
final readonly class TermSuggestions
{
    private const int LIMIT = 50;

    public function __construct(private Extensions $extensions) {}

    /** @return list<Term> */
    public function find(Context $context, VocabularyType $vocabulary, string $locale, string $search): array
    {
        $sources = array_filter($this->extensions->all(TermSource::class), fn (TermSource $source) => $source->isUsed($context, $vocabulary));
        $isExclusive = array_any($sources, fn (TermSource $source) => $source->isExclusive($context));

        $published = $isExclusive ? [] : $this->published($context, $vocabulary, $locale, $search);

        $terms = array_merge(
            array_filter($published, fn (Term $term) => array_all($sources, fn (TermSource $source) => $source->keeps($term))),
            ...array_map(fn (TermSource $source) => $source->search($search, $locale), array_values($sources)),
        );

        return array_values(array_unique($terms, SORT_REGULAR));
    }

    /** @return list<Term> */
    private function published(Context $context, VocabularyType $vocabulary, string $locale, string $search): array
    {
        $setting = fn (string $alias, string $name) => fn (JoinClause $join) => $join
            ->on("$alias.controlled_vocab_entry_id", 'entries.controlled_vocab_entry_id')
            ->where("$alias.locale", '')
            ->where("$alias.setting_name", $name);

        return DB::table('controlled_vocab_entries as entries')
            ->join('controlled_vocabs as vocabularies', 'vocabularies.controlled_vocab_id', 'entries.controlled_vocab_id')
            ->join('publications', 'publications.publication_id', 'vocabularies.assoc_id')
            ->join('submissions', 'submissions.submission_id', 'publications.submission_id')
            ->join('controlled_vocab_entry_settings as names', fn (JoinClause $join) => $join
                ->on('names.controlled_vocab_entry_id', 'entries.controlled_vocab_entry_id')
                ->where('names.setting_name', 'name')
                ->where('names.locale', $locale))
            ->leftJoin('controlled_vocab_entry_settings as sources', $setting('sources', 'source'))
            ->leftJoin('controlled_vocab_entry_settings as identifiers', $setting('identifiers', 'identifier'))
            ->where('vocabularies.assoc_type', (new Publication)->getMorphClass())
            ->where('vocabularies.symbolic', $vocabulary)
            ->where('submissions.context_id', $context->id)
            ->where('publications.status', PublicationStatus::Published)
            ->when($search !== '', fn ($query) => $query->whereLike('names.setting_value', SearchPhrase::containing($search)))
            ->distinct()
            ->orderBy('names.setting_value')
            ->limit(self::LIMIT)
            ->get(['names.setting_value as name', 'sources.setting_value as source', 'identifiers.setting_value as identifier'])
            ->map(fn (object $row) => new Term($row->name, $row->source, $row->identifier))
            ->all();
    }
}
