<?php

namespace Tests\Feature\Plugins\Crossref;

use Crossref\CrossrefUnavailable;
use Crossref\Jobs\MatchReferences;
use Crossref\Ojs\Jobs\FindCitingArticles;
use DOMXPath;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Pkp\Core\Enums\DoiStatus;
use Pkp\Core\Enums\RecommendationType;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\UpdateType;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Models\Citation;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewerRecommendation;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Publications\PublishingCheck;
use Pkp\Core\Support\CurrentContext;
use Pkp\Core\Xml\XmlDocument;
use Tests\Feature\Plugins\MakesFullArticle;
use Tests\Feature\Site\PageTestCase;

/**
 * With answers as Crossref documents them. Nothing leaves the test. The schema
 * of Crossref needs XSD 1.1, which libxml cannot read. So no test checks the
 * records against it. The files beside this one say what is sent.
 */
final class CrossrefTest extends PageTestCase
{
    use MakesFullArticle;

    private const string DEPOSITS = 'https://api.crossref.org/v2/deposits';

    private User $manager;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['pkp.sandbox' => false]);
        $this->travelTo('2025-04-01 12:00:00');
        $this->manager = $this->userWithRole(Role::Manager, $this->journal);
        $this->journal->forceFill(['registration_agency' => 'crossrefplugin'])->save();
        $this->url = '/api/v2/journals/physics';
        $this->enablePlugin('crossref', $this->journal);
        $this->configure(['depositor_name' => 'Press', 'depositor_email' => 'doi@example.org', 'username' => 'user', 'password' => 'hush']);
    }

    public function test_the_record_of_an_article(): void
    {
        $this->assertXmlIs('article.xml', $this->export($this->fullArticle()));
    }

    public function test_every_version_has_a_record_with_crossmark(): void
    {
        $submission = $this->fullArticle();
        $this->journal->forceFill(['doi_versioning' => true])->save();
        $this->configure(['update_policy_doi' => '10.1234/policy', 'crossmark' => true]);
        $first = $submission->publications()->sole();
        $second = $this->secondVersion($submission, ['version_major' => 2, 'doi_id' => $this->doi('v2')->id]);
        $review = $this->review($submission, $first);

        $xml = $this->export($submission, '-records');
        $this->assertSame(['10.1234/v2', '10.1234/article'], $this->values($xml, '//c:journal_article/c:doi_data/c:doi'));
        $this->assertSame(["http://localhost/physics/article/view/$submission->id/version/$second->id", "http://localhost/physics/article/view/$submission->id/version/$first->id"],
            $this->values($xml, '//c:journal_article/c:doi_data/c:resource'));
        $this->assertSame(['10.1234/policy', '10.1234/policy'], $this->values($xml, '//c:crossmark/c:crossmark_policy'));
        $this->assertSame(['10.1234/article'], $this->values($xml, '//c:crossmark/c:updates/c:update[@type = "correction"][@date = "2025-03-20"]'));
        $this->assertSame(['10.1234/article'], $this->values($xml, '//c:journal_article[1]/rel:program/rel:related_item/rel:intra_work_relation[@relationship-type = "isVersionOf"]'));
        $this->assertSame(['2025-03-20', '2025-03-04'], $this->values($xml, '//c:assertion[@name = "published"]'));
        $this->assertSame(['PMUR 1.0, Approved, Rita Viewer, 2025-02-02, https://doi.org/10.1234/review'], array_unique($this->values($xml, "//c:assertion[@name = 'review-report-$review->id']")));
        $this->assertSame(['fundref', 'AccessIndicators'], $this->values($xml, '//c:journal[2]//c:custom_metadata/*[local-name() = "program"]/@name'));
    }

    public function test_the_record_of_a_review(): void
    {
        $submission = $this->fullArticle();
        $review = $this->review($submission, $submission->publications()->sole());

        $this->assertXmlIs('review.xml', $this->export($submission, '-reviews'));

        $review->update(['review_method' => ReviewMethod::Anonymous]);
        $xml = $this->export($submission, '-reviews');
        $this->assertStringNotContainsString('Viewer', $xml);
        $this->assertStringNotContainsString('competing_interest', $xml);
        $this->assertSame(['reviewer-external'], $this->values($xml, '//c:anonymous/@contributor_role'));
    }

    public function test_a_deposit_is_registered(): void
    {
        $submission = $this->fullArticle();
        Http::fake([self::DEPOSITS => Http::response($this->answer(warnings: 1, references: true))]);

        $this->deposit($submission);

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->url() === self::DEPOSITS && $request->isMultipart()
            && $this->part($request, 'usr') === 'user' && $this->part($request, 'pwd') === 'hush' && $this->part($request, 'operation') === 'doMDUpload'
            && str_contains($this->part($request, 'mdFile'), '<doi>10.1234/article</doi>'));
        $doi = Doi::where('doi', '10.1234/article')->sole();
        $this->assertSame([DoiStatus::Registered, 'crossrefplugin', '777'], [$doi->status, $doi->registration_agency, $doi->registration_reference]);
        $this->assertStringContainsString('Crossref reported warnings', $doi->registration_message);
        $this->assertSame('https://api.crossref.org/works/10.1234/article', $this->entry($submission)['recordUrl']);
        // Crossref takes no DOIs of full texts by themselves.
        $this->assertSame(DoiStatus::Unregistered, Doi::where('doi', '10.1234/pdf')->sole()->status);
        $this->assertTrue($submission->refresh()->getAttribute(MatchReferences::FIELD));
    }

    public function test_what_crossref_refuses_is_told_and_not_repeated(): void
    {
        $submission = $this->fullArticle();
        $answers = [
            'Record not processed because…' => Http::response($this->answer(failures: 1, message: 'Record not processed because…')),
            'You may not deposit with this prefix' => Http::response('<doi_batch_diagnostic><batch_id/><msg>You may not deposit with this prefix</msg></doi_batch_diagnostic>', 403),
            'Please check that your Crossref credentials are correct and try again.' => Http::response('Unauthorized', 401),
        ];
        Http::fake([self::DEPOSITS => Http::sequence(array_values($answers))]);

        foreach (array_keys($answers) as $message) {
            $this->deposit($submission);
            $this->assertSame(['error', $message], [$this->entry($submission)['status'], $this->entry($submission)['registrationMessage']]);
        }

        Http::assertSentCount(3);
    }

    public function test_if_the_answer_takes_too_long_crossref_is_asked_again(): void
    {
        $submission = $this->fullArticle();
        $results = 'https://doi.crossref.org/servlet/submissionDownload';
        Http::fake([
            self::DEPOSITS => fn () => throw new ConnectionException('cURL error 28: Operation timed out after 90001 milliseconds'),
            $results => Http::sequence([
                Http::response('<doi_batch_diagnostic status="in_process"><batch_id>x</batch_id></doi_batch_diagnostic>'),
                Http::response($this->answer()),
            ]),
        ]);

        $this->deposit($submission);

        $this->assertSame('registered', $this->entry($submission)['status']);
        Http::assertSent(fn (Request $request) => $request->url() === $results && $request['type'] === 'result' && preg_match('/^pt-\w+-records$/', $request['doi_batch_id']));
        Http::assertSentCount(2);
    }

    public function test_tests_go_to_the_test_system(): void
    {
        $this->configure(['test_mode' => true]);
        $submission = $this->fullArticle();
        Http::fake(['https://test.crossref.org/v2/deposits' => Http::response($this->answer())]);

        $this->deposit($submission);

        $this->assertSame(['registered', null], [$this->entry($submission)['status'], $this->entry($submission)['recordUrl']]);
    }

    public function test_a_review_needs_an_article_with_a_doi(): void
    {
        $submission = $this->fullArticle();
        $publication = $submission->publications()->sole();
        $this->review($submission, $publication);
        $publication->forceFill(['doi_id' => null])->save();

        $this->deposit($submission);

        Http::assertNothingSent();
        $doi = Doi::where('doi', '10.1234/review')->sole();
        $this->assertSame([DoiStatus::Error, __('plugins.generic.crossref.error.articleWithoutDoi')], [$doi->status, $doi->registration_message]);
    }

    public function test_an_issue_is_registered(): void
    {
        $issue = $this->fullArticle()->publications()->sole()->issue;
        Http::fake([self::DEPOSITS => Http::response($this->answer())]);

        $this->actingAs($this->manager)->postJson("$this->url/dois/deposit", ['issueIds' => [$issue->id]])->assertSuccessful();

        Http::assertSent(function (Request $request) use ($issue) {
            $xml = $this->part($request, 'mdFile');

            return $this->values($xml, '//c:journal_issue/c:doi_data/*') === ['10.1234/issue', "http://localhost/physics/issue/view/$issue->id"]
                && $this->values($xml, '//c:journal_article') === [];
        });
        $this->assertSame(DoiStatus::Registered, Doi::where('doi', '10.1234/issue')->sole()->status);
    }

    public function test_what_is_missing_is_told(): void
    {
        $this->fullArticle();
        $this->journal->forceFill(['publisher_institution' => null, 'online_issn' => null, 'print_issn' => null])->save();
        $this->configure(['depositor_email' => null]);

        $agency = $this->actingAs($this->manager)->getJson("$this->url/dois")->assertOk()->json('data.registrationAgency');

        $this->assertFalse($agency['isConfigured']);
        $this->assertCount(3, $agency['problems']);
        $this->assertSame('Please enter the depositor email.', $agency['problems'][0]);
        $this->assertStringNotContainsString('<', implode($agency['problems']));
    }

    public function test_settings_that_need_each_other(): void
    {
        $save = fn (array $settings) => $this->actingAs($this->manager)->patchJson("$this->url/plugins/crossref/settings", $settings);

        $save(['crossmark' => true])->assertUnprocessable()->assertJsonValidationErrors('updatePolicyDoi');
        $save(['crossmark' => true, 'updatePolicyDoi' => 'policy'])->assertUnprocessable()->assertJsonValidationErrors('updatePolicyDoi');
        $save(['crossmark' => true, 'updatePolicyDoi' => '10.1234/policy'])->assertOk();
        $save(['citedBy' => true])->assertOk();
        $save(['username' => ''])->assertUnprocessable()->assertJsonValidationErrors('username');
        $this->assertStringNotContainsString('hush', $this->getJson("$this->url/plugins/crossref/settings")->assertOk()->content());
        $this->assertNotSame('hush', DB::table('plugin_settings')->where('plugin_name', 'crossrefplugin')->where('setting_name', 'password')->value('setting_value'));
    }

    public function test_the_dois_of_references_are_found(): void
    {
        $submission = $this->fullArticle();
        [$bohr, $curie] = Citation::query()->orderBy('citation_id')->get()->all();
        MatchReferences::expect($submission);
        $answers = Http::sequence([Http::response('', 500), Http::response(['matched-references' => [
            ['key' => (string) $bohr->id, 'doi' => '10.5555/atoms'], ['key' => (string) $curie->id, 'doi' => '10.5555/other'], ['key' => '0', 'doi' => '10.5555/x'],
        ]])]);
        Http::fake(['https://doi.crossref.org/getResolvedRefs*' => $answers]);
        $run = fn () => app(CurrentContext::class)->run($this->journal, fn () => MatchReferences::dispatchSync($this->journal->id));

        $run();
        $this->assertTrue($submission->refresh()->getAttribute(MatchReferences::FIELD));
        $run();
        $this->assertSame(['10.5555/atoms', '10.5555/radium'], [$bohr->refresh()->doi, $curie->refresh()->doi]);
        $this->assertFalse($submission->refresh()->getAttribute(MatchReferences::FIELD));
        $run();
        Http::assertSentCount(2);

        // The other one has its DOI in the text.
        $page = $this->visit("/physics/article/view/$submission->id")->assertOk()->assertSee('https://doi.org/10.5555/atoms');
        $this->assertSame(1, substr_count($page->content(), 'href="https://doi.org/10.5555/radium"'));
    }

    public function test_readers_see_what_cites_an_article(): void
    {
        $this->configure(['cited_by' => true]);
        $submission = $this->fullArticle();
        $address = "/physics/article/view/$submission->id";
        Http::fake(['https://doi.crossref.org/servlet/getForwardLinks*' => Http::response(<<<'XML'
            <crossref_result xmlns="http://www.crossref.org/qrschema/2.0"><query_result><body>
                <forward_link doi="10.1234/article"><journal_cite><journal_title>Sea</journal_title><article_title>More &lt;salt&gt;</article_title>
                    <contributors><contributor sequence="additional"><given_name>Bo</given_name><surname>Second</surname></contributor><contributor first-author="true"><given_name>Al</given_name><surname>First</surname></contributor></contributors>
                    <volume>4</volume><issue>2</issue><first_page>17</first_page><year>2025</year><doi>10.5555/more</doi></journal_cite></forward_link>
                <forward_link doi="10.1234/article"><journal_cite><article_title>More</article_title><doi>10.5555/MORE</doi></journal_cite></forward_link>
                <forward_link doi="10.1234/article"><book_cite><volume_title>All about salt</volume_title><year>2024</year></book_cite></forward_link>
            </body></query_result></crossref_result>
            XML)]);

        // Nobody waits for Crossref.
        Queue::fake();
        $this->visit($address)->assertOk()->assertDontSee('Cited by');
        $this->visit($address)->assertOk();
        Queue::assertPushed(FindCitingArticles::class, 1);
        Http::assertNothingSent();

        new FindCitingArticles($submission)->handle();
        $this->visit($address)->assertOk()->assertSee('Cited by')->assertSee('<strong>2</strong>', false)->assertSee('More &lt;salt&gt;', false)
            ->assertSee('First Al, Second Bo')->assertSee('Sea. 2025. vol 4(2), p17')->assertSee('https://doi.org/10.5555/more')->assertSee('All about salt');
        Queue::assertPushed(FindCitingArticles::class, 1);

        // The default theme has the number beside the article, below its citation, and the list in a window.
        $this->journal->update(['theme_plugin_path' => 'default']);
        $this->visit($address)->assertOk()->assertSeeInOrder(['class="entry_details"', 'id="citationOutput"', '<strong>2</strong>', 'data-opens="citing-articles"', '<dialog id="citing-articles"', 'More &lt;salt&gt;', 'doi.org/10.5555/more'], false);

        // The list stays while a new one is on its way.
        $this->travel(2)->days();
        $this->visit($address)->assertOk()->assertSee('All about salt');
        Queue::assertPushed(FindCitingArticles::class, 2);
    }

    public function test_the_password_does_not_get_into_the_log(): void
    {
        $submission = $this->fullArticle();
        Http::fake(fn (Request $request) => throw new ConnectionException("cURL error 28 for {$request->url()}"));

        try {
            new FindCitingArticles($submission)->handle();
            $this->fail('Crossref answered.');
        } catch (CrossrefUnavailable $exception) {
            $this->assertStringNotContainsString('hush', (string) $exception);
        }

        $this->assertNull(Cache::get("crossref:cited-by:$submission->id"));
    }

    public function test_the_crossmark_button(): void
    {
        $this->choose(['highlight_article_metadata' => ['crossrefplugin::metadata-blocks.crossmark']]);
        $submission = $this->fullArticle();
        $address = "/physics/article/view/$submission->id";

        $this->visit($address)->assertOk()->assertDontSee('data-target="crossmark"', false);
        $this->configure(['crossmark' => true, 'update_policy_doi' => '10.1234/policy']);
        $this->visit($address)->assertOk()->assertSee('data-target="crossmark"', false)->assertSee('crossmark-cdn.crossref.org/widget/v2.0/widget.js')
            ->assertSee('<meta name="DC.Identifier.DOI"  content="10.1234/article"', false);
    }

    public function test_managers_are_warned_before_they_publish(): void
    {
        $publication = $this->fullArticle()->publications()->sole();
        $this->journal->forceFill(['doi_creation_time' => 'copyEditCreationTime'])->save();
        $publication->forceFill(['doi_id' => null, 'journal_primary_locale' => null])->save();
        $warnings = fn () => app(CurrentContext::class)->run($this->journal, fn () => app(PublishingCheck::class)->check($publication->fresh(), $this->manager)['warnings']->all());

        $this->assertSame(['doi'], array_keys($warnings()));
        // Then nothing can be sent. That is the time to tell it.
        $this->journal->forceFill(['publisher_institution' => null, 'online_issn' => null, 'print_issn' => null])->save();
        $this->assertSame(['publisherInstitution', 'onlineIssn', 'doi'], array_keys($warnings()));
        $this->journal->forceFill(['registration_agency' => null])->save();
        $this->assertStringNotContainsString('is not associated with a DOI', json_encode($warnings()));
    }

    /** @param array<string, mixed> $settings */
    private function configure(array $settings): void
    {
        app(PluginManager::class)->settings('crossref', $this->journal)->update($settings);
    }

    private function deposit(Submission $submission): void
    {
        $this->actingAs($this->manager)->postJson("$this->url/dois/deposit", ['submissionIds' => [$submission->id]])->assertSuccessful();
    }

    /** @return array<string, mixed> what the page of the DOIs knows about that of the article */
    private function entry(Submission $submission): array
    {
        $versions = $this->actingAs($this->manager)->getJson("$this->url/dois/submissions")->assertOk()->json('data.0.versions');

        return $versions[0]['dois'][0];
    }

    /** @param string $which the end of the name of the file if there are several in an archive */
    private function export(Submission $submission, string $which = ''): string
    {
        $response = $this->actingAs($this->manager)->post("$this->url/dois/export", ['submissionIds' => [$submission->id]])->assertOk();
        $content = $response->getContent();

        if (! str_starts_with($content, 'PK')) {
            return $content;
        }

        file_put_contents($path = tempnam(sys_get_temp_dir(), 'crossref'), $content);
        $archive = new \ZipArchive;
        $archive->open($path);

        for ($i = 0; $i < $archive->numFiles; $i++) {
            if (str_ends_with((string) $archive->getNameIndex($i), "$which.xml")) {
                return (string) $archive->getFromIndex($i);
            }
        }

        $this->fail("There is no $which in the archive.");
    }

    /** @param array<string, mixed> $attributes */
    private function secondVersion(Submission $submission, array $attributes): Publication
    {
        $version = $submission->publications()->sole()->replicate();
        $version->forceFill(['date_published' => '2025-03-20', 'update_type' => UpdateType::Correction, ...$attributes])->save();
        $submission->forceFill(['current_publication_id' => $version->id])->save();

        return $version;
    }

    private function review(Submission $submission, Publication $publication): ReviewAssignment
    {
        $publication->forceFill(['version_stage' => VersionStage::UnderReview])->save();

        return ReviewAssignment::factory()->create([
            'review_round_id' => ReviewRound::factory()->create(['submission_id' => $submission->id, 'publication_id' => $publication->id])->id,
            'reviewer_id' => User::factory()->create(['given_name' => ['en' => 'Rita'], 'family_name' => ['en' => 'Viewer'], 'affiliation' => ['en' => 'Lab']])->id,
            'review_method' => ReviewMethod::Open, 'date_confirmed' => '2025-02-01', 'date_completed' => '2025-02-02', 'date_considered' => '2025-02-03',
            'considered' => 2, 'is_review_publicly_visible' => 1, 'competing_interests' => '<p>None.</p>', 'doi_id' => $this->doi('review')->id,
            'reviewer_recommendation_id' => ReviewerRecommendation::factory()->for($this->journal)->create(['type' => RecommendationType::Approved])->id,
        ]);
    }

    private function answer(int $failures = 0, int $warnings = 0, string $message = 'Successfully added', bool $references = false): string
    {
        return '<?xml version="1.0"?><doi_batch_diagnostic status="completed" sp="ds5"><submission_id>777</submission_id><batch_id>x</batch_id>'
            .'<record_diagnostic status="'.($failures ? 'Failure' : 'Success')."\"><doi>10.1234/article</doi><msg>$message</msg>"
            .($references ? '<citations_diagnostic deferred="1234"/>' : '').'</record_diagnostic>'
            ."<batch_data><record_count>1</record_count><success_count>1</success_count><warning_count>$warnings</warning_count><failure_count>$failures</failure_count></batch_data></doi_batch_diagnostic>";
    }

    private function part(Request $request, string $name): string
    {
        return (string) (array_find($request->data(), fn (array $part) => $part['name'] === $name)['contents'] ?? '');
    }

    /** @return list<string> */
    private function values(string $xml, string $path): array
    {
        $document = XmlDocument::parse($xml) ?? $this->fail('It is no XML.');
        $document->registerNamespace('c', 'http://www.crossref.org/schema/5.5.0');
        $document->registerNamespace('rel', 'http://www.crossref.org/relations.xsd');

        return array_map(fn (\DOMNode $node) => trim((string) $node->textContent), iterator_to_array($document->query($path), false));
    }

    /** Ids and times are "#" in the file. */
    private function assertXmlIs(string $file, string $xml): void
    {
        $this->assertInstanceOf(DOMXPath::class, XmlDocument::parse($xml));
        $xml = preg_replace(
            ['~<doi_batch_id>[^<]+~', '~<timestamp>\d{17}~', '~(view/|download/|version/|reviewId=|key=")\d+~', '~(download/#/|<running_number>)\d+~'],
            ['<doi_batch_id>#', '<timestamp>#', '$1#', '$1#'],
            $xml,
        );

        if (getenv('UPDATE_FILES')) {
            file_put_contents(__DIR__."/$file", $xml);
        }

        $this->assertSame(file_get_contents(__DIR__."/$file"), $xml);
    }
}
