<?php

namespace App\Jats;

use Closure;
use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Dom\Text;
use Pkp\Core\Support\Html;
use Pkp\Core\Xml\XmlBuilder;

/**
 * Writes HTML as the elements of JATS: rich text of the metadata, or the text
 * of an article. What JATS has no element for is written as plain text, and
 * scripts, styles and forms are left out.
 */
final class HtmlContent
{
    private const array INLINE = [
        'i' => 'italic', 'em' => 'italic', 'b' => 'bold', 'strong' => 'bold', 'u' => 'underline', 'sup' => 'sup', 'sub' => 'sub',
        's' => 'strike', 'del' => 'strike', 'strike' => 'strike', 'code' => 'monospace', 'kbd' => 'monospace', 'samp' => 'monospace', 'tt' => 'monospace',
    ];

    /** Begin a new paragraph before and after. Those with an element of their own in JATS are in blocks(). */
    private const array BLOCKS = [
        'address', 'article', 'aside', 'body', 'center', 'dd', 'details', 'div', 'dl', 'dt', 'figcaption', 'figure', 'footer', 'header', 'li', 'main', 'p', 'section', 'summary',
    ];

    /** So many lists and quotations in each other. Deeper ones follow one after the other, as a file from elsewhere could have thousands. */
    private const int DEPTH = 20;

    private const array LEFT_OUT = ['audio', 'button', 'canvas', 'embed', 'form', 'head', 'iframe', 'input', 'link', 'meta', 'nav', 'noscript', 'object', 'script', 'select', 'style', 'svg', 'template', 'textarea', 'title', 'video'];

    /** In how many lists and quotations it is at the moment. */
    private int $depth = 0;

    /** @var array<string, string> identifiers that are not written yet, by the type that JATS calls them */
    private array $identifiers = [];

    /** @param (Closure(string): (string|null))|null $image gives the address of a picture. Without it there are none */
    public function __construct(private readonly XmlBuilder $xml, private readonly ?Closure $image = null) {}

    public static function isEmpty(?string $html): bool
    {
        return preg_match('/[^\s\x{A0}]/u', Html::text($html)) !== 1;
    }

    /**
     * One line, e.g. a title. Nothing is written if there is no text.
     *
     * @param  array<string, string|int|null>  $attributes
     * @param  array<string, string>  $identifiers  what is marked where the text has it, and added at the end if it has not. By type
     */
    public function line(string $element, ?string $html, array $attributes = [], array $identifiers = []): void
    {
        if (self::isEmpty($html)) {
            return;
        }

        $this->identifiers = $identifiers;
        $this->xml->mixed($element, $attributes, function () use ($html) {
            $this->inline($this->nodesOf((string) $html), isStart: true);

            foreach ($this->identifiers as $type => $identifier) {
                $this->xml->text(' ');
                $this->identifier($type, $identifier);
            }
        });
        $this->identifiers = [];
    }

    /**
     * An element with paragraphs, lists and tables. Nothing is written if there is no text.
     *
     * @param  array<string, string|int|null>  $attributes
     * @param  bool  $hasOnlyParagraphs  as in a footnote, where everything else has to be in one
     * @param  (Closure(): mixed)|null  $before  writes what comes first, e.g. a title
     */
    public function group(string $element, ?string $html, array $attributes = [], bool $hasOnlyParagraphs = false, ?Closure $before = null): void
    {
        if (self::isEmpty($html)) {
            return;
        }

        $this->xml->group($element, $attributes, function () use ($element, $html, $hasOnlyParagraphs, $before) {
            if ($before !== null) {
                $before();
            }

            $blocks = $this->blocks($this->nodesOf((string) $html));
            $hasOnlyParagraphs ? $this->write($blocks, []) : $this->sections($blocks, str_ends_with($element, 'abstract') ? [] : null);
        });
    }

    /** Paragraphs, lists and tables one after the other, with headings as bold paragraphs. */
    public function paragraphs(?string $html): void
    {
        $this->write($this->blocks($this->nodesOf((string) $html)), null);
    }

