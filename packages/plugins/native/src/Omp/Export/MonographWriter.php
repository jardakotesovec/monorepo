<?php

namespace NativeXml\Omp\Export;

use App\Models\PublicationFormat;
use App\Onix\ProductWriter;
use NativeXml\Export\PublicationWriter;
use NativeXml\Export\RepresentationWriter;
use NativeXml\Export\SubmissionWriter;
use NativeXml\Export\WorkWriter;
use NativeXml\Export\Writer;
use NativeXml\Identity;
use NativeXml\Omp\Taxes;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section as Series;
use Pkp\Core\Models\Submission;

final readonly class MonographWriter implements WorkWriter
{
    public function __construct(
        private SubmissionWriter $submissions,
        private PublicationWriter $publications,
        private RepresentationWriter $representations,
        private ProductWriter $products,
        private ChapterWriter $chapters,
        private Identity $identity,
        private Taxes $taxes,
    ) {}

    public function relations(): array
    {
        return [
            ...SubmissionWriter::RELATIONS, 'files.doi', 'representatives', 'funders.organization',
            'publications' => [...ProductWriter::VERSION, 'chapters' => ['doi', 'authors']],
        ];
    }

    public function write(Writer $writer, Submission $book): void
    {
        $this->submissions->write($writer, 'monograph', $book, fn (Publication $version, array $files, string $place) => $this->writeVersion($writer, $version, $files, $place), [
            'work_type' => $book->work_type->value,
        ]);
    }

    /** @param list<int> $files ids of the submission files that were written */
    private function writeVersion(Writer $writer, Publication $version, array $files, string $place): void
    {
        $xml = $writer->xml;
        $xml->open('publication', [
            ...$this->publications->attributes($version),
            'series_position' => $version->section === null ? null : $version->series_position,
        ]);
        $this->publications->writeMetadata($writer, $version);
        $version->publicationFormats->each(fn (PublicationFormat $format) => $this->writeFormat($writer, $format, $files, $place));
        $this->publications->writeReferences($writer, $version);

        if ($version->section !== null) {
            $this->writeSeries($writer, $version->section);
        }

        $this->chapters->write($writer, $version, $files);
        $this->publications->writeCovers($writer, $version, $place);
        $this->identity->write($xml, $version, 'publisher', 'codeType', 'codeValue');
        $xml->close();
    }

    /** @param list<int> $files */
    private function writeFormat(Writer $writer, PublicationFormat $format, array $files, string $place): void
    {
        $writer->xml->open('publication_format', [
            ...$this->representations->attributes($format),
            'available' => $format->is_available ? 'true' : 'false',
            'physical_format' => $format->physical_format ? 'true' : 'false',
            'entry_key' => $format->entry_key,
        ]);
        $this->representations->writeContents($writer, $format, array_filter($format->name->all(), filled(...)), array_intersect($format->files->modelKeys(), $files));

        $this->taxes->write($writer->xml, $format);
        // Version 3 looks for this prefix.
        foreach ($this->products->write($writer->xml, $format, 'onix') as $leftOut => $why) {
            // The taxes are in the note.
            $why === ProductWriter::TAX_LEFT_OUT || $writer->report->warning($leftOut, $place);
        }

        $writer->xml->close();
    }

    /** With all that is needed to create it, as the press that reads the file may not have it. */
    private function writeSeries(Writer $writer, Series $series): void
    {
        $xml = $writer->xml;
        $xml->open('series');
        $writer->pluginFields($series);
        $xml->localized('title', $series->title);
        $xml->localized('subtitle', $series->subtitle);
        $xml->localized('description', $series->description);
        $xml->leaf('printIssn', $series->print_issn);
        $xml->leaf('onlineIssn', $series->online_issn);
        $xml->leaf('path', $series->getAttribute('path'));
        $xml->leaf('sequence', (int) $series->seq);
        $xml->close();
    }
}
