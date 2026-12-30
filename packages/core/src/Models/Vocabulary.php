<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Pkp\Core\Enums\VocabularyType;

/** A list of terms: the keywords of one publication, or the interests of all reviewers of the site. */
final class Vocabulary extends Model
{
    use HasFactory;

    protected $table = 'controlled_vocabs';

    protected $primaryKey = 'controlled_vocab_id';

    protected function casts(): array
    {
        return ['symbolic' => VocabularyType::class];
    }

    /**
     * Null for the vocabularies of the site.
     *
     * @return MorphTo<\Illuminate\Database\Eloquent\Model, $this>
     */
    public function owner(): MorphTo
    {
        return $this->morphTo('owner', 'assoc_type', 'assoc_id');
    }

    /** @return HasMany<VocabularyEntry, $this> */
    public function entries(): HasMany
    {
        return $this->hasMany(VocabularyEntry::class, 'controlled_vocab_id')->orderBy('seq');
    }
}
