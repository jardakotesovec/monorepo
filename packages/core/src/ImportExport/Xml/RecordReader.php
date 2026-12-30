<?php

namespace Pkp\Core\ImportExport\Xml;

use Generator;
use Illuminate\Support\Str;
use Pkp\Core\ImportExport\RunFailed;
use Pkp\Core\Rules\LocaleCode;
use XMLParser;

/**
 * Reads an XML file of any size, one record after the other. What is in the
 * file cannot make the server open other files or addresses, and nothing larger
 * than a record is held in memory.
 */
final class RecordReader
{
    private const int CHUNK = 65536;

    private const int MAX_DEPTH = 50;

    /** For the texts and elements of one record, without what goes into files. */
    private const int MAX_RECORD_BYTES = 64_000_000;

    /** What an element costs besides its text. */
    private const int ELEMENT_BYTES = 500;

    private XMLParser $parser;

    /** @var list<Element|Marker> read and not yet given to the caller */
    private array $ready = [];

    /** @var list<Element> from the root to the current one, those that hold records included */
    private array $open = [];

    /** How many of the open ones hold records. */
    private int $containerDepth = 0;

    private int $recordBytes = 0;

    private ?RunFailed $failure = null;

    /** @var resource|null */
    private mixed $target = null;

    private string $undecoded = '';

    private bool $isDecodable = true;

    private bool $isPadded = false;

    /** @var array<string, string> */
    private array $notes = [];

    private int $position = 0;

    private int $size = 0;

    /**
     * @param  string  $namespace  of the root element
     * @param  list<string>  $roots  names that the root element can have
     * @param  list<string>  $containers  names of elements that hold records, e.g. "articles". The root can be a record itself
     * @param  string  $directory  for large contents
     * @param  list<string>  $large  names of elements with Base64 that goes into files
     * @param  array<string, string>  $languages  new codes by old codes, for the attributes "locale", see Languages::renamed()
     */
    public function __construct(
        private readonly string $path,
        private readonly string $namespace,
        private readonly array $roots,
        private readonly array $containers,
        private readonly string $directory,
        private readonly array $large = ['embed'],
        private readonly array $languages = [],
    ) {}

    /** How much of the file was read, in percent, for Run::progress(). */
    public function percentRead(): int
    {
        return $this->size === 0 ? 100 : intdiv($this->position * 100, $this->size);
    }

    /** What XmlBuilder::instruction() wrote before the first element, as soon as the first record was read. For others see Element. */
    public function instruction(string $name): ?string
    {
        return $this->notes[$name] ?? null;
    }

    /**
     * Every record, and a marker where an element that holds records begins and
     * ends. Call discard() on a record when its files are not needed any more.
     *
     * @return Generator<int, Element|Marker>
     *
     * @throws RunFailed if it is not XML or not what was expected
     */
    public function read(): Generator
    {
        $file = @fopen($this->path, 'r') ?: throw new RunFailed(__('manager.importExport.error.notReadable'));

        try {
            $this->size = (int) filesize($this->path);
            $this->refuseDefinitions($file);
            $this->createParser();

            do {
                $chunk = (string) fread($file, self::CHUNK);
                $isLast = feof($file);
                $this->position += strlen($chunk);
                $isGood = xml_parse($this->parser, $chunk, $isLast) === 1;

                if ($this->failure) {
                    throw $this->failure;
                }

                if (! $isGood) {
                    throw new RunFailed(__('manager.importExport.error.notXml', [
                        'line' => xml_get_current_line_number($this->parser),
                        'problem' => (string) xml_error_string(xml_get_error_code($this->parser)),
                    ]));
                }

                while ($this->ready) {
                    yield array_shift($this->ready);
                }
            } while (! $isLast);
        } finally {
            fclose($file);

            if ($this->target !== null) {
                fclose($this->target);
                $this->target = null;
            }
        }
    }

    /**
     * Document type definitions can name files and addresses, and make a small
     * file enormous. No format here has one. They can only stand before the
     * first element.
     *
     * @param  resource  $file
     */
    private function refuseDefinitions(mixed $file): void
    {
        $start = (string) fread($file, self::CHUNK);
        rewind($file);

        if ($this->isReadAsItLooks($start) && preg_match('/^(?:\xEF\xBB\xBF)?(?:\s++|<\?.*?\?>|<!--.*?-->)*+<[A-Za-z_\x80-\xFF]/s', $start) === 1) {
            return;
        }

        throw new RunFailed(preg_match('/<!DOCTYPE/i', $start) === 1
            ? __('manager.importExport.error.definitions')
            : __('manager.importExport.error.noXml'));
    }

    /**
     * In some encodings, such as UTF-7, what looks like a comment here can be a
     * definition for the parser. In these every sign of ASCII is itself.
     */
    private function isReadAsItLooks(string $start): bool
    {
        preg_match('/^(?:\xEF\xBB\xBF)?<\?xml\s(.*?)\?>/s', $start, $declaration);

        return ! str_contains($declaration[1] ?? '', 'encoding')
            || preg_match('/\sencoding\s*=\s*(["\'])(?:utf-?8|(?:us-)?ascii|iso-8859-\d{1,2}|windows-125\d|cp125\d|koi8-[ru])\1/i', " $declaration[1]") === 1;
    }

