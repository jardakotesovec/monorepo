<?php

namespace OaiJats;

use App\Jats\Back;
use App\Jats\Front;
use Pkp\Core\Extensions\Contracts\OaiFormat;
use Pkp\Core\Oai\OaiRecord;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Publications\WorkMetadata;
use Pkp\Core\Xml\XmlBuilder;

/**
 * JATS 1.2: what the journal knows about an article, and its text from the XML
 * file of the editors. The metadata of that file is not used, it may be older.
 */
final readonly class JatsFormat implements OaiFormat
{
    /** The DTD has no namespace, but the protocol asks for one. */
    private const string NAMESPACE = 'https://jats.nlm.nih.gov/publishing/1.2/';

    public function __construct(private PluginManager $plugins, private FullText $fullText) {}

    public function prefix(): string
    {
        return 'jats';
    }

    public function schema(): string
    {
        return self::NAMESPACE.'xsd/JATS-journalpublishing1.xsd';
    }

    public function namespace(): string
    {
        return self::NAMESPACE;
    }

    public function relations(): array
    {
        return [...WorkMetadata::relations(), ...Front::RELATIONS, ...Back::RELATIONS, ...FullText::RELATIONS];
    }

    public function supports(OaiRecord $record): bool
    {
        return true;
    }

    public function write(XmlBuilder $xml, OaiRecord $record): void
    {
        $article = $record->work();
        $front = new Front($xml, $metadata = new WorkMetadata($article));
        $onlyMetadata = $this->plugins->settings('oai-jats', $article->submission->context)->get('force_jats_template');
        $text = $onlyMetadata ? null : $this->fullText->of($article);

        $xml->group('article', [
            'xmlns' => self::NAMESPACE,
            'xmlns:xlink' => 'http://www.w3.org/1999/xlink',
            'xmlns:mml' => 'http://www.w3.org/1998/Math/MathML',
            'article-type' => 'research-article',
            'dtd-version' => '1.2',
            // The profile of Érudit, which harvests this.
            'specific-use' => 'eps-0.1',
            'xml:lang' => $front->language(),
        ], function () use ($xml, $front, $metadata, $text) {
            $front->write();
            $xml->raw($text['body'] ?? '');
            ($text['back'] ?? null) === null ? new Back($xml, $metadata)->write() : $xml->raw($text['back']);
        });
    }
}
