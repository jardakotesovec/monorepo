<?php

namespace App\Jats;

use App\Actions\Publications\SaveJats;
use App\Events\JatsComposing;
use DOMDocument;
use Illuminate\Container\Attributes\Storage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Pkp\Core\Files\FileName;
use Pkp\Core\Models\Publication;
use Pkp\Core\Publications\WorkMetadata;
use Pkp\Core\Xml\XmlBuilder;
use Symfony\Component\HttpFoundation\HeaderUtils;

/** The JATS 1.2 XML of a version: the file of the editors, or what the journal knows about it. */
final readonly class JatsArticle
{
    public const string PUBLIC_ID = '-//NLM//DTD JATS (Z39.96) Journal Publishing DTD v1.2 20190208//EN';

    public const string SYSTEM_ID = 'https://jats.nlm.nih.gov/publishing/1.2/JATS-journalpublishing1.dtd';

    /** Where the DTD is on this server. */
    public const string DIRECTORY = 'resources/dtd/jats/1.2';

    public function __construct(private ArticleBody $body, private ReviewReports $reviews, #[Storage('local')] private Filesystem $disk) {}

    /** What is given out for this version. */
    public function of(Publication $article): string
    {
        $file = SaveJats::fileOf($article)?->file;

        return ($file === null ? null : $this->disk->get($file->path)) ?? $this->compose($article);
    }

    /** From the metadata, the text of the galleys and the public reviews as they are now. */
    public function compose(Publication $article): string
    {
        $article->loadMissing([...WorkMetadata::relations(), ...Front::RELATIONS, ...Back::RELATIONS, 'submission.context']);
        $metadata = new WorkMetadata($article);
        $xml = new XmlBuilder;
        $front = new Front($xml, $metadata, withEmail: true);

        // Readers of the file choose their language themselves.
        $source = url()->forAnyLanguage(fn () => $xml
            ->doctype('article', self::PUBLIC_ID, self::SYSTEM_ID)
            ->group('article', [
                'xmlns:xlink' => 'http://www.w3.org/1999/xlink',
                'xmlns:mml' => 'http://www.w3.org/1998/Math/MathML',
                'xmlns:ali' => 'http://www.niso.org/schemas/ali/1.0/',
                'article-type' => 'research-article',
                'dtd-version' => '1.2',
                'xml:lang' => $front->language(),
            ], function () use ($xml, $front, $metadata) {
                $front->write();
                $this->body->write($xml, $metadata);
                new Back($xml, $metadata)->write();
                $this->reviews->write($xml, $metadata);
            })->toString());

        return $this->withChangesOfPlugins($source, $article);
    }

    /**
     * To save it as "submission-12-publication-34-jats.xml".
     *
     * @param  bool  $asUploaded  for the editors, who know the file under its own name
     */
    public static function disposition(Publication $article, bool $asUploaded = false): string
    {
        $file = $asUploaded ? SaveJats::fileOf($article) : null;
        $name = $file === null
            ? "submission-$article->submission_id-publication-$article->id-jats.xml"
            : FileName::forDownload((string) $file->name->best($article->submission->locale), $file->file->path);

        return HeaderUtils::makeDisposition('attachment', $name, str_replace('%', '', Str::ascii($name)));
    }

    private function withChangesOfPlugins(string $source, Publication $article): string
    {
        if (! Event::hasListeners(JatsComposing::class)) {
            return $source;
        }

        $document = new DOMDocument;
        $document->loadXML($source, LIBXML_NONET | LIBXML_PARSEHUGE);
        JatsComposing::dispatch($document, $article);

        return (string) $document->saveXML();
    }
}
