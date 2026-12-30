<?php

namespace Pkp\Core\Fields\Stores;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Pkp\Core\Enums\VocabularyType;
use Pkp\Core\Fields\FieldStore;
use Pkp\Core\Models\TermRow;
use Pkp\Core\Models\User;
use Pkp\Core\Models\Vocabulary;

/**
 * What a user would like to review: a list of words without a language. All
 * users of the site share the entries, so that others can be suggested.
 *
 * @implements FieldStore<TermRow>
 */
final readonly class ReviewingInterests implements FieldStore
{
    public function relation(): string
    {
        return 'termRows';
    }

    /** @param Collection<int, TermRow> $rows */
    public function read(Collection $rows): array
    {
        return $this->names($rows)->unique()->values()->all();
    }

    /** @return list<string> */
    public function normalize(mixed $value): array
    {
        return collect(Arr::wrap($value))->map(fn (string $name) => trim($name))->reject('')->unique()->values()->all();
    }

    /** @param User $model */
    public function write(Model $model, mixed $value): void
    {
        $stored = $this->names($model->termRows()->get());

        if ($removed = $stored->diff($value)->keys()->all()) {
            $model->interestEntries()->detach($removed);
        }

        if (! $added = array_values(array_diff($value, $stored->all()))) {
            return;
        }

        $vocabulary = Vocabulary::firstOrCreate(['symbolic' => VocabularyType::ReviewingInterests, 'assoc_type' => 0, 'assoc_id' => null]);
        $known = $vocabulary->entries()->whereField('name', $added)->get()->keyBy(fn ($entry) => $entry->name->best());

        foreach ($added as $name) {
            $entry = $known[$name] ?? $vocabulary->entries()->create(['name' => ['' => $name]]);
            $model->interestEntries()->attach($entry);
        }
    }

    /**
     * @param  Collection<int, TermRow>  $rows
     * @return \Illuminate\Support\Collection<int, string> by entry id
     */
    private function names(Collection $rows): \Illuminate\Support\Collection
    {
        // Like the entries themselves, a few old ones have a language.
        return $rows->toBase()
            ->filter(fn (TermRow $row) => $row->setting_name === 'name' && filled($row->setting_value))
            ->unique('controlled_vocab_entry_id')
            ->pluck('setting_value', 'controlled_vocab_entry_id');
    }
}
