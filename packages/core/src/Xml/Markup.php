<?php

namespace Pkp\Core\Xml;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use Pkp\Core\Support\Html;

/**
 * Rich text for the XML of others: as one line with simple formatting, for a
 * title, or as paragraphs and lists of JATS, for an abstract.
 *
 * A block is a paragraph, `['segments' => [['text' => …, 'formats' => […]], …]]`,
 * or a list, `['items' => [blocks, …], 'ordered' => bool]`.
 */
final readonly class Markup
{
    /** What stays of the formatting, and what it is called in JATS. */
    private const array FORMATS = [
        'i' => 'jats:italic', 'em' => 'jats:italic', 'b' => 'jats:bold', 'strong' => 'jats:bold',
        'u' => 'jats:underline', 'sup' => 'jats:sup', 'sub' => 'jats:sub',
    ];

    /** End the paragraph before them and begin a new one after them. */
    private const array BLOCKS = ['p', 'div', 'li', 'dl', 'dt', 'dd', 'blockquote', 'pre', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'table', 'tr', 'td', 'th'];

    /** @param list<array<string, mixed>> $blocks */
    private function __construct(private array $blocks) {}

    public static function of(string $html): self
    {
        if (trim($html) === '') {
            return new self([]);
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><body>'.Html::clean(XmlBuilder::clean($html)).'</body>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $body = $document->getElementsByTagName('body')->item(0);

        return new self($body === null ? [] : self::blocks($body->childNodes, []));
    }

    public function isEmpty(): bool
    {
        return $this->blocks === [];
    }

    /**
     * Paragraphs are separated by a space, items of a list by "; ". Nothing is
     * written if there is no text.
     *
     * @param  array<string, string>  $names  what the format calls an element if not like HTML, e.g. `['em' => 'i']`
     */
    public function writeInline(XmlBuilder $xml, string $element, array $names = []): void
    {
        if (! $this->isEmpty()) {
            $xml->mixed($element, [], fn () => self::writeSegments($xml, self::inline($this->blocks), fn (string $format) => $names[$format] ?? $format));
        }
    }

    public function writeJats(XmlBuilder $xml): void
    {
        self::writeBlocks($xml, $this->blocks, inItem: false);
    }

    /**
     * @param  iterable<DOMNode>  $nodes
     * @param  list<string>  $formats  those that the nodes are in, the outermost first
     * @return list<array<string, mixed>>
     */
    private static function blocks(iterable $nodes, array $formats): array
    {
        $blocks = [['segments' => []]];
        self::collect($nodes, $formats, $blocks);

        return array_values(array_filter(array_map(fn (array $block) => isset($block['segments']) ? self::tidy($block['segments']) : $block, $blocks)));
    }

    /**
     * @param  iterable<DOMNode>  $nodes
     * @param  list<string>  $formats
     * @param  list<array<string, mixed>>  $blocks  text goes into the last one
     */
    private static function collect(iterable $nodes, array $formats, array &$blocks): void
    {
        foreach ($nodes as $node) {
            if ($node instanceof DOMText) {
                $blocks[array_key_last($blocks)]['segments'][] = ['text' => $node->data, 'formats' => $formats];
            }

            if (! $node instanceof DOMElement) {
                continue;
            }

            $name = strtolower($node->nodeName);

            if ($name === 'ul' || $name === 'ol') {
                if ($items = self::items($node, $formats)) {
                    $blocks[] = ['items' => $items, 'ordered' => $name === 'ol'];
                }

                $blocks[] = ['segments' => []];
            } elseif ($name === 'br' || in_array($name, self::BLOCKS, true)) {
                $blocks[] = ['segments' => []];
                self::collect($node->childNodes, $formats, $blocks);
                $blocks[] = ['segments' => []];
            } else {
                self::collect($node->childNodes, isset(self::FORMATS[$name]) ? [...$formats, $name] : $formats, $blocks);
            }
        }
    }

    /**
     * What an editor left outside of the items, such as a list in a list, belongs to the item before.
     *
     * @param  list<string>  $formats
     * @return list<list<array<string, mixed>>>
     */
    private static function items(DOMElement $list, array $formats): array
    {
        $items = [];

        foreach ($list->childNodes as $child) {
            $isItem = $child instanceof DOMElement && strtolower($child->nodeName) === 'li';
            $blocks = self::blocks($isItem ? $child->childNodes : [$child], $formats);

            if ($blocks !== []) {
                $isItem || $items === [] ? $items[] = $blocks : array_push($items[array_key_last($items)], ...$blocks);
            }
        }

        return $items;
    }

    /**
     * One space where there are several, also across the segments, and none at the ends.
     *
     * @param  list<array{text: string, formats: list<string>}>  $segments
     * @return array{segments: list<array{text: string, formats: list<string>}>}|null
     */
    private static function tidy(array $segments): ?array
    {
        $tidy = [];
        $isAfterSpace = true;

        foreach ($segments as ['text' => $text, 'formats' => $formats]) {
            $text = preg_replace('/[\s\x{00A0}]+/u', ' ', $text);
            $text = $isAfterSpace ? ltrim($text, ' ') : $text;

            if ($text !== '') {
                $tidy[] = ['text' => $text, 'formats' => $formats];
                $isAfterSpace = str_ends_with($text, ' ');
            }
        }

        if ($tidy !== [] && $isAfterSpace) {
            $last = array_pop($tidy);

            if (($text = rtrim($last['text'], ' ')) !== '') {
                $tidy[] = [...$last, 'text' => $text];
            }
        }

        return $tidy === [] ? null : ['segments' => $tidy];
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     * @return list<array{text: string, formats: list<string>}>
     */
    private static function inline(array $blocks): array
    {
        $segments = [];

        foreach ($blocks as $position => $block) {
            if ($position > 0) {
                $segments[] = ['text' => ' ', 'formats' => []];
            }

            if (isset($block['segments'])) {
                array_push($segments, ...$block['segments']);

                continue;
            }

            foreach ($block['items'] as $number => $item) {
                if ($number > 0) {
                    $segments[] = ['text' => '; ', 'formats' => []];
                }

                array_push($segments, ...self::inline($item));
            }
        }

        return $segments;
    }

    /**
     * A list stands in a paragraph, but not one in an item of another list.
     *
     * @param  list<array<string, mixed>>  $blocks
     */
    private static function writeBlocks(XmlBuilder $xml, array $blocks, bool $inItem): void
    {
        foreach ($blocks as $block) {
            if (isset($block['segments'])) {
                $xml->mixed('jats:p', [], fn () => self::writeSegments($xml, $block['segments'], fn (string $format) => self::FORMATS[$format]));

                continue;
            }

            $list = fn () => $xml->group('jats:list', ['list-type' => $block['ordered'] ? 'order' : 'bullet'], function () use ($xml, $block) {
                foreach ($block['items'] as $item) {
                    $xml->group('jats:list-item', [], fn () => self::writeBlocks($xml, $item, inItem: true));
                }
            });

            $inItem ? $list() : $xml->group('jats:p', [], $list);
        }
    }

    /**
     * Neighbours with the same formatting are put into one element.
     *
     * @param  list<array{text: string, formats: list<string>}>  $segments
     * @param  callable(string): string  $name
     */
    private static function writeSegments(XmlBuilder $xml, array $segments, callable $name, int $depth = 0): void
    {
        while ($segments !== []) {
            $format = isset($segments[0]['formats'][$depth]) ? $name($segments[0]['formats'][$depth]) : null;

            if ($format === null) {
                $xml->text(array_shift($segments)['text']);

                continue;
            }

            $inside = [];

            while ($segments !== [] && isset($segments[0]['formats'][$depth]) && $name($segments[0]['formats'][$depth]) === $format) {
                $inside[] = array_shift($segments);
            }

            $xml->group($format, [], fn () => self::writeSegments($xml, $inside, $name, $depth + 1));
        }
    }
}
