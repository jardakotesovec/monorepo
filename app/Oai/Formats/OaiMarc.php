<?php

namespace App\Oai\Formats;

use App\Extensions\Contracts\OaiFormat;
use App\Models\Publication;
use App\Oai\ArticleMetadata;
use App\Xml\XmlBuilder;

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
        return ArticleMetadata::RELATIONS;
    }

    public function supports(Publication $article): bool
    {
        return true;
    }

    public function write(XmlBuilder $xml, Publication $article): void
    {
        $record = new MarcRecord($article);

        $xml->group('oai_marc', [
            'status' => 'c', 'type' => 'a', 'level' => 'm', 'encLvl' => '3', 'catForm' => 'u',
            'xmlns' => $this->namespace(),
            'xmlns:xsi' => 'http://www.w3.org/2001/XMLSchema-instance',
            'xsi:schemaLocation' => "{$this->namespace()} {$this->schema()}",
        ], function () use ($xml, $record) {
            // The schema wants the quotes, so that no blank at the end gets lost.
            $data = $record->fixedData();
            $xml->leaf('fixfield', $data === null ? null : "\"$data\"", ['id' => '008']);

            foreach ($record->fields() as $field) {
                $xml->group('varfield', ['id' => $field->tag, 'i1' => $field->indicators[0], 'i2' => $field->indicators[1]], function () use ($xml, $field) {
                    foreach ($field->subfields as [$code, $value]) {
                        $xml->leaf('subfield', $value, ['label' => $code]);
                    }
                });
            }
        });
    }
}
