<?php

namespace Pkp\Core\Actions\Publications;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Concerns\LocksSubmission;
use Pkp\Core\Enums\CitationProcessingStatus;
use Pkp\Core\Models\Citation;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;
use Pkp\Core\References\Identifiers;

/** Takes the references of a version as an author has them: a text with one in each line. */
final readonly class SaveReferences
{
    use LocksSubmission;

    public function __construct(private Identifiers $identifiers, private MarkPublicationChanged $mark, private LookUpReferences $lookUp) {}

    /** The text is the whole list. A reference that was there already keeps what is known about it. */
    public function replace(Publication $publication, string $text, ?User $actor): void
    {
        DB::transaction(function () use ($publication, $text, $actor) {
            $this->lockVersions($publication);

            $present = $publication->citations()->get();
            $lines = $this->lines($text);

            if ($present->pluck('raw_citation')->all() === $lines->all()) {
                return;
            }

            // Two references cannot have the same place, not even for a moment.
            $publication->citations()->reorder()->update(['seq' => DB::raw('-seq - 1')]);

            $new = [];

            foreach ($lines as $position => $line) {
                $key = $present->search(fn (Citation $citation) => $citation->raw_citation === $line);

                $key === false
                    ? $new[] = $this->add($publication, $line, $position + 1)
                    : $publication->citations()->whereKey($present->pull($key)->id)->update(['seq' => $position + 1]);
            }

            $publication->citations()->whereKey($present->modelKeys())->get()->each->delete();
            $this->mark->handle($publication, $actor, isMetadata: false);
            $this->startLookUp($publication, $new);
        });
    }

    /**
     * Add more at the end, without those that are there already.
     *
     * @return list<string> those
     */
    public function append(Publication $publication, string $text, ?User $actor): array
    {
        return DB::transaction(function () use ($publication, $text, $actor) {
            $this->lockVersions($publication);

            $lines = $this->lines($text);
            $new = $lines->unique()->diff($publication->citations()->pluck('raw_citation'));
            $last = (int) $publication->citations()->reorder()->max('seq');

            $added = $new->values()->map(fn (string $line, int $position) => $this->add($publication, $line, $last + $position + 1))->all();

            if ($added !== []) {
                $this->mark->handle($publication, $actor, isMetadata: false);
                $this->startLookUp($publication, $added);
            }

            return $lines->diffKeys($new)->values()->all();
        });
    }

    /** One that does not change what readers see, because the version is only being made. */
    public function add(Publication $publication, string $line, int $seq): Citation
    {
        return $publication->citations()->create([
            'raw_citation' => $line,
            'seq' => $seq,
            ...array_filter($found = $this->identifiers->in($line)),
            'processing_status' => array_filter($found) === [] ? CitationProcessingStatus::NotProcessed : CitationProcessingStatus::IdentifiersExtracted,
        ]);
    }

    /** @param list<Citation> $citations */
    private function startLookUp(Publication $publication, array $citations): void
    {
        if (LookUpReferences::isPossibleIn($publication->submission->context)) {
            $this->lookUp->start(collect($citations));
        }
    }

    /** @return Collection<int, non-empty-string> */
    private function lines(string $text): Collection
    {
        return collect(preg_split('/\R/u', $text) ?: [])
            ->map(fn (string $line) => trim((string) preg_replace('/\s+/u', ' ', $line)))
            ->reject(fn (string $line) => $line === '')
            ->values();
    }
}
