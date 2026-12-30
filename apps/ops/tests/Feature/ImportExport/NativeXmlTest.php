<?php

namespace Tests\Feature\ImportExport;

use App\Enums\RelationStatus;
use DOMDocument;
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
use Pkp\Core\Models\Submission;
use Pkp\Core\Package;
use Pkp\Galleys\Galley;
use Tests\PostsPreprints;
use Tests\TestCase;

/** What is the same for articles is tested in OJS. fixtures/native-3.6.xml was written by OPS 3.6, its files are shorter now. */
final class NativeXmlTest extends TestCase
{
    use PostsPreprints;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->server->sections()->firstOrFail()->update(['abbreviation' => ['en' => 'PRE']]);
        $this->as($this->manager);
    }

    public function test_a_file_of_3_6_comes_in_with_everything(): void
    {
        Event::fake([PublicationPublished::class]);
        $run = $this->import($this->fixture('3.6'));
        $this->assertSame('done', $run['status'], json_encode($run['messages']));
        $this->assertSame(['Preprints' => 3], $run['counts']);
        $this->assertSame([], array_filter(array_column($run['messages'], 'text'), fn (string $text) => ! str_contains($text, 'is not known here')));

        [$scheduled, $rich, $versions] = $this->imported();
        $this->assertSame([SubmissionStatus::Scheduled, WorkflowStage::Production, '2030-01-01'], [$scheduled->status, $scheduled->stage_id, $scheduled->currentPublication->date_published->format('Y-m-d')]);
        $this->assertSame([SubmissionStatus::Published, WorkflowStage::Done, '', '2023-04-18'], [$rich->status, $rich->stage_id, $rich->submission_progress, $rich->date_submitted->format('Y-m-d')]);

        $preprint = $rich->currentPublication;
        $this->assertSame([VersionStage::AuthorOriginal, 1, 0, PublicationStatus::Published], [$preprint->version_stage, $preprint->version_major, $preprint->version_minor, $preprint->status]);
        $this->assertSame(['en' => 'The Facets Of Job Satisfaction', 'fr_CA' => 'Un titre en français'], $preprint->title->all());
        $this->assertSame(['rich', 'preprint-2', '10.1234/pub.2', 'https://creativecommons.org/licenses/by/4.0'], [$preprint->url_path, $preprint->publisher_id, $preprint->doi()->sole()->doi, $preprint->license_url]);
        $this->assertSame('PRE', $preprint->section()->sole()->abbreviation->in('en'));
        $this->assertSame('Public Knowledge Preprint Server', $preprint->getAttribute('journal_name')->in('en'));
        $this->assertSame(2, $preprint->citations()->count());
        $this->assertSame($preprint->contributors()->first()->id, $preprint->primary_contact_id);
        $this->assertSame(RelationStatus::Unknown, $preprint->relation_status);
        Storage::disk('public')->assertExists("contexts/{$this->server->id}/{$preprint->cover_image->in('en')['uploadName']}");

        [$pdf, $data] = $preprint->galleys()->with(['submissionFile.file', 'submissionFile.genre'])->get()->all();
        $this->assertSame(['PDF', '10.1234/pub.2.g2', '%PDF-1.4 2'], [$pdf->label, $pdf->doi()->sole()->doi, Storage::disk('local')->get($pdf->submissionFile->file->path)]);
        $this->assertSame([FileStage::Galley, 'Preprint Text'], [$pdf->submissionFile->file_stage, $pdf->submissionFile->genre->name->in('en')]);
        $this->assertSame(['Data', 'https://example.org/data', null], [$data->label, $data->remote_url, $data->submission_file_id]);

        [$first, $second] = $versions->publications()->orderBy('publication_id')->get()->all();
        $this->assertSame([[1, null], [2, $first->id], $second->id], [[$first->version_major, $first->source_publication_id], [$second->version_major, $second->source_publication_id], $versions->current_publication_id]);

        // It is no news.
        Event::assertNotDispatched(PublicationPublished::class);
        $this->guest()->get('/moss/preprint/view/rich')->assertOk()->assertSee('The Facets Of Job Satisfaction');
    }

    public function test_what_came_in_goes_out_and_comes_in_the_same(): void
    {
        $this->import($this->fixture('3.6'));
        $file = $this->export($this->imported());
        $this->assertValid($file);

        $this->forgetImported();
        $run = $this->import($file);
        $this->assertSame(['done', []], [$run['status'], $run['messages']]);

        $this->assertSame($this->withoutNumbers($file), $this->withoutNumbers($this->export($this->imported())));
    }

    public function test_the_relation_to_an_article_moves_along(): void
    {
        $published = $this->preprint('On ferns', '2025-02-03');
        $published->currentPublication->update(['relation_status' => RelationStatus::Published, 'vor_doi' => 'https://doi.org/10.5555/fern']);
        $refused = $this->preprint('On lichen', '2025-02-04');
        $refused->currentPublication->update(['relation_status' => RelationStatus::NotPublished]);
        $file = $this->export([$published, $refused]);
        $this->assertValid($file);

        $this->import($file);
        [$published, $refused] = $this->imported();
        $this->assertSame([RelationStatus::Published, 'https://doi.org/10.5555/fern'], [$published->currentPublication->relation_status, $published->currentPublication->vor_doi]);
        $this->assertSame([RelationStatus::NotPublished, null], [$refused->currentPublication->relation_status, $refused->currentPublication->vor_doi]);

        // Nothing comes in that the form would refuse, or not show.
        foreach (['{"relationStatus":"published","vorDoi":"javascript:alert(1)"}', '{"relationStatus":"notPublished","vorDoi":"https://doi.org/10.5555/a"}', '{"relationStatus":"unheard"}', 'broken'] as $note) {
            $run = $this->import($this->file("<?ops-relation $note?><title>On liverwort</title>"));
            $this->assertSame('done', $run['status']);
            $this->assertNull(array_last($this->imported())->currentPublication->vor_doi, $note);
        }
    }

    public function test_a_day_that_has_passed_posts_nothing(): void
    {
        $this->travelTo('2028-05-06');
        $expected = ['2028-05-07' => SubmissionStatus::Scheduled, '2028-05-06' => SubmissionStatus::Queued, '' => SubmissionStatus::Queued];

        foreach ($expected as $date => $status) {
            $run = $this->import($this->file('<title>On liverwort</title>', "status=\"5\" date_published=\"$date\""));
            $this->assertSame('done', $run['status']);
            $this->assertSame($status === SubmissionStatus::Queued ? [__('plugins.importexport.native.import.warning.dateHasPassed')] : [], array_column($run['messages'], 'text'));
            $this->assertSame([$status, WorkflowStage::Production], [array_last($this->imported())->status, array_last($this->imported())->stage_id]);
        }
    }

    /** Besides two for each, about the rights of who asks for them. */
    public function test_all_preprints_take_the_same_number_of_queries(): void
    {
        $this->import($this->fixture('3.6'));
        $rich = $this->imported()[1];
        $count = function (Submission ...$preprints) {
            $queries = 0;
            Event::listen(QueryExecuted::class, function () use (&$queries) {
                $queries++;
            });
            $this->export($preprints);

            return $queries;
        };

        $one = $count($rich);
        $this->assertSame($one + 2 * 2, $count(...$this->imported()));
    }

    public function test_a_file_of_3_4(): void
    {
        $run = $this->import($this->fixture('3.4'));
        $this->assertSame(['done', []], [$run['status'], $run['messages']]);

        [$submission] = $this->imported();
        $preprint = $submission->currentPublication;
        $this->assertSame([VersionStage::AuthorOriginal, 2, 0, WorkflowStage::Done], [$preprint->version_stage, $preprint->version_major, $preprint->version_minor, $submission->stage_id]);
        $this->assertSame(['The', 'Winter Moss', '1'], [$preprint->prefix->in('en'), $preprint->title->in('en'), $preprint->pages]);
        $this->assertSame(['moss'], array_map(strval(...), $preprint->keywords->in('en')));
        $this->assertSame('Garden', $preprint->contributors->sole()->affiliations->sole()->name->in('en'));
        $this->assertSame('hello', Storage::disk('local')->get($preprint->galleys->sole()->submissionFile->file->path));
    }

    public function test_all_errors_are_listed_and_nothing_stays(): void
    {
        $run = $this->import('<preprints xmlns="http://pkp.sfu.ca">'
            .'<preprint locale="en" stage="production" status="1"><publication id="1" status="1" section_ref="XYZ"><title>Elsewhere</title></publication></preprint>'
            .'<preprint locale="en" stage="production" status="1"><publication id="1" status="1"><title>Nowhere</title></publication></preprint>'
            .'<preprint locale="en" stage="production" status="1"><publication id="1" status="1" section_ref="PRE"><title>Without a file</title>'
            .'<preprint_galley locale="en"><name locale="en">PDF</name><submission_file_ref id="9"/></preprint_galley></publication></preprint>'
            .'</preprints>');

        $this->assertSame('failed', $run['status']);
        $this->assertSame([
            ['Preprint "Elsewhere"', 'Nothing was imported because the section "XYZ" of the preprint "Elsewhere" does not exist.'],
            ['Preprint "Nowhere"', 'Nothing was imported because the preprint "Nowhere" does not have a section.'],
            ['Preprint "Without a file"', 'The file of "PDF" is missing.'],
        ], array_map(fn (array $message) => [$message['place'], $message['text']], $run['messages']));
        $this->assertSame([], $this->imported());

        $this->assertSame(__('plugins.importexport.native.import.error.empty'), $this->import('<preprints xmlns="http://pkp.sfu.ca"/>')['messages'][0]['text']);
        $this->assertStringContainsString('preprints, preprint', $this->import('<articles xmlns="http://pkp.sfu.ca"/>')['messages'][0]['text']);
    }

    public function test_elements_of_journals_are_left_out(): void
    {
        $run = $this->import($this->file('<title>On liverwort</title><issue_identification><volume>1</volume></issue_identification>', stage: 'submission'));

        $this->assertSame(['done', ['Unknown element issue_identification']], [$run['status'], array_column($run['messages'], 'text')]);
        $this->assertSame(WorkflowStage::Production, $this->imported()[0]->stage_id);
    }

    public function test_a_doi_of_another_preprint_is_not_taken_away(): void
    {
        $this->import($this->fixture('3.6'));
        $dois = Doi::query()->orderBy('doi_id')->pluck('doi', 'doi_id')->all();
        $this->assertCount(4, $dois);

        $run = $this->import($this->fixture('3.6'));
        $this->assertSame('done', $run['status']);
        $this->assertContains(__('plugins.importexport.native.import.warning.doiInUse', ['doi' => '10.1234/pub.2']), array_column($run['messages'], 'text'));
        $this->assertSame($dois, Doi::query()->orderBy('doi_id')->pluck('doi', 'doi_id')->all());
    }

    public function test_the_commands(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'native');

        try {
            $this->artisan('ops:tools', ['context' => 'moss'])->expectsOutputToContain('Export Preprints')->assertSuccessful();
            $this->artisan('ops:import', ['tool' => 'native', 'context' => 'moss', 'file' => base_path('tests/fixtures/native-3.6.xml')])->assertSuccessful();
            $this->artisan('ops:export', ['tool' => 'native', 'context' => 'moss', 'file' => $path, 'operation' => 'preprints'])->assertSuccessful();
            $this->assertValid((string) file_get_contents($path));
            $this->assertSame(4, substr_count((string) file_get_contents($path), '<preprint '));
        } finally {
            unlink($path);
        }
    }

    private function fixture(string $version): string
    {
        return (string) file_get_contents(base_path("tests/fixtures/native-$version.xml"));
    }

    /** One preprint. */
    private function file(string $version, string $attributes = 'status="1"', string $stage = 'production'): string
    {
        return "<preprint xmlns=\"http://pkp.sfu.ca\" locale=\"en\" stage=\"$stage\" status=\"1\"><publication id=\"1\" section_ref=\"PRE\" $attributes>$version</publication></preprint>";
    }

    /** @return array<string, mixed> how it went */
    private function import(string $xml): array
    {
        $upload = $this->post($this->url('uploads'), ['file' => UploadedFile::fake()->createWithContent('preprints.xml', $xml)], ['Accept' => 'application/json'])
            ->assertCreated()->json('data.id');

        return $this->postJson($this->url('tools/native/runs'), ['operation' => 'import', 'uploadId' => $upload])->assertAccepted()->json('data');
    }

    /** @param list<Submission> $preprints */
    private function export(array $preprints): string
    {
        $run = $this->postJson($this->url('tools/native/runs'), ['operation' => 'preprints', 'ids' => array_column($preprints, 'id')])->assertAccepted()->json('data');
        $this->assertSame(['done', []], [$run['status'], $run['messages']]);

        return $this->get($run['result']['url'])->assertOk()->streamedContent();
    }

    /** @return list<Submission> what the imports have brought, the oldest first */
    private function imported(): array
    {
        return $this->server->submissions()->whereHas('eventLog', fn ($log) => $log->where('event_type', SubmissionLogEvent::Imported))
            ->with('currentPublication')->orderBy('submission_id')->get()->all();
    }

    private function forgetImported(): void
    {
        foreach ([Publication::class, Galley::class] as $class) {
            $class::query()->update(['doi_id' => null, 'url_path' => null]);
        }

        Doi::query()->delete();
        array_map(fn (Submission $submission) => $submission->eventLog()->delete(), $this->imported());
    }

    /** A database gives the languages of a text in any order. */
    private function withoutNumbers(string $xml): string
    {
        $xml = (string) preg_replace(['~<id type="internal".*?</id>~', '~ (id|file_id|\w+_(publication|contact)_id)="\d+"~', '~submission_\d+_\d+_coverImage_en-\d+~'], '', $xml);

        return (string) preg_replace_callback('~^ *<(\w+) locale=.*\n(?: *<\1 locale=.*\n)+~m', fn (array $languages) => collect(explode("\n", $languages[0]))->sort()->implode("\n"), $xml);
    }

    private function assertValid(string $xml): void
    {
        $document = new DOMDocument;
        $document->loadXML($xml);
        // What is wrong is a warning of PHP, which ends the test.
        $this->assertTrue($document->schemaValidate(Package::path('../plugins/native/schema/ops/native.xsd')));
    }
}
