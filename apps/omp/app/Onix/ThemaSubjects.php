<?php

namespace App\Onix;

use Pkp\Core\Enums\MetadataRequirement;
use Pkp\Core\Enums\VocabularyType;
use Pkp\Core\Extensions\Contracts\TermSource;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Support\Term;

/** Offers Thema for the subjects of books. The press says whether beside its own words, or alone. */
final readonly class ThemaSubjects implements TermSource
{
    public function __construct(private Thema $thema) {}

    public function isUsed(Press $press, VocabularyType $vocabulary): bool
    {
        return $vocabulary === VocabularyType::Subjects && $press->thema !== MetadataRequirement::Off;
    }

    public function isExclusive(Press $press): bool
    {
        return $press->thema === MetadataRequirement::Required;
    }

    public function keeps(Term $term): bool
    {
        return $term->source !== Thema::SOURCE || $this->thema->has((string) $term->identifier);
    }

    public function search(string $text, string $locale): array
    {
        $names = $this->thema->search($text, $locale);

        return array_map(fn (string $code, string $name) => new Term($name, Thema::SOURCE, $code), array_keys($names), $names);
    }
}
