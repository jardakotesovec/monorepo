<?php

namespace App\Jats;

use DOMDocument;
use DOMXPath;
use Illuminate\Container\Attributes\Storage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Cache;
use Pkp\Core\Files\MimeType;
use Pkp\Core\Models\StoredFile;
use Pkp\Core\Publications\WorkMetadata;
use Pkp\Core\Search\TextExtraction;
use Pkp\Core\Support\Html;
use Pkp\Core\Website\HtmlText;
use Pkp\Core\Xml\XmlBuilder;
use Pkp\Core\Xml\XmlDocument;
use Pkp\Galleys\Galley;

/**
 * The text of an article for its JATS, from one of its galleys: a JATS file as
 * it is, HTML with its structure, anything else as far as the text can be read.
 */
final readonly class ArticleBody
{
    public const array RELATIONS = ['galleys.submissionFile.file', 'galleys.submissionFile.genre'];

    public function __construct(private TextExtraction $extraction, #[Storage('local')] private Filesystem $disk) {}

    public function write(XmlBuilder $xml, WorkMetadata $metadata): void
    {
        $galleys = $metadata->work->loadMissing(self::RELATIONS)->galleys
            ->filter(fn (Galley $galley) => $galley->isListed() && ! $galley->isRemote() && ! $galley->isSupplementary() && $galley->submissionFile->file !== null)
            // The article itself before its translations.
            ->sortBy(fn (Galley $galley) => $galley->locale === $metadata->locale ? 0 : 1)->values();

        foreach ([$this->fromJats(...), $this->fromHtml(...), $this->fromText(...)] as $write) {
            foreach ($galleys as $galley) {
                if ($write($xml, $galley, $metadata)) {
                    return;
                }
            }
        }
    }

    /** @return array{body: string|null, back: string|null}|null as XML, or null if the source is something else */
    public static function partsOf(string $source): ?array
    {
        $document = XmlDocument::read($source, base_path(JatsArticle::DIRECTORY));

        return $document === null ? null : self::read($document);
    }

    private function fromJats(XmlBuilder $xml, Galley $galley): bool
    {
        $body = MimeType::isXml($galley->submissionFile->file->mimetype)
            ? self::partsOf((string) $this->disk->get($galley->submissionFile->file->path))['body'] ?? null
            : null;

        if ($body !== null) {
            $xml->raw($body);
        }

        return $body !== null;
    }

    private function fromHtml(XmlBuilder $xml, Galley $galley, WorkMetadata $metadata): bool
    {
        if (! HtmlText::isHtml($galley->submissionFile)) {
            return false;
        }

        $source = XmlBuilder::clean((string) $this->disk->get($galley->submissionFile->file->path));
        $title = preg_quote($metadata->titles()[$metadata->locale] ?? '', '~');
        // Pages often begin with the title, which the metadata has already.
        $source = preg_replace_callback('~<h1\b[^>]*>(.*?)</h1>~is', fn (array $match) => preg_match("~^$title$~iuD", trim((string) preg_replace('/\s+/u', ' ', Html::text($match[1])))) === 1 ? '' : $match[0], $source, 1) ?? $source;

        if (HtmlContent::isEmpty(preg_replace('~<(head|script|style)\b.*?</\1>~is', '', $source))) {
            return false;
        }

        $files = HtmlText::files($galley->submissionFile, $metadata->work)->keyBy(fn ($file) => (string) $file->name->best($metadata->locale));
        $image = fn (string $address) => match (true) {
            preg_match('~^https?://~i', $address) === 1 => $address,
            default => ($file = $files->get(rawurldecode(basename($address)))) === null ? null : $galley->downloadUrl($file),
        };
        new HtmlContent($xml, $image)->group('body', $source);

        return true;
    }

    private function fromText(XmlBuilder $xml, Galley $galley): bool
    {
        $file = $galley->submissionFile->file;

        if (MimeType::isXml($file->mimetype)) {
            return false;
        }

        $text = $this->textOf($file);

        if ($text !== '') {
            $xml->group('body', [], fn () => $xml->leaf('p', $text));
        }

        return $text !== '';
    }

    /** Programs take a while to read a PDF. What a stored file has in it never changes. */
    private function textOf(StoredFile $file): string
    {
        return Cache::remember("text-of-file:$file->id", now()->addMonth(), fn () => $this->disk->exists($file->path)
            ? $this->extraction->of($this->disk->path($file->path), $file->mimetype)
            : '');
    }

    /** @return array{body: string|null, back: string|null}|null */
    private static function read(DOMDocument $document): ?array
    {
        $xpath = new DOMXPath($document);
        $isArticle = $xpath->evaluate('boolean(/*[local-name() = "article"]/*[local-name() = "front"]/*[local-name() = "article-meta"])');
        $part = function (string $name) use ($xpath): ?string {
            $node = $xpath->query("/*/*[local-name() = '$name']")->item(0);

            // With the namespaces that it uses, but without entities and comments.
            return $node === null ? null : ($node->C14N(exclusive: true) ?: null);
        };

        return $isArticle ? ['body' => $part('body'), 'back' => $part('back')] : null;
    }
}
