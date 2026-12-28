<?php

namespace App\Queries;

use App\Enums\PublicationStatus;
use App\Enums\VocabularyType;
use App\Models\Journal;
use App\Models\Publication;
use App\Support\SearchPhrase;
use App\Support\Term;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/** Keywords, subjects etc. of the published articles of a journal, so that authors use the same words. */
final readonly class TermSuggestions
{
    private const int LIMIT = 50;

    /** @return list<Term> */
    public function find(Journal $journal, VocabularyType $vocabulary, string $locale, string $search): array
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
            ->where('submissions.context_id', $journal->id)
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
