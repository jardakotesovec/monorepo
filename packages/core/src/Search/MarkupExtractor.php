<?php

namespace Pkp\Core\Search;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Dom\XMLDocument;
use DOMException;
use Pkp\Core\Extensions\Contracts\TextExtractor;
use Pkp\Core\Files\MimeType;

/** HTML and XML, e.g. articles in the JATS format. */
final class MarkupExtractor implements TextExtractor
{
    public function supports(string $mimeType): bool
    {
        return MimeType::isHtml($mimeType) || MimeType::isXml($mimeType);
    }

    public function extract(string $path, string $mimeType): string
    {
        $source = (string) file_get_contents($path);

        try {
            // Nothing is loaded from elsewhere, and entities stay as they are.
            $document = MimeType::isXml($mimeType)
                ? XMLDocument::createFromString($source, LIBXML_NONET | LIBXML_NOERROR)
                : HTMLDocument::createFromString($source, LIBXML_NOERROR);
        } catch (DOMException) {
            $document = HTMLDocument::createFromString($source, LIBXML_NOERROR);
        }

        return $document->documentElement === null ? '' : self::textOf($document->documentElement);
    }

    /** With a space between elements, or the last word of a paragraph would stick to the first of the next. */
    private static function textOf(Node $node): string
    {
        $text = '';

        foreach ($node->childNodes as $child) {
            $text .= match (true) {
                $child->nodeType === XML_TEXT_NODE, $child->nodeType === XML_CDATA_SECTION_NODE => $child->nodeValue,
                $child instanceof Element && ! in_array(strtolower($child->localName), ['script', 'style', 'template'], true) => self::textOf($child).(self::isInline($child) ? '' : ' '),
                default => '',
            };
        }

        return $text;
    }

    private static function isInline(Element $element): bool
    {
        return in_array(strtolower($element->localName), ['a', 'abbr', 'b', 'bold', 'cite', 'em', 'i', 'italic', 'small', 'span', 'strong', 'sub', 'sup', 'u', 'xref'], true);
    }
}