    private function createParser(): void
    {
        $this->parser = xml_parser_create_ns('UTF-8', '|');
        xml_parser_set_option($this->parser, XML_OPTION_CASE_FOLDING, 0);
        xml_parser_set_option($this->parser, XML_OPTION_PARSE_HUGE, true);
        xml_set_element_handler($this->parser, $this->start(...), $this->end(...));
        xml_set_character_data_handler($this->parser, $this->text(...));
        xml_set_processing_instruction_handler($this->parser, function (XMLParser $parser, string $name, string|false $text) {
            if ($this->open === [] && count($this->notes) < 20) {
                $this->notes[$name] = trim((string) $text);
            } elseif ($this->open !== [] && ! $this->failure) {
                $this->countBytes(strlen($name) + strlen((string) $text), xml_get_current_line_number($parser));
                $this->open[array_key_last($this->open)]->notes[$name] = trim((string) $text);
            }
        });
    }

    /** @param array<string, string> $attributes */
    private function start(XMLParser $parser, string $name, array $attributes): void
    {
        if ($this->failure) {
            return;
        }

        $line = xml_get_current_line_number($parser);

        if ($this->open === []) {
            $this->checkRoot($name);
        }

        if (count($this->open) >= self::MAX_DEPTH) {
            $this->failure = new RunFailed(__('manager.importExport.error.tooDeep', ['line' => $line]));
        }

        if (isset($attributes['locale'])) {
            $attributes['locale'] = $this->language($attributes['locale'], $line);
        }

        $element = new Element(
            Str::afterLast($name, '|'),
            array_filter($attributes, fn (string $attribute) => ! str_contains($attribute, '|'), ARRAY_FILTER_USE_KEY),
            $line,
        );

        $this->countBytes(self::ELEMENT_BYTES + array_sum(array_map(strlen(...), $attributes)), $line);

        if (! $this->isInRecord() && in_array($element->name, $this->containers, true)) {
            $this->ready[] = new Marker($element, isEnd: false);
            $this->containerDepth++;
        } elseif (in_array($element->name, $this->large, true)) {
            $this->startFile($element);
        }

        $this->open[] = $element;
    }

    /** Its code becomes a key of texts and a part of the names of files. */
    private function language(string $code, int $line): string
    {
        $code = trim($code);

        if ($code !== '' && preg_match('/^'.LocaleCode::PATTERN.'$/D', $code) !== 1) {
            $this->failure ??= new RunFailed(__('manager.importExport.error.unknownLanguage', ['line' => $line, 'locale' => Str::limit($code, 60)]));
        }

        return $this->languages[$code] ?? $code;
    }

    private function end(): void
    {
        if ($this->failure) {
            return;
        }

        $element = array_pop($this->open);

        if ($this->target !== null) {
            $this->finishFile($element);
        }

        if (count($this->open) < $this->containerDepth) {
            $this->containerDepth--;
            $this->ready[] = new Marker($element, isEnd: true);
        } elseif (count($this->open) === $this->containerDepth) {
            $this->ready[] = $element;
            $this->recordBytes = 0;
        } else {
            $this->open[array_key_last($this->open)]->children[] = $element;
        }
    }

    private function text(XMLParser $parser, string $text): void
    {
        if ($this->failure) {
            return;
        }

        if ($this->target !== null) {
            $this->decode($text);
        } elseif ($this->isInRecord()) {
            $this->countBytes(strlen($text), xml_get_current_line_number($parser));
            $this->open[array_key_last($this->open)]->text .= $text;
        }
    }

    private function isInRecord(): bool
    {
        return count($this->open) > $this->containerDepth;
    }

    private function checkRoot(string $name): void
    {
        if (! in_array($name, array_map(fn (string $root) => "$this->namespace|$root", $this->roots), true)) {
            $this->failure = new RunFailed(__('manager.importExport.error.otherFormat', [
                'found' => Str::limit(Str::afterLast($name, '|'), 60),
                'expected' => implode(', ', $this->roots)." (xmlns=\"$this->namespace\")",
            ]));
        }
    }

    private function countBytes(int $bytes, int $line): void
    {
        $this->recordBytes += $bytes;

        if ($this->recordBytes > self::MAX_RECORD_BYTES) {
            $this->failure ??= new RunFailed(__('manager.importExport.error.recordTooLarge', ['line' => $line]));
        }
    }

    private function startFile(Element $element): void
    {
        $element->file = $this->directory.'/'.Str::ulid()->toBase32();
        $this->target = @fopen($element->file, 'w') ?: null;
        $this->undecoded = '';
        $this->isDecodable = true;
        $this->isPadded = false;

        if ($this->target === null) {
            $this->failure = new RunFailed(__('manager.importExport.error.notWritable'));
        }
    }

    private function decode(string $text): void
    {
        $text = $this->undecoded.str_replace([' ', "\t", "\r", "\n"], '', $text);
        $length = strlen($text) - strlen($text) % 4;
        $this->undecoded = substr($text, $length);
        $this->write(substr($text, 0, $length));
    }

    private function write(string $encoded): void
    {
        if ($encoded === '' || ! $this->isDecodable) {
            return;
        }

        $decoded = base64_decode($encoded, strict: true);

        // Nothing comes after the padding.
        if ($decoded === false || $this->isPadded) {
            $this->isDecodable = false;

            return;
        }

        $this->isPadded = str_ends_with($encoded, '=');

        if (fwrite($this->target, $decoded) !== strlen($decoded)) {
            $this->failure = new RunFailed(__('manager.importExport.error.notWritable'));
        }
    }

    private function finishFile(Element $element): void
    {
        $this->write($this->undecoded);
        fclose($this->target);
        $this->target = null;

        if (! $this->isDecodable) {
            unlink($element->file);
            $element->file = null;
        }
    }
}
