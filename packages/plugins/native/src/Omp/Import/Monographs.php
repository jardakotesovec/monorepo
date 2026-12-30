<?php

namespace NativeXml\Omp\Import;

use App\Enums\WorkType;
use App\Files\Terms;
use App\Models\PublicationFormat;
use App\Onix\CodeList;
use App\Rules\OnixCode;
use NativeXml\Import\Publications;
use NativeXml\Import\Representations;
use NativeXml\Import\Session;
use NativeXml\Import\SubmissionFiles;
use NativeXml\Import\Submissions;
use NativeXml\Omp\Taxes;
use Pkp\Core\ImportExport\Xml\Element;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;

/** Takes a book out of the file. Its versions have a series, publication formats and chapters. */
final readonly class Monographs
{
    public function __construct(
        private Submissions $submissions,
        private Publications $publications,
        private Representations $representations,
        private SeriesOfBooks $series,
        private Products $products,
        private Taxes $taxes,
    ) {}

    public function take(Element $element, Session $session): void
    {
        $chapters = new Chapters($session);

        $this->submissions->take(
            $element,
            $session,
            fn (Element $version, Submission $book, SubmissionFiles $files) => $this->takeVersion($version, $book, $files, $chapters, $session),
            ['work_type' => WorkType::tryFrom((int) $element->attribute('work_type')) ?? WorkType::Unknown],
        );
    }

    private function takeVersion(Element $element, Submission $book, SubmissionFiles $files, Chapters $chapters, Session $session): Publication
    {
        $status = Publications::statusOf($element);
        $date = Publications::dateOf($element, $status, null, $session);
        $series = $this->series->of($element, $session);

        $version = $this->publications->take($element, $book, [
            'status' => Publications::statusOn($date, $status, $session),
            'series_id' => $series?->id,
            'series_position' => $series === null ? null : $session->valid($element->attribute('series_position'), ['max:255']),
            'date_published' => $date,
        ], $session);

        /** @var array<string, list<SubmissionFile>> $filesOfVersion by their number in the file */
        $filesOfVersion = [];

        foreach ($element->all('publication_format') as $position => $format) {
            foreach ($this->takeFormat($format, $position, $version, $files, $session) as $number => $file) {
                $filesOfVersion[$number][] = $file;
            }
        }

        $chapters->take($element, $version, $filesOfVersion, $files);

        return $version;
    }

    /** @return array<string, SubmissionFile> its files, by their number in the file */
    private function takeFormat(Element $element, int $position, Publication $version, SubmissionFiles $files, Session $session): array
    {
        $names = array_map(fn (string $name) => $session->valid($name, ['max:255']), $element->localized('name', $version->submission->locale));
        $isPhysical = Session::isTrue($element->attribute('physical_format'));

        $format = $version->publicationFormats()->make([
            'name' => array_filter($names),
            'physical_format' => $isPhysical,
            'is_available' => Session::isTrue($element->attribute('available')),
            'entry_key' => $session->valid($element->attribute('entry_key'), [new OnixCode(CodeList::ProductForms)])
                ?? ($isPhysical ? PublicationFormat::PRINTED : PublicationFormat::DIGITAL),
        ]);
        $given = $this->representations->take($element, $position, $version, $format, $files, $session);

        foreach ($given as $number => $file) {
            $this->takeTerms($files->element($number), $file, $session);
        }

        $this->products->take($element, $format, $session);
        $this->taxes->take($element, $format, $session);

        return $given;
    }

    /** As in Terms the price says all. A file without one is not for readers. */
    private function takeTerms(Element $element, SubmissionFile $file, Session $session): void
    {
        $file->direct_sales_price = $session->valid($element->attribute('direct_sales_price'), ['regex:/^\d[\d.,]*$/D', 'max:20']);
        Terms::set($file, Terms::of($file), Terms::price($file));
    }
}
