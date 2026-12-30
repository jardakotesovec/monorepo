<?php

namespace Tests\Feature\Business;

use Pkp\Core\Extensions\Contracts\OaiFormat;
use Pkp\Core\Oai\OaiRecord;
use Pkp\Core\Xml\XmlBuilder;

/** As a plugin would add it. Has nothing for articles that are called "No". */
final class TitleFormat implements OaiFormat
{
    public function prefix(): string
    {
        return 'title';
    }

    public function schema(): string
    {
        return 'https://example.org/title.xsd';
    }

    public function namespace(): string
    {
        return 'https://example.org/title';
    }

    public function relations(): array
    {
        return [];
    }

    public function supports(OaiRecord $record): bool
    {
        return $record->work()->title->in('en') !== 'No';
    }

    public function write(XmlBuilder $xml, OaiRecord $record): void
    {
        $xml->leaf('title', $record->work()->title->in('en'), ['xmlns' => $this->namespace()]);
    }
}
