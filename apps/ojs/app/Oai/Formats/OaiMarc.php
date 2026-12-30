<?php

namespace App\Oai\Formats;

use Pkp\Core\Extensions\Contracts\OaiFormat;
use Pkp\Core\Oai\OaiRecord;
use Pkp\Core\Publications\WorkMetadata;
use Pkp\Core\Xml\XmlBuilder;

/** MARC 21 in the XML of the first OAI protocol, which older harvesters read. */
final class OaiMarc implements OaiFormat
{
    public function prefix(): string
    {
        return 'oai_marc';
    }

    public function schema(): string
    {
        return 'http://www.openarchives.org/OAI/1.1/oai_marc.xsd';
    }

    public function namespace(): string
    {
        return 'http://www.openarchives.org/OAI/1.1/oai_marc';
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

        $xml->group('oai_marc', [
            'status' => 'c', 'type' => 'a', 'level' => 'm', 'encLvl' => '3', 'catForm' => 'u',
            'xmlns' => $this->namespace(),
            'xmlns:xsi' => 'http://www.w3.org/2001/XMLSchema-instance',
            'xsi:schemaLocation' => "{$this->namespace()} {$this->schema()}",
        ], function () use ($xml, $marc) {
            // The schema wants the quotes, so that no blank at the end gets lost.
            $data = $marc->fixedData();
            $xml->leaf('fixfield', $data === null ? null : "\"$data\"", ['id' => '008']);

            foreach ($marc->fields() as $field) {
                $xml->group('varfield', ['id' => $field->tag, 'i1' => $field->indicators[0], 'i2' => $field->indicators[1]], function () use ($xml, $field) {
                    foreach ($field->subfields as [$code, $value]) {
                        $xml->leaf('subfield', $value, ['label' => $code]);
                    }
                });
            }
        });
    }
}
