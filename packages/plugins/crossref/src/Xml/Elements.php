<?php

namespace Crossref\Xml;

use Closure;
use DateTimeInterface;
use Pkp\Core\Models\Doi;
use Pkp\Core\Xml\XmlBuilder;

/** What records of every kind have. */
final readonly class Elements
{
    public function __construct(private XmlBuilder $xml) {}

    public function date(string $element, DateTimeInterface $date, ?string $medium = null): void
    {
        $this->xml->group($element, ['media_type' => $medium], fn () => $this->xml
            ->leaf('month', $date->format('m'))
            ->leaf('day', $date->format('d'))
            ->leaf('year', $date->format('Y')));
    }

    /** @param (Closure(): mixed)|null $collections */
    public function doi(Doi $doi, string $address, ?Closure $collections = null): void
    {
        $this->xml->group('doi_data', [], function () use ($doi, $address, $collections) {
            $this->xml->leaf('doi', $doi->doi)->leaf('resource', $address);

            if ($collections !== null) {
                $collections();
            }
        });
    }
}
