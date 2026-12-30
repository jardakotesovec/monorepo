<?php

namespace Tests\Feature\Plugins;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Pkp\Core\Enums\MetadataRequirement;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Funder;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Section;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Plugins\PluginSettings;
use PublicationFacts\JournalFacts;
use PublicationFacts\Refresh;
use Tests\Feature\Site\PageTestCase;

final class PublicationFactsTest extends PageTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->journal->update([
            'online_issn' => '2049-3630', 'publisher_institution' => 'Press & Co', 'publisher_url' => 'https://press.example.org',
            'funders' => MetadataRequirement::Requested, 'data_availability' => MetadataRequirement::Off, 'require_author_competing_interests' => true,
        ]);
        $this->settings()->setEnabled(true);
    }

    public function test_readers_get_the_label_with_the_settings_of_3_6(): void
    {
        foreach ([
            'includeMedline' => '1', 'includeDoaj' => '1', 'includeLatindex' => '0', 'includeScholar' => '1', 'scopusUrl' => 'https://www.scopus.com/sourceid/1', 'wosUrl' => '',
            'academicSociety' => 'Society of Salt', 'academicSocietyUrl' => 'https://salt.example.org', 'dateStart' => '2025-01-01',
        ] as $name => $value) {
            DB::table('plugin_settings')->insert(['plugin_name' => 'pflplugin', 'context_id' => $this->journal->id, 'setting_name' => $name, 'setting_value' => $value]);
        }
        cache()->flush();
        $article = $this->reviewed('2025-02-01', '2025-03-03', reviews: 2);
        $page = $this->visit("/physics/article/view/$article->submission_id")->assertOk();
        $page->assertSeeTextInOrder([
            'Publication Facts', 'Peer reviewers', '2', '—', 'Data availability', 'N/A', 'External funding', 'No', 'Competing interests', 'No',
            'Articles accepted', '100%', 'Days to publication', '30', 'Indexed in', 'DOAJ', 'M', 'GS', 'S', 'Society', 'Society of Salt', 'Publisher', 'Press & Co',
        ])->assertSee('https://doaj.org/toc/2049-3630')->assertDontSee('latindex.org')
            ->assertSee('<a href="http://localhost/physics/en/about/editorialMasthead">list</a>', false);

        // What the journal got before it worked with this software has no label.
        $article->submission->update(['date_submitted' => '2024-12-31']);
        $this->visit("/physics/article/view/$article->submission_id")->assertOk()->assertDontSee('Publication Facts');
    }

    public function test_statements_can_be_read(): void
    {
        $article = $this->reviewed('2025-02-01', '2025-03-03');
        Contributor::factory()->for($article)->create(['given_name' => ['en' => 'Ana'], 'family_name' => ['en' => 'Silva'], 'competing_interests' => ['en' => '<p>Owns a salt mine.<script>alert(1)</script></p>']]);
        Funder::factory()->for($article->submission)->create();

        $this->visit("/physics/article/view/$article->submission_id")
            ->assertSeeInOrder(['id="competing-interests"', 'Ana Silva', 'Owns a salt mine.'], false)->assertDontSee('alert(1)')
            ->assertSee("/physics/en/article/view/$article->submission_id#competing-interests")
            ->assertSeeTextInOrder(['External funding', 'Yes', 'Competing interests', 'Yes']);
    }

    public function test_sections_without_peer_review_have_no_label(): void
    {
        $article = $this->article(['section_id' => Section::factory()->for($this->journal)->create(['meta_reviewed' => false])->id]);

        $this->visit("/physics/article/view/$article->submission_id")->assertOk()->assertDontSee('Publication Facts');
    }

    public function test_the_numbers_of_the_journal(): void
    {
        $first = $this->reviewed('2025-02-01 23:00', '2025-02-11', reviews: 3);
        $second = $this->reviewed('2025-02-01', '2025-02-21', reviews: 1);
        // Two authors and two funders, but one article each.
        Contributor::factory()->count(2)->for($first)->create(['competing_interests' => ['en' => '<p>Yes.</p>']]);
        Contributor::factory()->for($second)->create(['competing_interests' => null]);
        Funder::factory()->count(2)->for($second->submission)->create();
        $this->reviewed('2025-02-01', null)->submission->update(['status' => SubmissionStatus::Declined]);
        $this->reviewed('2025-02-01', null)->submission->update(['status' => SubmissionStatus::Queued, 'submission_progress' => 'details']);
        $this->reviewed('2024-02-01', '2024-02-02');

        $facts = new JournalFacts($this->journal, now()->toImmutable()->setDate(2025, 1, 1));
        $this->assertSame([3, 2, 66, 2.0, 15, 1, 1], [
            $facts->submitted(), $facts->published(), $facts->acceptance(), $facts->reviewers(), $facts->daysToPublication(), $facts->withCompetingInterests(), $facts->withFunders(),
        ]);
        $this->assertSame([4, 3], [new JournalFacts($this->journal, null)->submitted(), new JournalFacts($this->journal, null)->published()]);
        $this->assertSame([0, 0.0, null], [
            ($nothing = new JournalFacts($this->journal, now()->toImmutable()->addYear()))->acceptance(), $nothing->reviewers(), $nothing->daysToPublication(),
        ]);
    }

    public function test_the_indexes_and_the_other_journals_are_asked_in_the_queue(): void
    {
        $article = $this->reviewed('2025-02-01', '2025-03-03');
        Http::fake([
            'doaj.org/*' => Http::response(['total' => 1]),
            'www.ncbi.nlm.nih.gov/*' => Http::response('<pre>&lt;NLMCatalogRecordSet/&gt;</pre>'),
            'latindex.org/*' => Http::response('down', 503),
            'pkp.sfu.ca/*' => Http::response([
                'pflReviewerCountClass' => 2.4, 'pflDataAvailabilityPercentClass' => 'N/A', 'pflNumHaveFundersClass' => 41, 'pflCompetingInterestsPercentClass' => '12',
                'pflNumAcceptedClass' => 35, 'pflDaysToPublicationClass' => 240, 'more' => '<b>',
            ]),
        ]);
        $url = '/api/v2/journals/physics/plugins/publication-facts-label/settings';
        $this->actingAs($this->userWithRole(Role::Manager, $this->journal))
            ->patchJson($url, ['includeDoaj' => true, 'includeMedline' => true, 'includeLatindex' => true])->assertOk();

        Http::assertSent(fn (Request $request) => $request->url() === 'https://doaj.org/api/search/journals/issn%3A2049-3630');
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '&journalUrl=http%3A%2F%2Flocalhost%2Fphysics%2Findex&')
            && str_contains($request->url(), 'pflNumAcceptedClass=1&pflReviewerCountClass=1&') && str_ends_with($request->url(), '&reviewableSubmissionsCount=1&issn=2049-3630'));

        $settings = $this->getJson($url)->assertOk();
        $settings->assertJsonMissingPath('data.values.missingIndexes')->assertJsonMissingPath('data.values.otherJournals');
        $this->assertStringContainsString('The journal\'s indexing in MEDLINE could not be verified.', $settings->json('data.values.lastCheck'));
        $this->assertStringContainsString('Latindex did not answer.', $settings->json('data.values.lastCheck'));

        // Latindex may know it. MEDLINE does not, so it is not named.
        $this->visit("/physics/article/view/$article->submission_id")
            ->assertSeeTextInOrder(['Peer reviewers', '2.4', 'External funding', '41%', 'Competing interests', '12%', 'Articles accepted', '35%', 'Days to publication', '240', 'DOAJ', 'L'])
            ->assertDontSee('nlmcatalog')->assertDontSee('<b>');
    }

    public function test_old_numbers_stay_while_nobody_answers(): void
    {
        $this->settings()->update(['include_doaj' => true, 'missing_indexes' => ['doaj'], 'other_journals' => ['days' => '240']]);
        Http::fake(['*' => Http::failedConnection()]);
        Refresh::dispatch($this->journal->id);

        $this->assertSame([['doaj'], ['days' => '240']], [$this->settings()->get('missing_indexes'), $this->settings()->get('other_journals')]);
        $this->assertStringContainsString('could not be fetched from PKP', $this->settings()->get('last_check'));
        Http::assertSentCount(2);
    }

    public function test_nothing_leaves_a_sandbox_and_pages_ask_nobody(): void
    {
        config(['pkp.sandbox' => true]);
        Http::fake();
        Refresh::dispatch($this->journal->id);
        Http::assertNothingSent();

        Queue::fake();
        $this->visit('/physics/article/view/'.$this->reviewed('2025-02-01', '2025-03-03')->submission_id)->assertOk();
        Queue::assertNothingPushed();
        Http::assertNothingSent();
    }

    public function test_addresses_are_those_of_the_indexes(): void
    {
        $url = '/api/v2/journals/physics/plugins/publication-facts-label/settings';
        Queue::fake();
        $this->actingAs($this->userWithRole(Role::Manager, $this->journal));

        $this->patchJson($url, ['wosUrl' => 'https://mjl.clarivate.com:/search-results?issn=2049-3630', 'scopusUrl' => 'https://www.scopus.com/sourceid/123'])->assertOk();
        Queue::assertPushed(Refresh::class);
        foreach (['wosUrl' => 'https://mjl.clarivate.com.example.org/', 'scopusUrl' => 'javascript:alert(1)', 'academicSocietyUrl' => 'javascript:alert(1)'] as $name => $address) {
            $this->patchJson($url, [$name => $address])->assertUnprocessable();
        }
    }

    private function reviewed(string $submitted, ?string $published, int $reviews = 1): Publication
    {
        $article = $this->article(['date_published' => $published]);
        $article->submission->update(['date_submitted' => $submitted, 'status' => SubmissionStatus::Published]);
        ReviewAssignment::factory()->count($reviews)->for($article->submission)->for(ReviewRound::factory()->for($article->submission))->create(['date_completed' => now()]);
        // Has not answered.
        ReviewAssignment::factory()->for($article->submission)->for(ReviewRound::query()->where('submission_id', $article->submission_id)->first())->create();

        return $article;
    }

    private function settings(): PluginSettings
    {
        return app(PluginManager::class)->settings('publication-facts-label', $this->journal);
    }
}
