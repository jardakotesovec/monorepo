<?php

namespace Tests\Feature\Plugins\Datacite;

use App\Models\Issue;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\DoiStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Decision;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Xml\XmlDocument;
use Tests\Feature\Plugins\MakesFullArticle;
use Tests\Feature\Site\PageTestCase;

/** With answers as DataCite documents them. Nothing leaves the test. The files beside this one say what is sent. */
final class DataciteTest extends PageTestCase
{
    use MakesFullArticle;

    private User $manager;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['pkp.sandbox' => false]);
        $this->travelTo('2025-04-01 12:00:00');
        $this->manager = $this->userWithRole(Role::Manager, $this->journal);
        $this->journal->forceFill(['registration_agency' => 'dataciteplugin'])->save();
        $this->url = '/api/v2/journals/physics';
        $this->enablePlugin('datacite', $this->journal);
        $this->configure(['username' => 'user', 'password' => 'hush']);
    }

    public function test_the_records_of_an_article_and_its_files(): void
    {
        $submission = $this->fullArticle();
        Decision::factory()->create(['submission_id' => $submission->id, 'decision' => DecisionType::Accept, 'date_decided' => '2025-02-01']);
        Decision::factory()->create(['submission_id' => $submission->id, 'decision' => DecisionType::Accept, 'date_decided' => '2025-02-20']);
        $data = SubmissionFile::query()->whereField('name', 'measurements.csv', 'en')->sole();
        $data->update(['subject' => ['en' => 'Chemistry'], 'creator' => ['en' => 'Lab team'], 'description' => ['en' => 'All we measured'], 'creation_date' => '2024-12']);

        $files = $this->export(['submissionIds' => [$submission->id]]);

        $this->assertCount(3, $files);
        $this->assertXmlIs('article.xml', $this->of('10.1234/article', $files));
        $this->assertXmlIs('data.xml', $this->of('10.1234/data', $files));
        $pdf = $this->of('10.1234/pdf', $files);
        $this->assertSame(['10.1234/article'], $this->values($pdf, '//d:relatedIdentifier[@relationType = "IsPartOf"]'));
        $this->assertSame(['JournalArticle'], $this->values($pdf, '//d:resourceType/@resourceTypeGeneral'));
    }

    public function test_what_the_journal_does_not_show_of_an_issue_is_not_sent(): void
    {
        $submission = $this->fullArticle();
        Issue::sole()->update(['show_volume' => false, 'show_number' => false, 'show_year' => true, 'show_title' => false]);

        $article = $this->of('10.1234/article', $this->export(['submissionIds' => [$submission->id]]));

        $this->assertSame([], $this->values($article, '//d:relatedItem/d:volume'));
        $this->assertSame([Issue::sole()->identification('en')], $this->values($article, '//d:relatedItem/d:issue'));
    }

    public function test_the_record_of_an_issue(): void
    {
        $this->fullArticle();
        $this->assertXmlIs('issue.xml', $this->export(['issueIds' => [Issue::sole()->id]])[0]);
    }

    public function test_every_version_is_registered(): void
    {
        $submission = $this->fullArticle();
        $this->journal->forceFill(['doi_versioning' => true, 'enabled_doi_types' => ['publication']])->save();
        $first = $submission->publications()->sole();
        $second = $first->replicate();
        $second->forceFill(['version_major' => 2, 'doi_id' => $this->doi('v2')->id])->save();
        $submission->forceFill(['current_publication_id' => $second->id])->save();
        Http::fake(['https://mds.datacite.org/*' => Http::response('OK', 201)]);

        $this->deposit($submission);

        $this->assertSame([DoiStatus::Registered, DoiStatus::Registered], Doi::whereIn('doi', ['10.1234/article', '10.1234/v2'])->pluck('status')->all());
        Http::assertSentCount(4);
        Http::assertSent(fn (Request $request) => $request->body() === "doi=10.1234/article\nurl=http://localhost/physics/article/view/$submission->id/version/$first->id");
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/metadata') && $this->values($request->body(), '//d:relatedIdentifier[@relationType = "IsNewVersionOf"]') === ['10.1234/article']);
    }

    public function test_a_deposit_has_two_steps(): void
    {
        $submission = $this->fullArticle();
        $this->journal->forceFill(['enabled_doi_types' => ['publication']])->save();
        Http::fake(['https://mds.datacite.org/*' => Http::response('OK', 201)]);

        $this->deposit($submission);

        $sent = Http::recorded()->map(fn (array $pair) => $pair[0]);
        $this->assertSame(['https://mds.datacite.org/metadata', 'https://mds.datacite.org/doi'], $sent->map->url()->all());
        $this->assertTrue($sent[0]->hasHeader('Authorization', 'Basic '.base64_encode('user:hush')) && $sent[0]->hasHeader('Content-Type', 'application/xml;charset=UTF-8'));
        $this->assertSame("doi=10.1234/article\nurl=http://localhost/physics/article/view/$submission->id", $sent[1]->body());
        $doi = Doi::where('doi', '10.1234/article')->sole();
        $this->assertSame([DoiStatus::Registered, 'dataciteplugin'], [$doi->status, $doi->registration_agency]);
    }

    public function test_the_test_system_gets_other_dois_and_addresses(): void
    {
        $this->configure(['test_mode' => true, 'test_username' => 'tester', 'test_password' => 'quiet', 'test_doi_prefix' => '10.9999']);
        $submission = $this->fullArticle();
        $this->journal->forceFill(['enabled_doi_types' => ['publication']])->save();
        Http::fake(['https://mds.test.datacite.org/*' => Http::response('OK', 201)]);

        $this->deposit($submission);

        Http::assertSent(fn (Request $request) => $request->body() === "doi=10.9999/article\nurl=https://example.com/physics/article/view/$submission->id"
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('tester:quiet')));
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/metadata') && $this->values($request->body(), '//d:identifier') === ['10.9999/article']);
        $this->assertSame('Sent to the test system of DataCite. The DOI itself is not registered yet.', Doi::where('doi', '10.1234/article')->sole()->registration_message);
    }

    public function test_what_datacite_refuses_is_told(): void
    {
        $submission = $this->fullArticle();
        $this->journal->forceFill(['enabled_doi_types' => ['publication']])->save();
        Http::fake(['https://mds.datacite.org/*' => Http::sequence([
            Http::response('<b>[xml] No matching declaration</b>', 422), Http::response('Bad credentials', 401), Http::response('hush', 500),
        ])->whenEmpty(fn () => throw new ConnectionException('for https://user:hush@mds.datacite.org'))]);
        $told = function () use ($submission) {
            try {
                $this->deposit($submission);
            } catch (\Throwable) {
                // The queue would try it again. Here it is run at once.
            }

            $doi = Doi::where('doi', '10.1234/article')->sole();
            $this->assertSame(DoiStatus::Error, $doi->status);

            return $doi->registration_message;
        };

        $this->assertSame('DataCite did not accept it: [xml] No matching declaration (422)', $told());
        $this->assertStringContainsString('user name and password', $told());
        $this->assertStringNotContainsString('hush', $told());
        $this->assertStringNotContainsString('hush', $told());
    }

    public function test_the_test_system_needs_a_prefix(): void
    {
        $save = fn (array $settings) => $this->actingAs($this->manager)->patchJson("$this->url/plugins/datacite/settings", $settings);

        $save(['testMode' => true])->assertUnprocessable()->assertJsonValidationErrors('testDoiPrefix');
        $save(['testMode' => true, 'testDoiPrefix' => '10.9999'])->assertOk();
    }

    /** @param array<string, mixed> $settings */
    private function configure(array $settings): void
    {
        app(PluginManager::class)->settings('datacite', $this->journal)->update($settings);
    }

    private function deposit(Submission $submission): void
    {
        $this->actingAs($this->manager)->withoutExceptionHandling()->postJson("$this->url/dois/deposit", ['submissionIds' => [$submission->id]])->assertSuccessful();
    }

    /**
     * @param  array<string, list<int>>  $ids
     * @return list<string>
     */
    private function export(array $ids): array
    {
        $content = $this->actingAs($this->manager)->post("$this->url/dois/export", $ids)->assertOk()->getContent();

        if (! str_starts_with($content, 'PK')) {
            return [$content];
        }

        file_put_contents($path = tempnam(sys_get_temp_dir(), 'datacite'), $content);
        $archive = new \ZipArchive;
        $archive->open($path);

        return array_map(fn (int $i) => (string) $archive->getFromIndex($i), range(0, $archive->numFiles - 1));
    }

    /** @param list<string> $files */
    private function of(string $doi, array $files): string
    {
        return array_find($files, fn (string $xml) => $this->values($xml, '//d:identifier') === [$doi]) ?? $this->fail("There is no record of $doi.");
    }

    /** @return list<string> */
    private function values(string $xml, string $path): array
    {
        $document = XmlDocument::parse($xml) ?? $this->fail('It is no XML.');
        $document->registerNamespace('d', 'http://datacite.org/schema/kernel-4');

        return array_map(fn (\DOMNode $node) => trim((string) $node->textContent), iterator_to_array($document->query($path), false));
    }

    /** Ids are "#" in the file. */
    private function assertXmlIs(string $file, string $xml): void
    {
        $xml = preg_replace('~(publisherId">)[^<]+~', '$1#', $xml);

        if (getenv('UPDATE_FILES')) {
            file_put_contents(__DIR__."/$file", $xml);
        }

        $this->assertSame(file_get_contents(__DIR__."/$file"), $xml);
    }
}
