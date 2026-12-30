<?php

namespace Pkp\Core\Oai;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** What a harvester asks: a verb with its arguments, each at most once. */
final readonly class OaiRequest
{
    private const array ARGUMENTS = [
        'Identify' => [],
        'ListMetadataFormats' => ['identifier' => false],
        'ListSets' => ['resumptionToken' => false],
        'GetRecord' => ['identifier' => true, 'metadataPrefix' => true],
        'ListIdentifiers' => ['metadataPrefix' => true, 'from' => false, 'until' => false, 'set' => false, 'resumptionToken' => false],
        'ListRecords' => ['metadataPrefix' => true, 'from' => false, 'until' => false, 'set' => false, 'resumptionToken' => false],
    ];

    /** What the answer repeats has to fit its schema. Only sets of deleted records can have "%" and "+", as version 3.3 encoded them. */
    private const array SYNTAX = [
        'metadataPrefix' => "/^[\w.!~*'()-]+$/D",
        'set' => "/^[\w.!~*'():%+-]+$/D",
        'identifier' => "/^([\w.:\/?@!$&'()*+,;=~-]|%[\dA-Fa-f]{2})+$/D",
    ];

    /** @param array<string, string> $arguments */
    private function __construct(public string $verb, public array $arguments) {}

    public static function from(Request $request): self
    {
        $arguments = self::arguments($request);
        $verb = $arguments['verb'] ?? '';
        unset($arguments['verb']);
        $known = self::ARGUMENTS[$verb] ?? throw OaiException::badVerb();

        if ($unknown = array_diff_key($arguments, $known)) {
            throw self::notAllowed($unknown);
        }

        if (isset($arguments['resumptionToken'])) {
            return count($arguments) === 1
                ? new self($verb, $arguments)
                : throw self::notAllowed(array_diff_key($arguments, ['resumptionToken' => true]));
        }

        foreach (array_filter($known) as $name => $isRequired) {
            if (($arguments[$name] ?? '') === '') {
                throw OaiException::badArgument("Missing $name parameter");
            }
        }

        foreach (array_intersect_key($arguments, self::SYNTAX) as $name => $value) {
            if ($value === '') {
                // Counts as none.
                unset($arguments[$name]);
            } elseif (preg_match(self::SYNTAX[$name], $value) !== 1) {
                throw OaiException::badArgument("Illegal $name parameter");
            }
        }

        return new self($verb, $arguments);
    }

    public function get(string $name): ?string
    {
        return $this->arguments[$name] ?? null;
    }

    public function filter(): OaiFilter
    {
        [$from, $until] = [$this->get('from'), $this->get('until')];

        if ($from !== null && $until !== null && strlen($from) !== strlen($until)) {
            throw OaiException::badArgument('until and from parameters must be of the same granularity');
        }

        $first = $from === null ? null : $this->time('from', $from);
        $last = $until === null ? null : $this->time('until', $until);

        if ($first && $last && $first->isAfter($last)) {
            throw OaiException::badArgument('until parameter must be greater than or equal to from parameter');
        }

        return new OaiFilter($first, strlen((string) $until) === 10 ? $last?->addDay() : $last?->addSecond(), $this->get('set'));
    }

    private function time(string $name, string $value): CarbonImmutable
    {
        $format = strlen($value) === 10 ? 'Y-m-d' : 'Y-m-d\TH:i:s\Z';

        // A date like February 30 would become one in March.
        return preg_match('/^[0-9TZ:-]+$/D', $value) === 1
            && CarbonImmutable::canBeCreatedFromFormat($value, $format)
            && ($time = CarbonImmutable::createFromFormat("!$format", $value, 'UTC'))->format($format) === $value
                ? $time
                : throw OaiException::badArgument("Illegal $name parameter");
    }

    /** @param non-empty-array<string, mixed> $arguments */
    private static function notAllowed(array $arguments): OaiException
    {
        return OaiException::badArgument(array_key_first($arguments).' is an illegal parameter');
    }

    /**
     * PHP would keep only the last of several values.
     *
     * @return array<string, string>
     */
    private static function arguments(Request $request): array
    {
        $source = $request->isMethod('POST') ? $request->getContent() : (string) $request->server('QUERY_STRING');
        $arguments = [];

        foreach (array_filter(explode('&', $source), filled(...)) as $pair) {
            [$name, $value] = array_map(urldecode(...), [...explode('=', $pair, 2), '']);

            if (isset($arguments[$name])) {
                throw $name === 'verb' ? OaiException::badVerb() : OaiException::badArgument("Multiple values are not allowed for the $name parameter");
            }

            $arguments[$name] = mb_check_encoding($value, 'UTF-8') ? $value : throw OaiException::badArgument("Illegal $name parameter");
        }

        return $arguments;
    }
}
