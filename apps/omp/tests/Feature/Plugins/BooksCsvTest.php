<?php

namespace Tests\Feature\Plugins;

use App\Enums\WorkType;
use App\Models\PublicationFormat;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\PendingCommand;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Submission;
use Tests\ShelvesBooks;
use Tests\TestCase;

final class BooksCsvTest extends TestCase
{
    use ShelvesBooks;

    private const string HEADER = 'pressPath,authorString,title,abstract,seriesPath,year,isEditedVolume,locale,filename,doi';

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = sys_get_temp_dir().'/'.uniqid('books-csv-', true);
        File::makeDirectory($this->directory);
        File::put("$this->directory/submission.pdf", '%PDF-1.4 moss');
        $this->submission->delete();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);
        parent::tearDown();
    }

    /** The line is that of the sample.csv of 3.6. */
    public function test_a_book_of_3_6_comes_into_the_catalog(): void
    {
        $this->import('moss,Author1 Surname1<author@pkp.sfu.ca>;Author2 Surname2<author2@sfu.pkp.ca>,Title text,Abstract text,,2024,1,en,submission.pdf,https://doi.org/10.1111/hex.12487')
            ->assertSuccessful();

        $book = Submission::query()->sole();
        $publication = $book->currentPublication()->with('contributors.roles')->first();
        $this->assertSame([SubmissionStatus::Published, 'en', WorkType::EditedVolume->value], [$book->status, $book->locale, $book->getRawOriginal('work_type')]);
        $this->assertSame([PublicationStatus::Published, '2024-01-01', 'Title text', 'Abstract text'], [$publication->status, $publication->date_published->toDateString(), $publication->title->in('en'), $publication->abstract->in('en')]);
        $this->assertSame('Moss Press', $publication->journal_name->in('en'));

        $this->assertSame([['Author1 Surname1', 'author@pkp.sfu.ca'], ['Author2 Surname2', 'author2@sfu.pkp.ca']], $publication->contributors->map(fn (Contributor $author) => [$author->name(), $author->email])->all());
        $this->assertSame($publication->contributors[0]->id, $publication->primary_contact_id);
        $this->assertSame('AUTHOR', $publication->contributors[1]->roles->sole()->contributor_role_identifier->value);

        $format = $publication->publicationFormats()->sole();
        $this->assertSame(['PDF', 'DA', '20', true, '10.1111/hex.12487'], [(string) $format->name, $format->entry_key, $format->product_availability_code, $format->isOffered(), $format->doi->doi]);
        $this->assertSame(['01', '05', '2024'], [$format->publicationDates->sole()->role, $format->publicationDates->sole()->date_format, $format->publicationDates->sole()->date]);
        $file = $format->files()->sole();
        $this->assertSame(['submission.pdf', '0', 'application/pdf'], [(string) $file->name, $file->direct_sales_price, $file->file->mimetype]);
        $this->assertSame('%PDF-1.4 moss', Storage::disk('local')->get($file->file->path));
        $this->assertFileExists("$this->directory/submission.pdf");

        $this->guest()->get('/moss/en/catalog')->assertOk()->assertSee('Title text');
        $this->get("/moss/en/catalog/book/$book->id")->assertOk()->assertSee('Author1 Surname1')->assertSee('PDF');
    }

    public function test_names_series_and_languages_as_people_write_them(): void
    {
        $series = $this->series('green');
        $this->press->update(['supported_submission_locales' => ['en', 'fr_CA']]);

        $this->import(
            "moss,José García Márquez <jose@example.org>; Jean-Luc;O'Neil;<nobody@example.org>,Mousse,,green,,0,fr_CA,,",
            'moss,,Untold,,brown,2023,,en_US,,',
            'fern,Ana,Ferns,,,2024,,en,,',
            ',,,,,,,,,',
            'moss,"Silva, Ana;Bo <at home>;Cy <cy@example>;Di < di@example.org >",Kept,,,,,en,,',
        )->expectsOutputToContain('"Silva, Ana"')->expectsOutputToContain('"Bo <at home>"')->expectsOutputToContain('fern')->expectsOutputToContain('<nobody@example.org>')->expectsOutputToContain('brown')->assertSuccessful();

        [$first, $second, $third] = Submission::query()->orderBy('submission_id')->with('currentPublication.contributors')->get()->all();
        $this->assertSame([['José', 'García Márquez', 'jose@example.org'], ['Jean-Luc', null, 'office@example.org'], ["O'Neil", null, 'office@example.org']], $first->currentPublication->contributors
            ->map(fn (Contributor $author) => [$author->given_name->in('fr_CA'), $author->family_name->in('fr_CA'), $author->email])->all());
        $this->assertSame([$series->id, today()->toDateString()], [$first->currentPublication->series_id, $first->currentPublication->date_published->toDateString()]);
        $this->assertSame(WorkType::Monograph->value, $first->getRawOriginal('work_type'));
        $this->assertSame(['en', null], [$second->locale, $second->currentPublication->series_id]);
        $this->assertSame(['cy@example', 'di@example.org'], $third->currentPublication->contributors->pluck('email')->all());
        $this->assertFalse(PublicationFormat::query()->first()->isOffered(), 'There is nothing to read in it.');
    }

    public function test_nothing_comes_in_if_a_line_is_wrong(): void
    {
        Doi::create(['context_id' => $this->press->id, 'doi' => '10.1234/taken']);

        $this->import(
            'moss,Ana,Good,,,2024,,en,submission.pdf,10.1234/new',
            'moss,Ana,,,,2024,,en,,',
            'moss,Ana,Language,,,2024,,xx,,',
            'moss,Ana,Year,,,MMXXIV,,en,,',
            'moss,Ana,File,,,2024,,en,missing.pdf,',
            'moss,Ana,Doi,,,2024,,en,,10.1234/taken',
            'moss,Ana,Twice,,,2024,,en,,10.1234/new',
            'moss,Ana,No doi,,,2024,,en,,abc',
            'moss,Ana,Year,,,0000,,en,,',
            'moss,Ana,Long,,,2024,,en,,10.1234/'.str_repeat('x', 300),
        )->expectsOutputToContain('Line 3, title')->expectsOutputToContain('Line 4, locale')->expectsOutputToContain('Line 5, year')->expectsOutputToContain('Line 6, filename')
            ->expectsOutputToContain('Line 7, doi')->expectsOutputToContain('Line 8, doi')->expectsOutputToContain('Line 9, doi')
            ->expectsOutputToContain('Line 10, year')->expectsOutputToContain('Line 11, doi')->assertFailed();

        $this->assertSame(0, Submission::query()->count());
        $this->assertSame(1, Doi::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles("presses/{$this->press->id}"));
    }

    /** Excel saves so if nobody tells it otherwise. */
    public function test_a_file_in_another_encoding_is_refused_with_its_line(): void
    {
        $this->import('moss,Ana,Moss,,,2024,,en,,', "moss,Jos\xE9,Caf\xE9,,,2024,,en,,")->expectsOutputToContain('Line 3 has letters')->assertFailed();

        $this->assertSame(0, Submission::query()->count());
    }

    public function test_the_columns_can_be_in_any_order_but_have_to_be_there(): void
    {
        $file = "$this->directory/other.csv";
        File::put($file, "\xEF\xBB\xBFtitle;doi;filename;locale;isEditedVolume;year;seriesPath;abstract;authorString;pressPath;note\nMoss;;;en;;2024;;;\"Ana Silva;Bo Chen\";moss;mine\n");
        $this->artisan('omp:import', ['tool' => 'books-csv', 'context' => 'moss', 'file' => $file])->assertSuccessful();
        $this->assertSame('Ana Silva; Bo Chen', Submission::query()->sole()->currentPublication->contributors->map->name()->implode('; '));

        File::put($file, "title,doi\nMoss,\n");
        $this->artisan('omp:import', ['tool' => 'books-csv', 'context' => 'moss', 'file' => $file])->expectsOutputToContain('pressPath')->assertFailed();
        File::put($file, self::HEADER."\n");
        $this->artisan('omp:import', ['tool' => 'books-csv', 'context' => 'moss', 'file' => $file])->assertFailed();
    }

    /** Or everybody who may import could read the configuration. */
    public function test_an_upload_in_the_browser_reads_no_files_of_the_server(): void
    {
        $upload = fn () => $this->as($this->manager)->post($this->url('uploads'), ['file' => UploadedFile::fake()->createWithContent('books.csv', self::HEADER."\nmoss,Ana,Moss,,,2024,,en,".base_path('.env').",\n")], ['Accept' => 'application/json'])->json('data.id');

        $run = $this->postJson($this->url('tools/books-csv/runs'), ['operation' => 'import', 'uploadId' => $upload()])->assertAccepted()->json('data');

        $this->assertSame(['done', ['Books' => 1]], [$run['status'], $run['counts']]);
        $this->assertStringContainsString('was not added', $run['messages'][0]['text']);
        $this->assertSame(0, Submission::query()->sole()->files()->count());

        $another = $upload();
        $this->as($this->editor)->postJson($this->url('tools/books-csv/runs'), ['operation' => 'import', 'uploadId' => $another])->assertForbidden();
    }

    private function import(string ...$lines): PendingCommand
    {
        File::put("$this->directory/books.csv", implode("\n", [self::HEADER, ...$lines])."\n");

        return $this->artisan('omp:import', ['tool' => 'books-csv', 'context' => 'moss', 'file' => "$this->directory/books.csv", '--user' => 'overseer']);
    }
}
