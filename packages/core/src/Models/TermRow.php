<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Enums\VocabularyType;

/**
 * One property of a vocabulary entry together with whom it belongs to, so that
 * the terms of a whole list of models take one query. Read through the fields
 * of the model (`$publication->keywords`, `$user->interests`), not directly.
 *
 * whereHas() cannot use it. Filter by `vocabularies.entries` or `interestEntries`.
 *
 * @property-read int $controlled_vocab_entry_id
 * @property-read string $locale
 * @property-read string $setting_name
 * @property-read string|null $setting_value
 * @property-read string $symbolic
 */
final class TermRow extends Model
{
    protected $table = 'controlled_vocab_entries';

    protected $primaryKey = 'controlled_vocab_entry_id';

    protected function casts(): array
    {
        return ['seq' => 'float'];
    }

    /**
     * With the owner in `assoc_id`.
     *
     * @return Builder<self>
     */
    public static function ofPublications(int|string $assocType): Builder
    {
        return self::withProperties()
            ->join('controlled_vocabs', 'controlled_vocabs.controlled_vocab_id', 'controlled_vocab_entries.controlled_vocab_id')
            ->addSelect('controlled_vocabs.assoc_id', 'controlled_vocabs.symbolic')
            ->where('controlled_vocabs.assoc_type', $assocType)
            ->whereIn('controlled_vocabs.symbolic', [
                VocabularyType::Keywords,
                VocabularyType::Subjects,
                VocabularyType::Disciplines,
                VocabularyType::SupportingAgencies,
            ])
            ->orderBy('controlled_vocab_entries.seq')
            ->orderBy('controlled_vocab_entries.controlled_vocab_entry_id');
    }

    /**
     * With the owner in `user_id`.
     *
     * @return Builder<self>
     */
    public static function ofUsers(): Builder
    {
        return self::withProperties()
            ->join('user_interests', 'user_interests.controlled_vocab_entry_id', 'controlled_vocab_entries.controlled_vocab_entry_id')
            ->addSelect('user_interests.user_id')
            ->orderBy('user_interests.user_interest_id');
    }

    /** @return Builder<self> */
    private static function withProperties(): Builder
    {
        return self::query()
            ->join('controlled_vocab_entry_settings', 'controlled_vocab_entry_settings.controlled_vocab_entry_id', 'controlled_vocab_entries.controlled_vocab_entry_id')
            ->select([
                'controlled_vocab_entries.controlled_vocab_entry_id',
                'controlled_vocab_entries.seq',
                'controlled_vocab_entry_settings.locale',
                'controlled_vocab_entry_settings.setting_name',
                'controlled_vocab_entry_settings.setting_value',
            ]);
    }
}
