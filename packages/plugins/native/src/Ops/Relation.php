<?php

namespace NativeXml\Ops;

use App\Enums\RelationStatus;
use Illuminate\Support\Str;
use NativeXml\Import\Session;
use Pkp\Core\ImportExport\Xml\Element;
use Pkp\Core\Models\Publication;
use Pkp\Core\Xml\XmlBuilder;

/**
 * Whether a preprint has appeared in a journal, too. The format has no elements for it, so it is a note that other programs
 * pass over:
 *
 *     <?ops-relation {"relationStatus":"published","vorDoi":"https://doi.org/10.1234/abc"}?>
 */
final readonly class Relation
{
    private const string NOTE = 'ops-relation';

    public function write(XmlBuilder $xml, Publication $preprint): void
    {
        if ($preprint->relation_status !== RelationStatus::Unknown) {
            $xml->instruction(self::NOTE, json_encode(
                array_filter(['relationStatus' => Str::camel($preprint->relation_status->name), 'vorDoi' => $preprint->vor_doi]),
                JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
            ));
        }
    }

    /** @return array{relation_status: RelationStatus, vor_doi: string|null} */
    public function read(Element $element, Session $session): array
    {
        $note = json_decode($element->notes[self::NOTE] ?? '', true);
        $status = array_find(RelationStatus::cases(), fn (RelationStatus $status) => Str::camel($status->name) === ($note['relationStatus'] ?? null)) ?? RelationStatus::Unknown;
        $address = $status === RelationStatus::Published ? $note['vorDoi'] ?? null : null;

        return [
            'relation_status' => $status,
            'vor_doi' => is_string($address) ? $session->valid($address, ['url:http,https', 'max:255']) : null,
        ];
    }
}
