<?php

namespace Tests\Feature\ImportExport;

use App\Enums\SalesType;
use App\Enums\WorkType;
use App\Models\Chapter;
use App\Models\PublicationFormat;
use App\Onix\ProductWriter;
use DOMDocument;
use DOMElement;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Events\PublicationPublished;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section as Series;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Package;
use Pkp\Core\Xml\XmlDocument;
use Tests\ShelvesBooks;
use Tests\TestCase;

/** What is the same for articles is tested in OJS. fixtures/native-3.6.xml was written by OMP 3.6, its files are shorter now. */
final class NativeXmlTest extends TestCase
{
    use ShelvesBooks;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->as($this->manager);
    }

    public function test_a_file_of_3_6_comes_in_with_everything(): void
    {
        Event::fake([PublicationPublished::class]);
        $run = $this->import($this->fixture('3.6'));
        $this->assertSame('done', $run['status'], json_encode($run['messages']));
        $this->assertSame(['Series' => 2, 'Monographs' => 3], $run['counts']);
        $this->assertSame([], array_filter(array_column($run['messages'], 'text'), fn (string $text) => ! str_contains($text, 'is not known here') && ! str_contains($text, 'The press had no series')));

        [$scheduled, $bricks, $rich] = $this->imported();
        $this->assertSame([SubmissionStatus::Scheduled, WorkflowStage::Production, 4], [$scheduled->status, $scheduled->stage_id, $scheduled->currentPublication->chapters()->count()]);
        $this->assertSame(['Chapter 1. A Future for Media Studies: C.pdf'], $this->filesOf($scheduled->currentPublication->chapters()->get()[1]));
        $this->assertSame([SubmissionStatus::Published, WorkflowStage::Done, WorkType::EditedVolume], [$bricks->status, $bricks->stage_id, $bricks->work_type]);

        $book = $rich->currentPublication;
        $this->assertSame([VersionStage::VersionOfRecord, 1, 0, PublicationStatus::Published], [$book->version_stage, $book->version_major, $book->version_minor, $book->status]);
        $this->assertSame(['everything', 'pub-everything', '10.1234/everything', 'Volume 3 & a half'], [$book->url_path, $book->publisher_id, $book->doi()->sole()->doi, $book->series_position]);
        Storage::disk('public')->assertExists("presses/{$this->press->id}/{$book->cover_image->in('en')['uploadName']}");

        $series = $book->section()->sole();
        $this->assertSame(['psy', 'Psychology', 'Mind and Machine', '0317-8471', '0378-5955'], [$series->getAttribute('path'), $series->title->in('en'), $series->subtitle->in('en'), $series->print_issn, $series->online_issn]);
        $this->assertSame(1, $this->press->sections()->where('path', 'psy')->count(), 'All of the books are in it.');

        [$bogs, $second] = $book->chapters()->get()->all();
        $this->assertSame(['Bogs & Fens', 'A Walk', '1–20, 25', 'chapter-everything', '10.1234/everything.c1'], [$bogs->title->in('en'), $bogs->subtitle->in('en'), $bogs->pages, $bogs->publisher_id, $bogs->doi()->sole()->doi]);
        $this->assertSame(['Plato', 'Ada'], $bogs->authors()->get()->map(fn ($author) => $author->given_name->in('en'))->all());
        $this->assertCount(2, $this->filesOf($bogs));
        $this->assertSame('Only a Title', $second->title->in('en'));

        // It is no news.
        Event::assertNotDispatched(PublicationPublished::class);
        $this->guest()->get('/moss/catalog/book/everything')->assertOk()->assertSee('Bogs &amp; Fens', false);
    }

    public function test_the_formats_come_with_their_files_and_what_onix_says(): void
    {
        $this->import($this->fixture('3.6'));
        $rich = $this->imported()[2];
        [$html, $paperback] = $rich->currentPublication->publicationFormats()->with([...PublicationFormat::PRODUCT_PARTS, 'files'])->get()->all();

        $this->assertSame([['en' => 'HTML & more', 'fr_CA' => 'HTML & more, en français'], 'DA', false, true, 'galley-everything', '10.1234/everything.g1'], [$html->name->all(), $html->entry_key, $html->physical_format, $html->is_available, $html->publisher_id, $html->doi()->sole()->doi]);
        $this->assertNull($html->file_size, 'It is that of the files.');
        $this->assertCount(0, $html->identificationCodes, 'The DOI is known already.');
        $this->assertEqualsCanonicalizing(
            [[FileStage::Galley, SalesType::NotAvailable->value, null], [FileStage::Galley, SalesType::DirectSales->value, '9.90'], [FileStage::Galley, SalesType::OpenAccess->value, '0']],
            $html->files->map(fn (SubmissionFile $file) => [$file->file_stage, $file->sales_type, $file->direct_sales_price])->all(),
        );

        $this->assertSame(['BC', true, false, 'B206', '229.5', 'mm', '450', 'gr', '10', '24', 'CA', 'Y', '21'], [
            $paperback->entry_key, $paperback->physical_format, $paperback->is_available, $paperback->product_form_detail_code, $paperback->height, $paperback->height_unit_code,
            $paperback->weight, $paperback->weight_unit_code, $paperback->front_matter, $paperback->back_matter, $paperback->country_manufacture_code,
            $paperback->returnable_indicator_code, $paperback->product_availability_code,
        ]);
        $this->assertSame([['15', '9780306406157'], ['03', '9780306406157']], $paperback->identificationCodes->map(fn ($code) => [$code->code, $code->value])->all());
        $this->assertSame([['01', '00', '20260220'], ['11', '05', '2025']], $paperback->publicationDates->map(fn ($date) => [$date->role, $date->date_format, $date->date])->all());
        $this->assertSame([['01', false, ['CA', 'US']], ['02', false, []], ['03', true, []]], $paperback->salesRights->map(fn ($rights) => [$rights->type, $rights->row_setting, $rights->countries_included])->all());

        $people = $rich->representatives()->pluck('representative_id', 'name');
        $this->assertCount(2, $people, 'Each is there once, however many markets name it.');
        $market = $paperback->markets->first();
        $this->assertSame([$people['Agents & Friends'], $people['Books by Bicycle']], [$market->agent_id, $market->supplier_id]);
        // Version 3 writes the code of the audience in the place of the number of its list.
        $this->assertSame(['05', '11', '12'], [$rich->audience, $rich->audience_range_qualifier, $rich->audience_range_exact]);
    }

    public function test_what_came_in_goes_out_and_comes_in_the_same(): void
    {
        $this->import($this->fixture('3.6'));
        $file = $this->export($this->imported());
        $this->assertValid($file);

        $this->forgetImported();
        $run = $this->import($file);
        $this->assertSame(['done', []], [$run['status'], $run['messages']]);

        $this->assertSame($this->lines($file), $this->lines($this->export($this->imported())));
    }

    /** What the format has no element for. */
    public function test_chapters_and_series_keep_what_only_we_have(): void
    {
        $series = $this->series('green', ['prefix' => ['en' => 'The'], 'sort_option' => 'title-ASC']);
        $book = $this->book('On ferns', '2026-01-01', $series);
        $book->update(['has_chapter_dates' => true]);
        $first = $book->currentPublication;
        $first->update(['chapter_license_url' => 'https://creativecommons.org/licenses/by-nc/4.0']);
        $chapter = $first->chapters()->create(['title' => ['en' => 'Roots'], 'seq' => 0, 'publication_date' => '2026-01-20', 'license_url' => 'https://creativecommons.org/licenses/by/4.0', 'has_page' => true]);
        $second = $first->replicate()->fill(['version_major' => 2, 'source_publication_id' => $first->id]);
        $second->save();
        $second->chapters()->create(['title' => ['en' => 'Deeper Roots'], 'seq' => 0, 'source_chapter_id' => $chapter->id]);
        $file = $this->export([$book]);
        $this->assertValid($file);

        $this->publication()->update(['series_id' => null]);
        Publication::query()->update(['series_id' => null]);
        $series->delete();
        $run = $this->import($file);
        $this->assertSame(['done', ['The press had no series with the address "green". "Green" was added.']], [$run['status'], array_column($run['messages'], 'text')]);

        [$copy] = $this->imported();
        [$old, $new] = $copy->publications()->orderBy('publication_id')->get()->all();
        $this->assertTrue($copy->has_chapter_dates);
        $this->assertSame('https://creativecommons.org/licenses/by-nc/4.0', $old->chapter_license_url);
        $added = Series::query()->sole();
        $this->assertSame([['en' => 'The'], 'title-ASC'], [$added->prefix->all(), $added->sort_option]);

        $roots = $old->chapters()->sole();
        $this->assertSame(['2026-01-20', 'https://creativecommons.org/licenses/by/4.0', true], [$roots->publication_date->format('Y-m-d'), $roots->license_url, $roots->has_page]);
        $this->assertSame($roots->id, $new->chapters()->sole()->source_chapter_id);
    }

    /** Compared with the database: two files that both lack something are the same. */
    public function test_nothing_that_was_entered_for_the_trade_goes_missing(): void
    {
        $format = $this->addFormat('Paperback');
        $format->update(['physical_format' => true, 'entry_key' => 'BC', 'height' => '229.5', 'height_unit_code' => 'mm', 'front_matter' => 'xii', 'imprint' => 'Moss & Books', 'product_composition_code' => '00', 'product_availability_code' => '21']);
        $agent = $this->submission->representatives()->create(['is_supplier' => false, 'role' => '08', 'name' => 'Agents & Friends', 'representative_id_type' => '06', 'representative_id_value' => '0614141000012', 'email' => 'agent@example.org']);
        $market = ['countries_included' => ['CA'], 'market_date_role' => '01', 'market_date_format' => '00', 'market_date' => '20260220', 'price' => '24.00', 'currency_code' => 'CAD'];
        $format->markets()->create([...$market, 'price_type_code' => '01', 'tax_type_code' => '01', 'tax_rate_code' => 'S', 'agent_id' => $agent->id]);
        $format->markets()->create([...$market, 'price_type_code' => '02']);
        $format->markets()->create([...$market, 'price_type_code' => '02', 'tax_rate_code' => 'R']);
        $this->submission->update(['audience' => '01', 'audience_range_qualifier' => '17', 'audience_range_from' => '12', 'audience_range_to' => '18']);

        $file = $this->export([$this->submission]);
        $this->assertValid($file);
        $run = $this->import($file);
        $this->assertSame(['done', []], [$run['status'], $run['messages']]);

        $ids = ['publication_format_id' => 0, 'publication_id' => 0, 'market_id' => 0, 'agent_id' => 0, 'representative_id' => 0, 'submission_id' => 0];
        $product = fn (Submission $book) => [
            array_diff_key($book->currentPublication()->sole()->publicationFormats()->sole()->attributesToArray(), $ids),
            $book->currentPublication()->sole()->publicationFormats()->sole()->markets()->get()->map(fn ($market) => array_diff_key($market->attributesToArray(), $ids))->all(),
            $book->representatives()->get()->map(fn ($representative) => array_diff_key($representative->attributesToArray(), $ids))->all(),
            $book->only(['audience', 'audience_range_qualifier', 'audience_range_from', 'audience_range_to']),
        ];
        $copy = $this->imported()[0];
        $this->assertEquals($product($this->submission->fresh()), $product($copy));
        $this->assertSame([$copy->representatives()->sole()->id, null, null], $copy->currentPublication->publicationFormats()->sole()->markets()->pluck('agent_id')->all());
    }

    public function test_a_doi_that_is_in_use_does_not_come_back_as_a_product_code(): void
    {
        $this->import($this->fixture('3.6'));
        $run = $this->import($this->fixture('3.6'));
        $this->assertContains('The DOI 10.1234/everything.g1 was left out because it belongs to something else already.', array_column($run['messages'], 'text'));

        $format = array_last($this->imported())->currentPublication->publicationFormats()->first();
        $this->assertSame([null, 0], [$format->doi_id, $format->identificationCodes()->count()]);
    }

    public function test_a_file_of_3_3_names_the_series_by_its_path(): void
    {
        $green = $this->series('green');
        $run = $this->import($this->file('<title>On moss</title>', 'version="1" status="1" series="green" series_position="4"'));
        $this->assertSame(['done', []], [$run['status'], $run['messages']]);
        $this->assertSame([$green->id, '4'], array_values($this->imported()[0]->currentPublication->only(['series_id', 'series_position'])));

        $run = $this->import($this->file('<title>On ferns</title>', 'version="1" status="1" series="blue"'));
        $this->assertSame(['The press had no series with the address "blue". "blue" was added.'], array_column($run['messages'], 'text'));
        $this->assertSame('blue', $this->imported()[1]->currentPublication->section()->sole()->getAttribute('path'));
    }

    public function test_an_author_of_a_chapter_who_is_not_in_the_book_is_reported(): void
    {
        $run = $this->import($this->file('<title>On moss</title><authors><author id="5"><givenname>Ada</givenname><country>CA</country><email>ada@example.org</email></author></authors>'
            .'<chapters><chapter id="1" seq="0"><title>Roots</title><chapterAuthor author_id="77" seq="0"/><chapterAuthor author_id="5" seq="1"/></chapter></chapters>'));

        $this->assertSame(['done', ['The chapter "Roots" names an author who is not among those of the book, and is without this author now.']], [$run['status'], array_column($run['messages'], 'text')]);
        $this->assertSame(['Ada'], $this->imported()[0]->currentPublication->chapters()->sole()->authors()->get()->map(fn ($author) => $author->given_name->in('en'))->all());
    }

    public function test_onix_in_the_file_follows_its_schema(): void
    {
        $this->import($this->fixture('3.6'));
        $document = new DOMDocument;
        $document->loadXML($this->export($this->imported()));
        $products = iterator_to_array($document->getElementsByTagNameNS('http://pkp.sfu.ca', 'Product'), false);
        $this->assertCount(9, $products);

        // The header is of the other plugin, which writes whole files of ONIX.
        $parts = implode('', array_map(fn (DOMElement $product) => $this->asOnix($product), $products));
        $header = '<Header><Sender><SenderName>Moss</SenderName></Sender><SentDateTime>20260210</SentDateTime></Header>';
        $message = '<ONIXMessage release="3.0" xmlns="'.ProductWriter::NAMESPACE.'" xmlns:onix="'.ProductWriter::NAMESPACE."\">$header$parts</ONIXMessage>";

        $this->assertSame([], XmlDocument::schemaErrors($message, base_path('plugins/onix/schema/ONIX_BookProduct_3.0_reference.xsd')));
    }

    public function test_a_file_that_belongs_to_no_format_stays_with_its_chapter(): void
    {
        $chapter = $this->addChapter('Roots');
        $file = $this->as($this->editor)->addFile('submission', 'roots.pdf');
        SubmissionFile::findOrFail($file)->update(['chapter_id' => $chapter->id]);

        $this->as($this->manager)->import($this->export([$this->submission]));

        $this->assertSame(['roots.pdf'], $this->filesOf($this->imported()[0]->currentPublication->chapters()->sole()));
    }

    public function test_what_a_form_would_refuse_is_left_out(): void
    {
        $product = '<Product xmlns:o="'.ProductWriter::NAMESPACE.'"><o:ProductIdentifier><o:ProductIDType>99</o:ProductIDType><o:IDValue>1</o:IDValue></o:ProductIdentifier>'
            .'<o:DescriptiveDetail><o:ProductComposition>00</o:ProductComposition><o:Measure><o:MeasureType>01</o:MeasureType><o:Measurement>tall</o:Measurement><o:MeasureUnitCode>mm</o:MeasureUnitCode></o:Measure>'
            .'<o:Extent><o:ExtentType>03</o:ExtentType><o:ExtentValueRoman>'.str_repeat('seven', 60).'</o:ExtentValueRoman></o:Extent></o:DescriptiveDetail>'
            .'<o:PublishingDetail><o:PublishingDate><o:PublishingDateRole>01</o:PublishingDateRole><o:Date dateformat="00">soon</o:Date></o:PublishingDate></o:PublishingDetail></Product>';
        $run = $this->import($this->file('<title>On liverwort</title><publication_format entry_key="XX" physical_format="true"><?omp-taxes [{"tax_rate_code":"free"}, 7]?><name locale="en">Paperback</name>'.$product.'</publication_format>'
            .'<series><title locale="en">Odd</title><path>javascript:alert(1)</path></series>'));

        $this->assertSame('done', $run['status']);
        $texts = implode("\n", array_column($run['messages'], 'text'));

        foreach (['"99"', '"tall"', '"sevenseven', '"soon"', '"XX"', '"javascript:alert(1)"'] as $value) {
            $this->assertStringContainsString($value, $texts);
        }

        $book = $this->imported()[0]->currentPublication;
        $this->assertNull($book->series_id);
        $format = $book->publicationFormats()->with(PublicationFormat::PRODUCT_PARTS)->sole();
        $this->assertSame([PublicationFormat::PRINTED, '00', null, 0, 0], [$format->entry_key, $format->product_composition_code, $format->height, $format->identificationCodes->count(), $format->publicationDates->count()]);
    }

    public function test_a_day_that_has_passed_publishes_nothing(): void
    {
        $this->travelTo('2028-05-06');
        $expected = ['2028-05-07' => SubmissionStatus::Scheduled, '2028-05-06' => SubmissionStatus::Queued, '' => SubmissionStatus::Queued];

        foreach ($expected as $date => $status) {
            $run = $this->import($this->file('<title>On liverwort</title>', "status=\"5\" date_published=\"$date\""));
            $this->assertSame('done', $run['status']);
            $this->assertSame($status === SubmissionStatus::Queued ? [__('plugins.importexport.native.import.warning.dateHasPassed')] : [], array_column($run['messages'], 'text'));
            $this->assertSame($status, array_last($this->imported())->status);
        }
    }

    public function test_a_book_in_internal_review_stays_there(): void
    {
        $this->submission->update(['stage_id' => WorkflowStage::InternalReview]);
        $this->import($this->export([$this->submission]));

        $this->assertSame(WorkflowStage::InternalReview, $this->imported()[0]->stage_id);
    }

    /** Besides two for each, about the rights of who asks for them. */
    public function test_all_books_take_the_same_number_of_queries(): void
    {
        $this->import($this->fixture('3.6'));
        $rich = $this->imported()[2];
        $count = function (Submission ...$books) {
            $queries = 0;
            Event::listen(QueryExecuted::class, function () use (&$queries) {
                $queries++;
            });
            $this->export($books);

            return $queries;
        };

        $one = $count($rich);
        $this->assertSame($one + 2 * 2, $count(...$this->imported()));
    }

    /** A press can sell the whole book as one file, and still list its chapters. */
    public function test_a_file_that_all_chapters_name_belongs_to_the_last_of_them(): void
    {
        $file = '<submission_file id="7" file_id="7" stage="proof" genre="Book Manuscript"><name>moss.pdf</name><file id="7" filesize="4" extension="pdf"><embed encoding="base64">bW9zcw==</embed></file></submission_file>';
        $format = '<publication_format physical_format="false" entry_key="DA"><name>PDF</name><seq>0</seq><submission_file_ref id="7"/></publication_format>';
        $chapters = implode('', array_map(fn (int $number) => "<chapter id=\"$number\"><title>Chapter $number</title><submission_file_ref id=\"7\"/></chapter>", range(1, 9)));
        $changes = 0;
        SubmissionFile::saving(function (SubmissionFile $file) use (&$changes) {
            $changes += (int) $file->isDirty('chapter_id');
        });
        $run = $this->import(str_replace('<publication ', "$file<publication ", $this->file("<title>On moss</title>$format<chapters>$chapters</chapters>")));

        $this->assertSame('done', $run['status'], json_encode($run['messages']));
        $chapters = $this->imported()[0]->currentPublication->chapters()->get();
        $this->assertSame([[], ['moss.pdf']], [$this->filesOf($chapters->first()), $this->filesOf($chapters->last())]);
        $this->assertSame(1, $changes);
    }

    public function test_a_file_of_3_4(): void
    {
        $run = $this->import($this->fixture('3.4'));
        $this->assertSame(['done', ['The press had no series with the address "green". "Green Books" was added.']], [$run['status'], array_column($run['messages'], 'text')]);

        [$submission] = $this->imported();
        $book = $submission->currentPublication;
        $this->assertSame([VersionStage::VersionOfRecord, 2, 0, WorkflowStage::Done, WorkType::Monograph], [$book->version_stage, $book->version_major, $book->version_minor, $submission->stage_id, $submission->work_type]);
        $this->assertSame(['The', 'Winter Moss', 'Green Books', '4'], [$book->prefix->in('en'), $book->title->in('en'), $book->section()->sole()->title->in('en'), $book->series_position]);
        $this->assertSame(['Garden'], $book->contributors()->first()->affiliations()->get()->map(fn ($affiliation) => $affiliation->name->in('en'))->all());

        $format = $book->publicationFormats()->with('identificationCodes')->sole();
        $this->assertSame(['PDF', '9789519854885'], [$format->name->in('en'), $format->code('15')]);
        $file = $format->files()->sole();
        $this->assertSame(['hello', SalesType::OpenAccess->value], [Storage::disk('local')->get($file->file->path), $file->sales_type]);
        $this->assertSame($file->chapter_id, $book->chapters()->sole()->id);
    }

    public function test_all_errors_are_listed_and_nothing_stays(): void
    {
        $run = $this->import('<monographs xmlns="http://pkp.sfu.ca">'
            .'<monograph locale="en" stage="production" status="1"><publication id="1" status="1"><title>In a series</title><series><title locale="en">Green</title><path>green</path></series></publication></monograph>'
            .'<monograph locale="en" stage="production" status="1"><publication id="1" status="1"><title>Without a file</title>'
            .'<publication_format entry_key="DA"><name locale="en">PDF</name><submission_file_ref id="9"/></publication_format></publication></monograph>'
            .'</monographs>');

        $this->assertSame('failed', $run['status']);
        $this->assertContains(['Book "Without a file"', 'The file of "PDF" is missing.'], array_map(fn (array $message) => [$message['place'], $message['text']], $run['messages']));
        $this->assertSame([], $this->imported());
        $this->assertSame(0, Series::query()->count());

        $this->assertSame(__('plugins.importexport.native.import.error.empty'), $this->import('<monographs xmlns="http://pkp.sfu.ca"/>')['messages'][0]['text']);
        $this->assertStringContainsString('monographs, monograph', $this->import('<articles xmlns="http://pkp.sfu.ca"/>')['messages'][0]['text']);
    }

    public function test_the_commands(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'native');

        try {
            $this->artisan('omp:tools', ['context' => 'moss'])->expectsOutputToContain('Export Books')->assertSuccessful();
            $this->artisan('omp:import', ['tool' => 'native', 'context' => 'moss', 'file' => base_path('tests/fixtures/native-3.6.xml')])->assertSuccessful();
            $this->artisan('omp:export', ['tool' => 'native', 'context' => 'moss', 'file' => $path, 'operation' => 'monographs'])->assertSuccessful();
            $this->assertValid((string) file_get_contents($path));
            $this->assertSame(4, substr_count((string) file_get_contents($path), '<monograph '));
        } finally {
            unlink($path);
        }
    }

    private function fixture(string $version): string
    {
        return (string) file_get_contents(base_path("tests/fixtures/native-$version.xml"));
    }

    /** One book. */
    private function file(string $version, string $attributes = 'status="1"'): string
    {
        return "<monograph xmlns=\"http://pkp.sfu.ca\" locale=\"en\" stage=\"production\" status=\"1\"><publication id=\"1\" $attributes>$version</publication></monograph>";
    }

    /** @return array<string, mixed> how it went */
    private function import(string $xml): array
    {
        $upload = $this->post($this->url('uploads'), ['file' => UploadedFile::fake()->createWithContent('books.xml', $xml)], ['Accept' => 'application/json'])
            ->assertCreated()->json('data.id');

        return $this->postJson($this->url('tools/native/runs'), ['operation' => 'import', 'uploadId' => $upload])->assertAccepted()->json('data');
    }

    /** @param list<Submission> $books */
    private function export(array $books): string
    {
        $run = $this->postJson($this->url('tools/native/runs'), ['operation' => 'monographs', 'ids' => array_column($books, 'id')])->assertAccepted()->json('data');
        $this->assertSame(['done', []], [$run['status'], $run['messages']]);

        return $this->get($run['result']['url'])->assertOk()->streamedContent();
    }

    /** @return list<Submission> what the imports have brought, the oldest first */
    private function imported(): array
    {
        return $this->press->submissions()->whereHas('eventLog', fn ($log) => $log->where('event_type', SubmissionLogEvent::Imported))
            ->with('currentPublication')->orderBy('submission_id')->get()->all();
    }

    /** @return list<string> */
    private function filesOf(Chapter $chapter): array
    {
        return SubmissionFile::query()->get()->where('chapter_id', $chapter->id)->map(fn (SubmissionFile $file) => $file->name->in('en'))->values()->all();
    }

    private function forgetImported(): void
    {
        foreach ([Publication::class, PublicationFormat::class, Chapter::class] as $class) {
            $class::query()->update(['doi_id' => null]);
        }

        Publication::query()->update(['url_path' => null]);
        PublicationFormat::query()->update(['url_path' => null]);
        Doi::query()->delete();
        array_map(fn (Submission $submission) => $submission->eventLog()->delete(), $this->imported());
    }

    /** @return list<string> without numbers of the database, sorted: the languages of a text have no order of their own */
    private function lines(string $xml): array
    {
        $lines = explode("\n", (string) preg_replace([
            '~<id type="internal".*?</id>~', '~ (id|file_id|\w+_(publication|contact|file)_id|author_id)="\d+"~', '~<\?omp-source-chapter \d+\?>~',
            '~submission_\d+_\d+_coverImage_\w+-\d+~', '~(PKID</onix:IDTypeName>\s*<onix:IDValue>)\d+~', '~/catalog/book/\d+[^<]*~', '~(RecordReference>[^<]*?)\d+<~',
        ], ['', '', '', '', '$1', '', '$1<'], $xml));
        sort($lines);

        return $lines;
    }

    /** A product as it is in a file of the trade, where it is not in the namespace of PKP. */
    private function asOnix(DOMElement $product): string
    {
        $children = array_map(fn ($child) => (string) $product->ownerDocument?->saveXML($child), iterator_to_array($product->childNodes, false));

        return '<Product>'.implode('', $children).'</Product>';
    }

    private function assertValid(string $xml): void
    {
        $document = new DOMDocument;
        $document->loadXML($xml);
        // What is wrong is a warning of PHP, which ends the test.
        $this->assertTrue($document->schemaValidate(Package::path('../plugins/native/schema/omp/native.xsd')));
    }
}
