<?php

namespace Pkp\Core\Oai;

use Pkp\Core\Extensions\Contracts\OaiFormat;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Publications\WorkMetadata;
use Pkp\Core\Xml\XmlBuilder;

/** Simple Dublin Core, which every repository has to offer. What it says of a record is up to the application. */
abstract class DublinCoreFormat implements OaiFormat
{
    /** @return iterable<array{string, string|null, string|null}> name, value and its language. Without a value it is left out */
    abstract protected function elements(OaiRecord $record, WorkMetadata $metadata): iterable;

    final public function prefix(): string
    {
        return 'oai_dc';
    }

    final public function schema(): string
    {
        return 'http://www.openarchives.org/OAI/2.0/oai_dc.xsd';
    }

    final public function namespace(): string
    {
        return 'http://www.openarchives.org/OAI/2.0/oai_dc/';
    }

    final public function supports(OaiRecord $record): bool
    {
        return true;
    }

    final public function write(XmlBuilder $xml, OaiRecord $record): void
    {
        $xml->group('oai_dc:dc', [
            'xmlns:oai_dc' => $this->namespace(),
            'xmlns:dc' => 'http://purl.org/dc/elements/1.1/',
            'xmlns:xsi' => 'http://www.w3.org/2001/XMLSchema-instance',
            'xsi:schemaLocation' => "{$this->namespace()} {$this->schema()}",
        ], function () use ($xml, $record) {
            foreach ($this->elements($record, new WorkMetadata($record->work())) as [$name, $value, $locale]) {
                $xml->leaf("dc:$name", $value, ['xml:lang' => $locale === null ? null : Languages::toBcp47($locale)]);
            }
        });
    }

    /**
     * @param  array<string, string|list<string>>  $values  by language
     * @return iterable<array{string, string, string}>
     */
    final protected function localized(string $name, array $values): iterable
    {
        foreach ($values as $locale => $texts) {
            foreach ((array) $texts as $text) {
                yield [$name, $text, $locale];
            }
        }
    }
}
