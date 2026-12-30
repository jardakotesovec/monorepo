<?php

namespace Pkp\Core\Xml;

use Closure;
use Pkp\Core\Support\Localized;
use RuntimeException;
use Stringable;
use XMLWriter;

/**
 * Writes an XML document for another system.
 *
 *     $xml = new XmlBuilder;
 *     $xml->group('context', ['language' => 'en'], function () use ($xml) {
 *         $xml->leaf('title', 'Salt & Water');
 *         $xml->leaf('issn', $issn, ['media_type' => 'print']);
 *     });
 *     $xml->toString();
 *
 * Text is escaped, and signs that XML does not allow are left out. An attribute
 * that is null is not written, and neither is a leaf without text.
 */
final readonly class XmlBuilder
{
    /** Divisible by three, so that the encoded parts fit together. */
    private const int BASE64_CHUNK = 57 * 1024;

    private XMLWriter $writer;

    /** @param resource|null $file see toFile() */
    public function __construct(private mixed $file = null)
    {
        $this->writer = new XMLWriter;
        $this->writer->openMemory();
        $this->writer->setIndent(true);
        $this->writer->setIndentString('  ');
        $this->writer->startDocument('1.0', 'UTF-8');
    }

    /** Every element goes to the file when it is complete, so the document can have any length. Call finish() at the end. */
    public static function toFile(string $path): self
    {
        return new self(@fopen($path, 'w') ?: throw new RuntimeException("[$path] cannot be written."));
    }

    public function doctype(string $root, string $publicId, string $systemId): self
    {
        $this->writer->writeDtd($root, $publicId, $systemId);

        return $this;
    }

    /**
     * A processing instruction, before the first element or in one. Programs
     * pass over those they do not know, so it can also hold what the format has
     * no place for. RecordReader::instruction() and Element::$notes have it.
     */
    public function instruction(string $name, string $text): self
    {
        $this->writer->writePi($name, str_replace('?>', '', self::clean($text)));
        $this->writer->text("\n");

        return $this;
    }

    /** @param array<string, string|int|null> $attributes */
    public function leaf(string $name, string|int|Stringable|null $text, array $attributes = []): self
    {
        $text = self::clean((string) $text);

        if (trim($text) !== '') {
            $this->writer->startElement($name);
            $this->attributes($attributes);
            $this->writer->text($text);
            $this->writer->endElement();
        }

        return $this;
    }

    /**
     * An element that has to be there even without text.
     *
     * @param  array<string, string|int|null>  $attributes
     */
    public function required(string $name, string $text, array $attributes = []): self
    {
        return $this->open($name, $attributes)->text($text)->close();
    }

    /** One element for each language in which there is a text. */
    public function localized(string $name, Localized $texts): self
    {
        foreach ($texts->all() as $locale => $text) {
            $this->leaf($name, $text, ['locale' => $locale]);
        }

        return $this;
    }

    /**
     * An element with others in it.
     *
     * @param  array<string, string|int|null>  $attributes
     * @param  (Closure(): mixed)|null  $content  null for an empty element
     */
    public function group(string $name, array $attributes = [], ?Closure $content = null): self
    {
        $this->open($name, $attributes);

        if ($content !== null) {
            $content();
        }

        return $this->close();
    }

    /**
     * For an element that begins and ends in different places. Otherwise use group().
     *
     * @param  array<string, string|int|null>  $attributes
     */
    public function open(string $name, array $attributes = []): self
    {
        $this->writer->startElement($name);
        $this->attributes($attributes);

        return $this;
    }

    public function close(): self
    {
        $this->writer->endElement();
        $this->save();

        return $this;
    }

    /**
     * An element with text and others mixed, where a line break would be a space in the text.
     *
     * @param  array<string, string|int|null>  $attributes
     * @param  Closure(): mixed  $content  calls text() and group()
     */
    public function mixed(string $name, array $attributes, Closure $content): self
    {
        $this->writer->startElement($name);
        $this->attributes($attributes);
        $this->writer->setIndent(false);

        try {
            $content();
        } finally {
            $this->writer->endElement();
            $this->writer->setIndent(true);
        }

        $this->writer->text("\n");

        return $this;
    }

    public function text(string $text): self
    {
        $this->writer->text(self::clean($text));

        return $this;
    }

    /**
     * The contents of a file in Base64, as the text of the present element.
     *
     * @param  resource  $stream
     */
    public function base64(mixed $stream): self
    {
        while (($chunk = stream_get_contents($stream, self::BASE64_CHUNK)) !== false && $chunk !== '') {
            $this->writer->text(base64_encode($chunk));
            $this->save();
        }

        return $this;
    }

    /** A part of another document, which has to be complete elements with their namespaces. */
    public function raw(string $xml): self
    {
        $this->writer->writeRaw($xml);

        return $this;
    }

    /** The end of the document. */
    public function finish(): self
    {
        $this->writer->endDocument();
        $this->save();

        return $this;
    }

    public function toString(): string
    {
        $this->finish();

        return $this->writer->outputMemory();
    }

    /** Without broken characters and signs that XML does not allow. */
    public static function clean(string $text): string
    {
        return (string) preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', mb_scrub($text, 'UTF-8'));
    }

    /** The writer itself would not say that the disk is full. */
    private function save(): void
    {
        if ($this->file === null) {
            return;
        }

        $text = $this->writer->outputMemory();

        if (@fwrite($this->file, $text) !== strlen($text)) {
            throw new RuntimeException('The file cannot be written any more. Is the disk full?');
        }
    }

    /** @param array<string, string|int|null> $attributes */
    private function attributes(array $attributes): void
    {
        foreach ($attributes as $name => $value) {
            if ($value !== null) {
                $this->writer->writeAttribute($name, self::clean((string) $value));
            }
        }
    }
}
