<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\HasSettings;

/** One term of a vocabulary. Written through the fields of its owner, e.g. `$publication->keywords`. */
final class VocabularyEntry extends Model
{
    use HasFactory, HasSettings;

    protected $table = 'controlled_vocab_entries';

    protected $primaryKey = 'controlled_vocab_entry_id';

    protected function casts(): array
    {
        return ['seq' => 'float'];
    }

    public static function fields(): array
    {
        return [
            // The interests of reviewers have no language, their locale is ''.
            Field::string('name')->localized()->rules('required'),
            Field::string('source')->description('The published vocabulary the term is from.'),
            Field::string('identifier')->description('The id of the term in its source.'),
        ];
    }

    /** @return BelongsTo<Vocabulary, $this> */
    public function vocabulary(): BelongsTo
    {
        return $this->belongsTo(Vocabulary::class, 'controlled_vocab_id');
    }

    /**
     * The reviewers with this interest.
     *
     * @return BelongsToMany<User, $this>
     */
    public function interestedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_interests', 'controlled_vocab_entry_id', 'user_id');
    }
}
