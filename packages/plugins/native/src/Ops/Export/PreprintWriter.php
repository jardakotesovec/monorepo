<?php

namespace NativeXml\Ops\Export;

use NativeXml\Export\PublicationWriter;
use NativeXml\Export\RepresentationWriter;
use NativeXml\Export\SubmissionWriter;
use NativeXml\Export\WorkWriter;
use NativeXml\Export\Writer;
use NativeXml\Format;
use NativeXml\Ops\Relation;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Galleys\Galley;

final readonly class PreprintWriter implements WorkWriter
{
    public function __construct(
        private SubmissionWriter $submissions,
        private PublicationWriter $publications,
        private RepresentationWriter $representations,
        private Relation $relation,
    ) {}

    public function relations(): array
    {
        return [...SubmissionWriter::RELATIONS, 'publications.galleys.doi'];
    }

    public function write(Writer $writer, Submission $preprint): void
    {
        $this->submissions->write($writer, 'preprint', $preprint, fn (Publication $version, array $files, string $place) => $this->writeVersion($writer, $version, $files, $place));
    }

    /** @param list<int> $files ids of the submission files that were written */
    private function writeVersion(Writer $writer, Publication $version, array $files, string $place): void
    {
        $writer->xml->open('publication', [
            ...$this->publications->attributes($version),
            'section_ref' => $version->section === null ? '' : Format::nameOf($version->section, $writer->context->primary_locale),
        ]);
        $this->relation->write($writer->xml, $version);
        $this->publications->writeMetadata($writer, $version);

        $version->galleys->each(fn (Galley $galley) => $this->representations->write(
            $writer, 'preprint_galley', $galley, [$galley->locale ?? $version->submission->locale => (string) $galley->label], $files,
        ));

        $this->publications->writeReferences($writer, $version);
        $writer->xml->leaf('pages', $version->pages);
        $this->publications->writeCovers($writer, $version, $place);
        $writer->xml->close();
    }
}
