<?php

namespace Pkp\Core\Queries;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Enums\VocabularyType;
use Pkp\Core\Models\VocabularyEntry;
use Pkp\Core\Support\SearchPhrase;

/** What reviewers of the site are interested in, so that others use the same words. */
final class InterestSuggestions
{
    private const int LIMIT = 50;

    /** @return list<string> in alphabetical order */
    public static function find(string $search): array
    {
        return VocabularyEntry::query()
            ->whereHas('vocabulary', fn (Builder $query) => $query->where('symbolic', VocabularyType::ReviewingInterests))
            ->join('controlled_vocab_entry_settings as names', 'names.controlled_vocab_entry_id', 'controlled_vocab_entries.controlled_vocab_entry_id')
            ->where('names.setting_name', 'name')
            ->where('names.setting_value', '<>', '')
            ->when($search !== '', fn (Builder $query) => $query->whereLike('names.setting_value', SearchPhrase::containing($search)))
            ->distinct()
            ->orderBy('names.setting_value')
            ->limit(self::LIMIT)
            ->pluck('names.setting_value')
            ->all();
    }
}
