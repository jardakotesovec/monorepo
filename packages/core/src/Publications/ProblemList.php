<?php

namespace Pkp\Core\Publications;

/**
 * What is missing or wrong, by property as in the API, e.g. "title.en". Plugins
 * can add to it, see the events CheckingSubmission and CheckingPublication.
 */
final class ProblemList
{
    /** @var array<string, list<string>> */
    private array $problems = [];

    public function add(string $property, string $message): void
    {
        $this->problems[$property][] = $message;
    }

    public function isEmpty(): bool
    {
        return $this->problems === [];
    }

    /** @return array<string, list<string>> */
    public function all(): array
    {
        return $this->problems;
    }

    /** @return list<array{property: string, locale: string|null, message: string}> for the API */
    public function describe(): array
    {
        $described = [];

        foreach ($this->problems as $key => $messages) {
            [$property, $locale] = [...explode('.', $key, 2), null];

            foreach ($messages as $message) {
                $described[] = ['property' => $property, 'locale' => $locale, 'message' => $message];
            }
        }

        return $described;
    }
}
