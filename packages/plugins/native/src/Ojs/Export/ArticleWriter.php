<?php

namespace NativeXml\Ojs\Export;

use App\Enums\PublicationAccess;
use App\Models\Issue;
use NativeXml\Export\PublicationWriter;
use NativeXml\Export\RepresentationWriter;
use NativeXml\Export\SubmissionWriter;
use NativeXml\Export\WorkWriter;
use NativeXml\Export\Writer;
use NativeXml\Format;
use NativeXml\Identity;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Galleys\Galley;

final readonly class ArticleWriter implements WorkWriter
{
    public function __construct(
        private SubmissionWriter $submissions,
        private PublicationWriter $publications,
        private RepresentationWriter $representations,
        private Identity $identity,
    ) {}

    public function relations(): array
    {
        return [...SubmissionWriter::RELATIONS, 'publications.issue', 'publications.galleys.doi'];
    }

    /** @param Issue|null $around the issue in which it is written, if any */
    public function write(Writer $writer, Submission $article, ?Issue $around = null): void
    {
        $this->submissions->write($writer, 'article', $article, fn (Publication $version, array $files, string $place) => $this->writeVersion($writer, $version, $around, $files, $place));
    }

    /** @param list<int> $files ids of the submission files that were written */
    private function writeVersion(Writer $writer, Publication $version, ?Issue $around, array $files, string $place): void
    {
        $xml = $writer->xml;
        $xml->open('publication', [
            ...$this->publications->attributes($version),
            'seq' => $version->isPublished() ? (int) $version->seq : 0,
            'access_status' => PublicationAccess::of($version)->value ?? 0,
            'section_ref' => $version->section === null ? '' : Format::nameOf($version->section, $writer->context->primary_locale),
        ]);
        $this->publications->writeMetadata($writer, $version);

        $version->galleys->each(fn (Galley $galley) => $this->representations->write(
            $writer, 'article_galley', $galley, [$galley->locale ?? $version->submission->locale => (string) $galley->label], $files,
        ));

        $this->publications->writeReferences($writer, $version);

        // Inside an issue a version is in that issue unless it says otherwise.
        if ($version->issue_id !== $around?->id) {
            IssueWriter::writeIdentification($writer, $version->issue);
        }

        $xml->leaf('pages', $version->pages);
        $this->publications->writeCovers($writer, $version, $place);
        $this->identity->write($xml, $version, 'onlineIssn', 'printIssn', 'publisher');
        $xml->close();
    }
}