    /** @return list<Node> */
    private function nodesOf(string $html): array
    {
        $document = HTMLDocument::createFromString(
            stripos($html, '<body') === false ? "<!DOCTYPE html><body>$html" : $html,
            LIBXML_NOERROR, 'UTF-8',
        );

        return $document->body === null ? [] : iterator_to_array($document->body->childNodes, false);
    }

    /**
     * @param  iterable<Node>  $nodes
     * @return list<array{0: string, 1: mixed, 2?: mixed}> kind and content
     */
    private function blocks(iterable $nodes): array
    {
        $blocks = [];
        $line = [];
        $finish = function () use (&$blocks, &$line) {
            if (array_any($line, $this->isVisible(...))) {
                $blocks[] = ['p', $line];
            }

            $line = [];
        };

        foreach ($nodes as $node) {
            $name = $node instanceof Element ? strtolower($node->localName) : null;

            if ($name === null || (! $this->isBlock($name) && ! $this->hasBlocks($node))) {
                $line[] = $node;

                continue;
            }

            $finish();

            match (true) {
                in_array($name, ['br', 'hr'], true) => null,
                in_array($name, ['ul', 'ol', 'blockquote'], true) && $this->depth >= self::DEPTH => array_push($blocks, ...$this->blocks($node->childNodes)),
                in_array($name, ['ul', 'ol'], true) => $blocks[] = ['list', $this->nested(fn () => $this->items($node)), $name === 'ol'],
                $name === 'table' => $blocks[] = ['table-wrap', $node],
                $name === 'blockquote' => $blocks[] = ['disp-quote', $this->nested(fn () => $this->blocks($node->childNodes))],
                $name === 'pre' => $blocks[] = ['preformat', $node->textContent],
                preg_match('/^h([1-6])$/', $name, $level) === 1 => $blocks[] = ['title', iterator_to_array($node->childNodes, false), (int) $level[1]],
                default => array_push($blocks, ...$this->blocks($node->childNodes)),
            };
        }

        $finish();

        return array_values(array_filter($blocks, fn (array $block) => match ($block[0]) {
            'title' => array_any($block[1], $this->isVisible(...)),
            'preformat' => trim($block[1]) !== '',
            'table-wrap' => $block[1]->querySelector('td, th') !== null,
            default => $block[1] !== [],
        }));
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $content
     * @return T
     */
    private function nested(Closure $content): mixed
    {
        $this->depth++;

        try {
            return $content();
        } finally {
            $this->depth--;
        }
    }

    private function isBlock(string $name): bool
    {
        return in_array($name, self::BLOCKS, true) || in_array($name, ['br', 'hr', 'ul', 'ol', 'table', 'blockquote', 'pre', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true);
    }

    /** Some editors put paragraphs into a <span> or <a>. */
    private function hasBlocks(Element $element): bool
    {
        return ! in_array(strtolower($element->localName), self::LEFT_OUT, true)
            && $element->querySelector('p, div, ul, ol, table, blockquote, pre, h1, h2, h3, h4, h5, h6, section, article, figure, dl') !== null;
    }

    private function isVisible(Node $node): bool
    {
        if ($node instanceof Element) {
            $name = strtolower($node->localName);

            return ! in_array($name, self::LEFT_OUT, true)
                && (($name === 'img' && $this->addressOf($node) !== null) || array_any(iterator_to_array($node->childNodes, false), $this->isVisible(...)));
        }

        return $node instanceof Text && preg_match('/[^\s\x{A0}]/u', $node->data) === 1;
    }

    /**
     * What an editor left outside of the items, such as a list in a list, belongs to the item before.
     *
     * @return list<list<array{0: string, 1: mixed, 2?: mixed}>>
     */
    private function items(Element $list): array
    {
        $items = [];

        foreach ($list->childNodes as $child) {
            $blocks = $this->blocks([$child]);

            if ($blocks === []) {
                continue;
            }

            $items === [] || ($child instanceof Element && strtolower($child->localName) === 'li')
                ? $items[] = $blocks
                : array_push($items[array_key_last($items)], ...$blocks);
        }

        return $items;
    }

    /**
     * What follows a heading, up to the next one of its rank, is a section.
     *
     * @param  list<array{0: string, 1: mixed, 2?: mixed}>  $blocks
     * @param  list<string>|null  $allowed  what may stand beside paragraphs before the first heading
     */
    private function sections(array $blocks, ?array $allowed = null): void
    {
        $isHeading = fn (array $block, int $level = 6) => $block[0] === 'title' && $block[2] <= $level;
        $first = array_find_key($blocks, fn (array $block) => $isHeading($block)) ?? count($blocks);
        $this->write(array_slice($blocks, 0, $first), $allowed);

        for ($i = $first; $i < count($blocks); $i = $end) {
            $heading = $blocks[$i];
            $end = $i + 1;

            while ($end < count($blocks) && ! $isHeading($blocks[$end], $heading[2])) {
                $end++;
            }

            $this->xml->group('sec', [], function () use ($heading, $blocks, $i, $end) {
                $this->xml->mixed('title', [], fn () => $this->inline($heading[1], isStart: true));
                $this->sections(array_slice($blocks, $i + 1, $end - $i - 1));
            });
        }
    }

    /**
     * @param  list<array{0: string, 1: mixed, 2?: mixed}>  $blocks
     * @param  list<string>|null  $allowed  what may stand beside paragraphs, the rest is written into one. Null for all
     */
    private function write(array $blocks, ?array $allowed): void
    {
        foreach ($blocks as $block) {
            $write = fn () => match ($block[0]) {
                'title' => $this->xml->mixed('p', [], fn () => $this->xml->group('bold', [], fn () => $this->inline($block[1], isStart: true))),
                'list' => $this->xml->group('list', ['list-type' => $block[2] ? 'order' : 'bullet'], function () use ($block) {
                    foreach ($block[1] as $item) {
                        $this->xml->group('list-item', [], fn () => $this->write($item, ['list']));
                    }
                }),
                'disp-quote' => $this->xml->group('disp-quote', [], fn () => $this->write($block[1], ['list'])),
                'preformat' => $this->xml->mixed('preformat', [], fn () => $this->xml->text($block[1])),
                'table-wrap' => $this->table($block[1]),
                default => $this->xml->mixed('p', [], fn () => $this->inline($block[1], isStart: true)),
            };

            in_array($block[0], ['p', 'title'], true) || $allowed === null || in_array($block[0], $allowed, true)
                ? $write()
                : $this->xml->group('p', [], $write);
        }
    }

    private function table(Element $table): void
    {
        $rows = ['thead' => [], 'tbody' => []];

        foreach ($table->querySelectorAll('tr') as $row) {
            if ($row->closest('table') === $table && $row->querySelector('td, th') !== null) {
                $rows[strtolower((string) $row->parentElement?->localName) === 'thead' ? 'thead' : 'tbody'][] = $row;
            }
        }

        // There is no table with a head only.
        $rows = $rows['tbody'] === [] ? ['thead' => [], 'tbody' => $rows['thead']] : $rows;
        $caption = $table->querySelector('caption');

        $this->xml->group('table-wrap', [], function () use ($rows, $caption) {
            if ($caption !== null && $this->isVisible($caption)) {
                $this->xml->group('caption', [], fn () => $this->xml->mixed('p', [], fn () => $this->inline(iterator_to_array($caption->childNodes, false), isStart: true)));
            }

            $this->xml->group('table', [], function () use ($rows) {
                foreach (array_filter($rows) as $part => $list) {
                    $this->xml->group($part, [], fn () => array_map($this->row(...), $list));
                }
            });
        });
    }

    private function row(Element $row): void
    {
        $this->xml->group('tr', [], function () use ($row) {
            foreach ($row->childNodes as $cell) {
                $name = $cell instanceof Element ? strtolower($cell->localName) : '';

                if (! in_array($name, ['td', 'th'], true)) {
                    continue;
                }

                $blocks = $this->blocks($cell->childNodes);
                $span = fn (string $attribute) => ctype_digit((string) $cell->getAttribute($attribute)) && (int) $cell->getAttribute($attribute) > 1 ? (int) $cell->getAttribute($attribute) : null;
                $attributes = ['colspan' => $span('colspan'), 'rowspan' => $span('rowspan')];

                count($blocks) === 1 && $blocks[0][0] === 'p'
                    ? $this->xml->mixed($name, $attributes, fn () => $this->inline($blocks[0][1], isStart: true))
                    : $this->xml->group($name, $attributes, fn () => $this->write($blocks, ['list']));
            }
        });
    }

    /**
     * @param  iterable<Node>  $nodes
     * @param  bool  $isStart  spaces at the beginning are left out
     */
    private function inline(iterable $nodes, bool $isStart = false, bool $isInLink = false): void
    {
        foreach ($nodes as $node) {
            if ($node instanceof Text) {
                $text = (string) preg_replace('/[ \t\r\n]+/', ' ', $node->data);
                $this->text($isStart ? ltrim($text, ' ') : $text, $isInLink);
                $isStart = $isStart && trim($text) === '';

                continue;
            }

            $name = $node instanceof Element ? strtolower($node->localName) : '';

            if ($name === '' || in_array($name, self::LEFT_OUT, true)) {
                continue;
            }

            $inside = fn () => $this->inline($node->childNodes, $isStart, $isInLink || $name === 'a');

            if ($name === 'a' && ! $isInLink) {
                $this->link($node, $inside);
            } elseif ($name === 'img') {
                $this->picture($node);
            } elseif (isset(self::INLINE[$name]) && $this->isVisible($node)) {
                $this->xml->group(self::INLINE[$name], [], $inside);
            } else {
                // Words of two lines or paragraphs do not belong together.
                $this->isBlock($name) && $this->xml->text(' ');
                $inside();
            }

            $isStart = $isStart && ! $this->isVisible($node);
        }
    }

    private function text(string $text, bool $isInLink): void
    {
        foreach ($isInLink ? [] : $this->identifiers as $type => $identifier) {
            [$before, $after] = $this->around($text, $identifier) ?? [null, null];

            if ($before === null) {
                continue;
            }

            unset($this->identifiers[$type]);
            $this->text($before, false);
            $this->identifier($type, $identifier);
            $this->text($after, false);

            return;
        }

        $this->xml->text($text);
    }

    /** The address of an identifier is the identifier, too: doi.org/10.1234/abc. */
    private function link(Element $link, Closure $inside): void
    {
        $address = trim((string) $link->getAttribute('href'));

        if (preg_match('~^(https?|mailto|ftp):~i', $address) !== 1 || ! $this->isVisible($link)) {
            $inside();

            return;
        }

        foreach ($this->identifiers as $type => $identifier) {
            $parts = $this->around($link->textContent, $identifier);

            if ($parts !== null && preg_match('~^$|(?:doi\.org|hdl\.handle\.net|arxiv\.org/(?:abs|pdf))/$~i', trim($parts[0])) === 1) {
                unset($this->identifiers[$type]);
                $this->xml->text($parts[0]);
                $this->identifier($type, $identifier, $address);
                $this->xml->text($parts[1]);

                return;
            }
        }

        $this->xml->group('ext-link', ['ext-link-type' => 'uri', 'xlink:href' => $address], $inside);
    }

    /** @return array{string, string}|null what is before and after it, null if the text does not have it as a word of its own */
    private function around(string $text, string $identifier): ?array
    {
        return preg_match('~^(|.*?[\s(\[<"\':/])'.preg_quote($identifier, '~').'(?![\w/-])(.*)$~isuD', $text, $match) === 1 ? [$match[1], $match[2]] : null;
    }

    private function identifier(string $type, string $identifier, ?string $address = null): void
    {
        $this->xml->group('pub-id', ['pub-id-type' => $type, 'xlink:href' => $address], fn () => $this->xml->text($identifier));
    }

    private function picture(Element $image): void
    {
        if (($address = $this->addressOf($image)) !== null) {
            $this->xml->group('inline-graphic', ['xlink:href' => $address], fn () => $this->xml->leaf('alt-text', $image->getAttribute('alt')));
        }
    }

    private function addressOf(Element $image): ?string
    {
        $source = trim((string) $image->getAttribute('src'));

        return $this->image === null || $source === '' || str_starts_with($source, 'data:') ? null : ($this->image)($source);
    }
}
