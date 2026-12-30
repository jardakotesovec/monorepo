<?php

namespace Pkp\Core\Usage;

use Pkp\Core\Package;

/** Programs that read for others, from the list of COUNTER. Their visits do not count. */
final class Robots
{
    private const string LIST = 'data/counter-robots.txt';

    /** @var list<string>|null */
    private ?array $patterns = null;

    /** @var array<string, bool> the same few names come thousands of times */
    private array $known = [];

    public function isRobot(string $userAgent): bool
    {
        return $this->known[$userAgent] ??= array_any($this->patterns(), fn (string $pattern) => preg_match($pattern, $userAgent) === 1);
    }

    /** @return list<string> */
    private function patterns(): array
    {
        return $this->patterns ??= array_map(
            fn (string $line) => '~'.str_replace('~', '\~', $line).'~ui',
            array_values(array_filter(
                array_map(trim(...), file(Package::path('resources/'.self::LIST))),
                fn (string $line) => $line !== '' && ! str_starts_with($line, '#'),
            )),
        );
    }
}
