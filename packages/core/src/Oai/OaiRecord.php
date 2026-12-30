<?php

namespace Pkp\Core\Oai;

use Carbon\CarbonImmutable;
use LogicException;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Tombstone;

/** Something that can be read, or that could be read earlier. */
final readonly class OaiRecord
{
    /** @param list<string> $sets */
    private function __construct(
        public string $identifier,
        public CarbonImmutable $changed,
        public array $sets,
        /** Of the row that it comes from, to go on after it. */
        public int $key,
        private ?Publication $work = null,
        private ?Model $item = null,
    ) {}

    /**
     * @param  Model  $item  one of OaiSource::live(): the work itself, or something that belongs to it
     * @param  list<string>  $sets  beside that of its context and section, see OaiNames
     */
    public static function live(OaiIdentifier $identifier, Publication $work, Model $item, array $sets = []): self
    {
        return new self(
            (string) $identifier,
            CarbonImmutable::parse($item->getAttribute('changed')),
            [OaiSets::of($work->submission->context, $work->section), ...$sets],
            $item->getKey(),
            $work,
            $item,
        );
    }

    /** @param list<string> $sets that there are beside those of contexts and sections, see OaiNames */
    public static function deleted(Tombstone $tombstone, array $sets): self
    {
        return new self(
            $tombstone->oai_identifier,
            $tombstone->date_deleted->toImmutable(),
            [$tombstone->set_spec, ...array_values(array_filter($sets, fn (string $set) => $tombstone->getAttribute($set)))],
            $tombstone->id,
        );
    }

    public function isDeleted(): bool
    {
        return $this->work === null;
    }

    public function work(): Publication
    {
        return $this->work ?? throw new LogicException('Nothing but its name is left of a deleted record.');
    }

    /** What the record is about, if that is not the work as a whole. */
    public function item(): Model
    {
        return $this->item ?? $this->work();
    }
}
