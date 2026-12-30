<?php

namespace NativeXml\Omp;

use App\Models\Market;
use App\Models\PublicationFormat;
use App\Onix\CodeList;
use App\Rules\OnixCode;
use NativeXml\Import\Session;
use Pkp\Core\ImportExport\Xml\Element;
use Pkp\Core\Xml\XmlBuilder;

/**
 * Which tax holds in the markets of a publication format. ONIX only has a place for one whose amount is known, so it is a note
 * that other programs pass over, with the codes of each market in their order:
 *
 *     <?omp-taxes [{"tax_type_code":"01","tax_rate_code":"S"},[]]?>
 */
final readonly class Taxes
{
    private const string NOTE = 'omp-taxes';

    /** By the column of a market. */
    private const array LISTS = ['tax_type_code' => CodeList::TaxTypes, 'tax_rate_code' => CodeList::TaxRates];

    public function write(XmlBuilder $xml, PublicationFormat $format): void
    {
        $taxes = $format->markets->map(fn (Market $market) => array_filter($market->only(array_keys(self::LISTS)), filled(...)));

        if ($taxes->contains(filled(...))) {
            $xml->instruction(self::NOTE, json_encode($taxes, JSON_HEX_TAG | JSON_THROW_ON_ERROR));
        }
    }

    /** @param Element $element the format, whose markets are saved already */
    public function take(Element $element, PublicationFormat $format, Session $session): void
    {
        $taxes = json_decode($element->notes[self::NOTE] ?? '', true);

        foreach ($format->markets as $position => $market) {
            foreach (self::LISTS as $column => $list) {
                $code = $taxes[$position][$column] ?? null;

                if (is_string($code)) {
                    $market->update([$column => $session->valid($code, [new OnixCode($list)])]);
                }
            }
        }
    }
}
