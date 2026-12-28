<?php

namespace App\Oai\Formats;

use App\Extensions\Contracts\OaiFormat;
use App\Models\Publication;
use App\Oai\ArticleMetadata;
use App\Xml\XmlBuilder;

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
        return ArticleMetadata::RELATIONS;
    }

    public function supports(Publication $article): bool
    {
        return true;
    }

    public function write(XmlBuilder $xml, Publication $article): void
    {
        $record = new MarcRecord($article);

        $xml->group('record', [
            'xmlns' => $this->namespace(),
            'xmlns:xsi' => 'http://www.w3.org/2001/XMLSchema-instance',
            'xsi:schemaLocation' => "{$this->namespace()} {$this->schema()}",
        ], function () use ($xml, $record) {
            $xml->leaf('leader', self::LEADER)->leaf('controlfield', $record->fixedData(), ['tag' => '008']);

            foreach ($record->fields() as $field) {
                $xml->group('datafield', ['tag' => $field->tag, 'ind1' => $field->indicators[0], 'ind2' => $field->indicators[1]], function () use ($xml, $field) {
                    foreach ($field->subfields as [$code, $value]) {
                        $xml->leaf('subfield', $value, ['code' => $code]);
                    }
                });
            }
        });
    }
}
