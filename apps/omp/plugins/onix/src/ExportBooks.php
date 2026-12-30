<?php

namespace OnixXml;

use App\Models\PublicationFormat;
use App\Onix\Elements;
use App\Onix\ProductWriter;
use App\Onix\PublisherDetails;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\File;
use Pkp\Core\Context\ContextIdentity;
use Pkp\Core\Fields\Field;
use Pkp\Core\ImportExport\CommonSelection;
use Pkp\Core\ImportExport\Export;
use Pkp\Core\ImportExport\Run;
use Pkp\Core\ImportExport\RunFailed;
use Pkp\Core\ImportExport\Selection;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Support\Html;
use Pkp\Core\Xml\XmlBuilder;
use Pkp\Core\Xml\XmlDocument;

/** Every format of the current version of a book is one product in the file. */
final class ExportBooks extends Export
{
    private const string SCHEMA = 'ONIX_BookProduct_3.0_reference.xsd';

    public function __construct(private readonly ProductWriter $products) {}

    public function name(): string
    {
        return 'books';
    }

    public function title(): string
    {
        return __('plugins.importexport.onix30.exportSubmissions');
    }

    public function notice(Press $press): ?string
    {
        return PublisherDetails::reminder($press, 'plugins.importexport.onix30.pressMissingFields');
    }

    public function options(Press $press, ?User $user): array
    {
        return [Field::boolean('validate')->default(true)->label('plugins.importexport.common.validation')];
    }

    public function selects(): Selection
    {
        return CommonSelection::Submissions;
    }

    public function extension(): string
    {
        return 'xml';
    }

    public function run(Run $run): void
    {
        if ($notice = $this->notice($run->context)) {
            throw new RunFailed(Html::text($notice));
        }

        /** @var Builder<Submission> $books */
        $books = $run->selection()->reorder();
        $total = $books->count();

        $xml = XmlBuilder::toFile($run->target())->open('ONIXMessage', [
            'xmlns' => ProductWriter::NAMESPACE,
            'xmlns:xsi' => 'http://www.w3.org/2001/XMLSchema-instance',
            'xsi:schemaLocation' => ProductWriter::NAMESPACE.' '.self::SCHEMA,
            'release' => '3.0',
        ]);
        $this->writeHeader($xml, $run->context);

        $books->with(ProductWriter::RELATIONS)->lazyById(10, 'submission_id')
            ->each(function (Submission $book, int $done) use ($xml, $run, $total) {
                $this->writeBook($xml, $book, $run);
                $run->progress($done + 1, $total);
            });

        $xml->close()->finish();

        if ($run->report->items() === []) {
            throw new RunFailed(__('plugins.importexport.onix30.nothingToExport'));
        }

        if ($run->option('validate')) {
            array_map($run->report->error(...), XmlDocument::schemaErrors(File::get($run->target()), __DIR__.'/../schema/'.self::SCHEMA));
        }
    }

    private function writeHeader(XmlBuilder $xml, Press $press): void
    {
        Elements::write($xml, ['Header' => [
            'Sender' => [
                'SenderIdentifier' => ['SenderIDType' => $press->code_type, 'IDValue' => $press->code_value],
                'SenderName' => $press->name->best($press->primary_locale),
                'ContactName' => $press->contact_name,
                'EmailAddress' => $press->contact_email,
            ],
            'SentDateTime' => now()->format('Ymd'),
        ]]);
    }

    private function writeBook(XmlBuilder $xml, Submission $book, Run $run): void
    {
        $publication = $book->currentPublication?->setRelation('submission', $book);
        /** @var iterable<PublicationFormat> $formats */
        $formats = $publication->publicationFormats ?? [];
        $title = Html::text($publication?->fullTitle($book->locale)) ?: (string) $book->id;

        foreach ($formats as $format) {
            foreach (array_keys($this->products->write($xml, $format)) as $problem) {
                $run->report->warning($problem, $title);
            }
        }

        if (count($formats) === 0) {
            $run->report->warning(__('plugins.importexport.onix30.withoutFormats'), $title);

            return;
        }

        if (ContextIdentity::isNotedIn($publication) && blank($publication->publisher)) {
            $run->report->warning(__('plugins.importexport.onix30.export.warning.publisherNotStamped', ['title' => $title]), $title);
        }

        $run->report->item(__('article.articles'), $title, $book->id);
    }
}
