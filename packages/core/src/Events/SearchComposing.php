<?php

namespace Pkp\Core\Events;

use Pkp\Core\Models\Publication;
use Pkp\Core\Support\Localized;

/** The search is about to learn a published work. Listeners can add texts that everybody finds it by. */
final class SearchComposing
{
    /** @var array<string, list<string>> */
    private array $texts = [];

    public function __construct(public readonly Publication $work) {}

    /** @param Localized|array<string, string> $texts by language, may have markup */
    public function add(Localized|array $texts): void
    {
        foreach ($texts instanceof Localized ? $texts->all() : $texts as $locale => $text) {
            $this->texts[$locale][] = $text;
        }
    }

    /** @return array<string, list<string>> by language */
    public function texts(): array
    {
        return $this->texts;
    }
}
