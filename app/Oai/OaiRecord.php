<?php

namespace App\Oai;

use App\Models\Publication;
use App\Models\Tombstone;
use Carbon\CarbonImmutable;

/** An article that can be read, or one that could be read earlier. */
final readonly class OaiRecord
{
    /**
     * @param  list<string>  $sets
     * @param  Publication|null  $article  null if it is deleted
     */
    private function __construct(
        public string $identifier,
        public CarbonImmutable $changed,
        public array $sets,
        public ?Publication $article,
        public int $key,
    ) {}

    public static function live(Publication $article, bool $isOpen): self
    {
        return new self(
            (string) (self::isCurrent($article) ? OaiIdentifier::current($article->submission_id) : OaiIdentifier::ofVersion($article)),
            CarbonImmutable::parse($article->getAttribute('changed')),
            [OaiSets::of($article->submission->journal, $article->section), ...($isOpen ? [DriverSet::SET] : [])],
            $article,
            $article->id,
        );
    }

    public static function deleted(Tombstone $tombstone): self
    {
        return new self(
            $tombstone->oai_identifier,
            $tombstone->date_deleted->toImmutable(),
            [$tombstone->set_spec, ...($tombstone->driver ? [DriverSet::SET] : [])],
            null,
            $tombstone->id,
        );
    }

    public static function isCurrent(Publication $article): bool
    {
        return $article->submission->current_publication_id === $article->id;
    }
}
