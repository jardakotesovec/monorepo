<?php

namespace Pkp\Core\Testing;

use DOMDocument;
use DOMXPath;

/** Asks as a harvester does, and reads the answer. */
trait ReadsOai
{
    protected function harvest(string $query, string $path = 'moss'): DOMXPath
    {
        return $this->readOai((string) $this->get("/$path/oai?$query")->assertOk()->getContent());
    }

    /** With the prefixes "o" for the protocol and "dc" for Dublin Core. */
    protected function readOai(string $xml): DOMXPath
    {
        $document = new DOMDocument;
        $document->loadXML($xml);
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('o', 'http://www.openarchives.org/OAI/2.0/');
        $xpath->registerNamespace('dc', 'http://purl.org/dc/elements/1.1/');

        return $xpath;
    }

    /** @return list<string> */
    protected function values(DOMXPath $answer, string $path): array
    {
        return array_map(fn ($node) => $node->textContent, iterator_to_array($answer->query($path), false));
    }
}
