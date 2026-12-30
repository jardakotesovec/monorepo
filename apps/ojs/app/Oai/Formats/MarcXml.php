<?php

namespace App\Oai\Formats;

use Pkp\Core\Extensions\Contracts\OaiFormat;
use Pkp\Core\Oai\OaiRecord;
use Pkp\Core\Publications\WorkMetadata;
use Pkp\Core\Xml\XmlBuilder;

/** MARC 21 in the XML of the Library of Congress. */
final class MarcXml implements OaiFormat
{
    /** A new record of a part of a serial, in Unicode. The lengths are always 0 in XML. */
    private const string LEADER = '     nmb a2200000Iu 4500';

    public function prefix(): string
    {
        return 'marcxml';
    }

    public function schema(): string
    {
        return 'https://www.loc.gov/standards/marcxml/schema/MARC21slim.xsd';
    }

    public function namespace(): string
    {
        return 'http://www.loc.gov/MARC21/slim';
    }

    public function relations(): array
    {
        return [...WorkMetadata::relations(), ...MarcRecord::RELATIONS];
    }

    public function supports(OaiRecord $record): bool
    {
        return true;
    }

    public function write(XmlBuilder $xml, OaiRecord $record): void
    {
        $marc = new MarcRecord($record->work());

        $xml->group('record', [
            'xmlns' => $this->namespace(),
            'xmlns:xsi' => 'http://www.w3.org/2001/XMLSchema-instance',
            'xsi:schemaLocation' => "{$this->namespace()} {$this->schema()}",
        ], function () use ($xml, $marc) {
            $xml->leaf('leader', self::LEADER)->leaf('controlfield', $marc->fixedData(), ['tag' => '008']);

            foreach ($marc->fields() as $field) {
                $xml->group('datafield', ['tag' => $field->tag, 'ind1' => $field->indicators[0], 'ind2' => $field->indicators[1]], function () use ($xml, $field) {
                    foreach ($field->subfields as [$code, $value]) {
                        $xml->leaf('subfield', $value, ['code' => $code]);
                    }
                });
            }
        });
    }
}
