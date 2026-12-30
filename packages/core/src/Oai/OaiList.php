<?php

namespace Pkp\Core\Oai;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\OaiResumptionToken;

/**
 * A long list, given in pages. The token at the end of a page says what was
 * asked and where the next one begins. It works more than once, in case an
 * answer gets lost.
 */
final class OaiList
{
    private const int HOURS = 24;

    /** @param array{0: 'live'|'deleted', 1: int}|null $after the last record of the page before, for sets the number of them */
    private function __construct(
        private readonly string $verb,
        private readonly ?int $contextId,
        public readonly ?string $prefix,
        public readonly OaiFilter $filter,
        public ?array $after = null,
        /** How many came before this page. */
        public int $position = 0,
        public ?int $total = null,
    ) {}

    public static function start(OaiRequest $request, ?Context $context): self
    {
        $token = $request->get('resumptionToken');

        return $token === null
            ? new self($request->verb, $context?->id, $request->get('metadataPrefix'), $request->filter())
            : self::resume($token, $request->verb, $context);
    }

    /** @param array{0: 'live'|'deleted', 1: int} $after */
    public function tokenAfter(array $after, int $position): OaiResumptionToken
    {
        return OaiResumptionToken::create([
            'token' => Str::random(32),
            'expire' => now()->addHours(self::HOURS),
            'record_offset' => $position,
            'params' => [
                'verb' => $this->verb,
                'contextId' => $this->contextId,
                'prefix' => $this->prefix,
                'from' => $this->filter->from?->toIso8601ZuluString(),
                'before' => $this->filter->before?->toIso8601ZuluString(),
                'set' => $this->filter->set,
                'after' => $after,
                'total' => $this->total,
            ],
        ]);
    }

    private static function resume(string $token, string $verb, ?Context $context): self
    {
        $saved = OaiResumptionToken::query()->valid()->firstWhere('token', $token);
        $params = $saved?->params;

        // Those of the version before have other parameters.
        if (! isset($params['verb'], $params['after']) || $params['verb'] !== $verb || $params['contextId'] !== $context?->id) {
            throw OaiException::badToken();
        }

        $time = fn (?string $time) => $time === null ? null : CarbonImmutable::parse($time);

        return new self(
            $verb,
            $params['contextId'],
            $params['prefix'],
            new OaiFilter($time($params['from']), $time($params['before']), $params['set']),
            $params['after'],
            $saved->record_offset,
            $params['total'],
        );
    }
}
