<?php

namespace Pkp\Core\Fields\Stores;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Pkp\Core\Enums\VocabularyType;
use Pkp\Core\Fields\FieldStore;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\TermRow;
use Pkp\Core\Models\VocabularyEntry;
use Pkp\Core\Support\Localized;
use Pkp\Core\Support\Term;

/**
 * The terms of a publication in one of its vocabularies, e.g. the keywords:
 * a list of Pkp\Core\Support\Term per language. Each language has its own list, a
 * term is not the translation of another one.
 *
 * @implements FieldStore<TermRow>
 */
final readonly class PublicationTerms implements FieldStore
{
    public function __construct(private VocabularyType $type) {}

    public function relation(): string
    {
        return 'termRows';
    }

    /** @param Collection<int, TermRow> $rows */
    public function read(Collection $rows): Localized
    {
        $terms = [];

        foreach ($this->entries($rows) as $entry) {
            foreach ($entry['terms'] as $locale => $term) {
                $terms[$locale][] = $term;
            }
        }

        return new Localized($terms);
    }

    public function normalize(mixed $value): Localized
    {
        $value = match (true) {
            $value === null => [],
            $value instanceof Localized => $value->all(),
            is_array($value) && ($value === [] || ! array_is_list($value)) => $value,
            default => throw new InvalidArgumentException('Terms are a map of locale to a list of terms.'),
        };

        return new Localized(array_filter(array_map(
            fn (?array $terms) => collect($terms)
                ->map(Term::from(...))
                ->reject(fn (Term $term) => $term->name === '')
                ->unique(fn (Term $term) => json_encode($term))
                ->values()
                ->all(),
            $value,
        )));
    }

    /** @param Publication $model */
    public function write(Model $model, mixed $value): void
    {
        $stored = $this->entries($model->termRows()->where('controlled_vocabs.symbolic', $this->type)->get());
        $reusable = [];

        foreach ($stored as $id => $entry) {
            // An entry in several languages has one position for all of them. It is replaced by one per language.
            if (count($entry['terms']) === 1) {
                $reusable[$this->key(array_key_first($entry['terms']), reset($entry['terms']))] ??= $id;
            }
        }

        $kept = [];
        $vocabulary = $model->vocabularies()->where('symbolic', $this->type)->first();

        foreach ($value as $locale => $terms) {
            $vocabulary ??= $model->vocabularies()->create(['symbolic' => $this->type]);

            foreach ($terms as $index => $term) {
                $position = $index + 1;
                $id = $reusable[$this->key($locale, $term)] ?? null;

                if ($id === null) {
                    $vocabulary->entries()->create([
                        'seq' => $position,
                        'name' => [$locale => $term->name],
                        'source' => $term->source,
                        'identifier' => $term->identifier,
                    ]);

                    continue;
                }

                $kept[] = $id;

                if ((int) $stored[$id]['position'] !== $position) {
                    VocabularyEntry::query()->whereKey($id)->update(['seq' => $position]);
                }
            }
        }

        if ($removed = array_diff(array_keys($stored), $kept)) {
            VocabularyEntry::query()->whereKey($removed)->delete();
        }
    }

    /**
     * @param  Collection<int, TermRow>  $rows
     * @return array<int, array{position: float|null, terms: array<string, Term>}> by entry id, in order
     */
    private function entries(Collection $rows): array
    {
        return $rows->where('symbolic', $this->type->value)->groupBy('controlled_vocab_entry_id')->map(function (Collection $rows) {
            $properties = $rows->pluck('setting_value', 'setting_name');

            return [
                'position' => $rows->first()->seq,
                'terms' => $rows->where('setting_name', 'name')
                    ->filter(fn (TermRow $row) => filled($row->setting_value))
                    ->mapWithKeys(fn (TermRow $row) => [
                        $row->locale => new Term($row->setting_value, $properties->get('source'), $properties->get('identifier')),
                    ])->all(),
            ];
        })->all();
    }

    private function key(string $locale, Term $term): string
    {
        return $locale.json_encode($term);
    }
}
