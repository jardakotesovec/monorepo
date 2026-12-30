<?php

namespace Tests\Feature\Site;

use App\Events\ContentViewed;
use Illuminate\Support\Facades\Event;
use Pkp\Core\Enums\CreditDegree;
use Pkp\Core\Enums\DataIdentifierType;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\UpdateType;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Models\Affiliation;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Citation;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\CreditRole;
use Pkp\Core\Models\DataCitation;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Funder;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewComment;
use Pkp\Core\Models\ReviewerRecommendation;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\ReviewRoundAuthorResponse;
use Pkp\Core\Models\SubmissionMetric;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserComment;
use Pkp\Galleys\Galley;

final class ArticlePageTest extends PageTestCase
{
    public function test_an_article_has_a_page(): void
    {
        Event::fake([ContentViewed::class]);
        $article = $this->article([
            'title' => ['en' => 'On <i>Quarks</i>'], 'subtitle' => ['en' => 'A Report'], 'abstract' => ['en' => '<p>They are <em>small</em>.</p>'],
            'plain_language_summary' => ['en' => '<p>Tiny things.</p>'], 'issue_id' => $this->issue()->id, 'pages' => '12-19',
        ]);
        Citation::factory()->for($article)->create(['raw_citation' => 'Bohr, N. (https://example.org/atoms).']);
        Citation::factory()->for($article)->create(['raw_citation' => 'Tides. Available at <https://example.org/tides>', 'seq' => 9]);
        Galley::factory()->for($article)->create(['label' => 'PDF']);

        $this->visit("/physics/article/view/$article->submission_id")->assertOk()
            ->assertSee('On <i>Quarks</i>: A Report</h1>', false)
            ->assertSee('<p>They are <em>small</em>.</p>', false)
            ->assertSee('<p>Tiny things.</p>', false)
            ->assertSee('(<a href="https://example.org/atoms" target="_blank">https://example.org/atoms</a>).', false)
            ->assertSee('Available at &lt;<a href="https://example.org/tides" target="_blank">https://example.org/tides</a>&gt;', false)
            ->assertSee('content="Tides. Available at &lt;https://example.org/tides&gt;"', false)
            ->assertSee("http://localhost/physics/en/article/view/$article->submission_id/")
            ->assertSee('12-19')
            ->assertDontSee('noindex');
        Event::assertDispatched(ContentViewed::class, 1);
    }

    public function test_the_data_of_an_article_is_below_its_references(): void
    {
        $article = $this->article();
        $data = ['authors' => [['givenName' => 'Niels', 'familyName' => 'Bohr <b>']], 'year' => 2020, 'title' => 'Atoms & more', 'repository' => 'Zenodo'];
        DataCitation::factory()->for($article)->create([...$data, 'identifier' => '10.5555/data', 'identifier_type' => DataIdentifierType::Doi]);
        DataCitation::factory()->for($article)->create(['title' => 'Genes', 'authors' => [], 'year' => null, 'repository' => null,
            'identifier' => 'AB1', 'identifier_type' => DataIdentifierType::Accession, 'url' => null]);

        $this->visit("/physics/article/view/$article->submission_id")->assertOk()
            ->assertSeeText('Data Citations')
            ->assertSee('<p>Bohr &lt;b&gt;, Niels. (2020). Atoms &amp; more. Zenodo. <a href="https://doi.org/10.5555/data" target="_blank">https://doi.org/10.5555/data</a></p>', false)
            ->assertSee('<p>Genes. Accession AB1</p>', false);
    }

    public function test_a_full_text_in_another_language_says_so(): void
    {
        $article = $this->article();
        Galley::factory()->for($article)->create(['label' => 'PDF', 'locale' => 'en']);
        Galley::factory()->for($article)->create(['label' => 'HTML', 'locale' => 'fr_CA']);
        $label = fn (string $label) => '~<span class="galley-link-name">\s*'.preg_quote($label).'\s*</span>~';

        $page = $this->visit("/physics/article/view/$article->submission_id")->assertOk()->content();
        $this->assertMatchesRegularExpression($label('PDF'), $page);
        $this->assertMatchesRegularExpression($label('HTML (French (Canada))'), $page);
        $page = $this->visit("/physics/fr_CA/article/view/$article->submission_id")->assertOk()->content();
        $this->assertMatchesRegularExpression($label('PDF (anglais)'), $page);
        $this->assertMatchesRegularExpression($label('HTML'), $page);
    }

    public function test_an_article_without_a_cover_shows_that_of_its_issue(): void
    {
        $issue = $this->issue(['cover_image' => ['en' => 'issue.png']]);
        $article = $this->article(['issue_id' => $issue->id]);
        $this->choose(['highlight_article_metadata' => ['metadata-blocks.cover-image']]);
        $url = "/physics/article/view/$article->submission_id";

        $this->visit($url)->assertOk()->assertSee("<a class=\"metadata-cover-link\" href=\"{$issue->url()}\"", false)->assertSee('issue.png');
        $article->update(['cover_image' => ['en' => ['uploadName' => 'article.png', 'altText' => 'An atom']]]);
        $this->visit($url)->assertOk()->assertSee('article.png')->assertDontSee('metadata-cover-link');
    }

    public function test_search_engines_and_reference_managers_find_the_metadata(): void
    {
        $article = $this->article([
            'title' => ['en' => 'On <i>Quarks</i>', 'fr_CA' => 'Des quarks'], 'issue_id' => $this->issue()->id, 'pages' => '12-19', 'date_published' => '2025-03-04',
            'keywords' => ['en' => ['small things']], 'abstract' => ['en' => '<p>They are "small" &amp; fast (p&lt;0.01, a&lt;b).</p>'],
            'doi_id' => Doi::factory()->for($this->journal)->create(['doi' => '10.1234/q'])->id,
        ]);
        Contributor::factory()->for($article)->create(['given_name' => ['en' => 'Lise'], 'family_name' => ['en' => 'Meitner']]);
        $galley = Galley::factory()->for($article)->create();

        $page = $this->visit("/physics/article/view/$article->submission_id")->assertOk();

        foreach ([
            'citation_title' => 'On Quarks', 'citation_author' => 'Lise Meitner', 'citation_date' => '2025/03/04', 'citation_volume' => '3', 'citation_issue' => '2',
            'citation_firstpage' => '12', 'citation_lastpage' => '19', 'citation_doi' => '10.1234/q', 'citation_journal_title' => 'Physics Today',
            'citation_abstract_html_url' => "http://localhost/physics/article/view/$article->submission_id",
            'citation_pdf_url' => "http://localhost/physics/article/download/$article->submission_id/$galley->id",
            'DC.Title' => 'On Quarks', 'DC.Creator.PersonalName' => 'Lise Meitner', 'DC.Identifier.DOI' => '10.1234/q',
            'citation_abstract' => e('They are "small" & fast (p<0.01, a<b).'), 'DC.Description' => e('They are "small" & fast (p<0.01, a<b).'),
            'DC.Source.URI' => 'http://localhost/physics',
        ] as $name => $content) {
            $this->assertMatchesRegularExpression("~<meta name=\"$name\"[^>]* content=\"".preg_quote($content).'"~', $page->getContent());
        }
    }

    public function test_an_article_has_one_address(): void
    {
        $article = $this->article(['url_path' => 'quarks']);
        $id = $article->submission_id;

        $this->visit('/physics/article/view/quarks')->assertOk()->assertSee('<link rel="canonical" href="http://localhost/physics/en/article/view/quarks">', false);
        $this->visit("/physics/article/view/$id?section=metrics")->assertRedirect('http://localhost/physics/en/article/view/quarks?section=metrics');
        $this->visit("/physics/article/view/quarks/version/$article->id")->assertRedirect("http://localhost/physics/en/article/view/$id/version/$article->id");
        $this->visit('/physics/article/view/nothing')->assertNotFound();
        $this->visit('/physics/article/view/99999999999999999999')->assertNotFound();
        $this->visit("/physics/article/view/$id/version/99999999999999999999")->assertNotFound();
        $this->visit("/index/article/view/$id")->assertNotFound();
    }

    public function test_an_unpublished_article_shows_only_to_those_who_work_on_it(): void
    {
        $article = $this->article(['status' => PublicationStatus::Scheduled, 'title' => ['en' => 'A secret']]);
        $url = "/physics/article/view/$article->submission_id";
        $author = User::factory()->create();
        $this->assign($author, $article->submission, Role::Author);

        $this->visit($url)->assertNotFound()->assertDontSee('A secret');
        $this->visit($url, $this->userWithRole(Role::Reader, $this->journal))->assertNotFound();
        $this->visit($url, $author)->assertOk()->assertSee('A secret')->assertSee("dashboard/mySubmissions?workflowSubmissionId&#61;$article->submission_id\"", false);

        foreach ([Role::SectionEditor, Role::Assistant, Role::SubscriptionManager] as $role) {
            $this->visit($url, $this->userWithRole($role, $this->journal))->assertOk()->assertSee('A secret')
                ->assertSee('This is a preview')->assertDontSee('View submission');
        }

        $reviewer = $this->userWithRole(Role::SectionEditor, $this->journal);
        $this->giveRole($reviewer, Role::Reviewer, $this->journal);
        ReviewAssignment::factory()->create(['submission_id' => $article->submission_id, 'reviewer_id' => $reviewer->user_id, 'review_method' => ReviewMethod::DoubleAnonymous, 'date_confirmed' => now()]);
        $this->visit($url, $reviewer)->assertNotFound();

        $this->visit($url, $this->userWithRole(Role::Manager, $this->journal))->assertOk()
            ->assertSee('View submission')
            ->assertSee('<meta name="robots" content="noindex">', false)
            ->assertDontSee('citation_title');
    }

    public function test_older_versions_stay_and_lead_to_the_current_one(): void
    {
        $old = $this->article(['title' => ['en' => 'First thoughts'], 'version_stage' => VersionStage::VersionOfRecord, 'version_major' => 1, 'version_minor' => 0]);
        $new = $this->versionOf($old, ['title' => ['en' => 'Second thoughts'], 'summary_of_changes' => ['en' => '<p>More thoughts</p>']]);
        $id = $old->submission_id;

        $this->visit("/physics/article/view/$id")->assertOk()->assertSee('Second thoughts')->assertSee('More thoughts')->assertDontSee('First thoughts')
            ->assertSee("http://localhost/physics/en/article/view/$id/version/$old->id")
            ->assertSee('metadata-version-date');
        $this->visit("/physics/article/view/$id/version/$old->id")->assertOk()
            ->assertSee('First thoughts</h1>', false)
            ->assertSee('This is an outdated version')
            ->assertSee("<link rel=\"canonical\" href=\"http://localhost/physics/en/article/view/$id\">", false)
            ->assertDontSee('citation_title');

        $other = $this->article();
        $this->visit("/physics/article/view/$id/version/$other->id")->assertNotFound();
        $new->update(['status' => PublicationStatus::Queued]);
        $old->submission->update(['current_publication_id' => $old->id]);
        $this->visit("/physics/article/view/$id/version/$new->id")->assertNotFound();
        $this->visit("/physics/article/view/$id/version/$old->id")->assertOk()->assertDontSee('This is an outdated version')->assertDontSee('Second thoughts');
    }

    public function test_readers_are_told_why_there_is_a_new_version(): void
    {
        $article = $this->article(['summary_of_changes' => ['en' => '<p>Better pictures</p>']]);
        $url = "/physics/article/view/$article->submission_id";
        $this->visit($url)->assertOk()->assertSee('Better pictures')->assertSee('Amendment Notice</h3>', false);

        $article->update(['update_type' => UpdateType::Retraction, 'summary_of_changes' => null]);
        $this->visit($url)->assertOk()->assertSee('Amendment Notice: Retraction</h3>', false);
    }

    public function test_tabs_have_addresses(): void
    {
        $url = "/physics/article/view/{$this->article()->submission_id}";
        $isOpen = fn (string $tab) => "<h2 class=\"article-tabs-title\" id=\"$tab\"";

        foreach (['' => 'article', '?section=metadata' => 'metadata', '?tab=metrics' => 'metrics', '?section=nonsense' => 'article', '?section[]=metrics' => 'article', '?section=comments' => 'article'] as $query => $tab) {
            $this->visit($url.$query)->assertOk()
                ->assertSee("data-panel=\"$tab\" aria-labelledby=\"$tab\" >", false)
                ->assertSee($isOpen($tab), false);
        }
    }

    public function test_authors_have_details(): void
    {
        $article = $this->article();
        $author = Contributor::factory()->for($article)->create(['given_name' => ['en' => 'Lise'], 'family_name' => ['en' => 'Meitner'], 'biography' => ['en' => '<p>Born in Vienna</p>'], 'orcid' => 'https://orcid.org/0000-0002-1825-0097']);
        Affiliation::factory()->create(['author_id' => $author->id, 'name' => ['en' => 'A university']]);
        $author->creditRoles()->attach(CreditRole::query()->first() ?? CreditRole::factory()->create(), ['credit_degree' => CreditDegree::Lead]);

        $this->visit("/physics/article/view/$article->submission_id")->assertOk()
            ->assertSee('Born in Vienna')->assertSee('A university')->assertSee('(Lead)')->assertSee('https://orcid.org/0000-0002-1825-0097');
    }

    public function test_the_theme_chooses_blocks_and_ways_to_share(): void
    {
        $article = $this->article(['pages' => '7', 'title' => ['en' => 'A & B']]);
        Funder::factory()->for($article->submission)->create(['name' => ['en' => 'The Fund']]);
        $article->categories()->attach(Category::factory()->create(['context_id' => $this->journal->id, 'title' => ['en' => 'Atoms']]));
        $url = "/physics/article/view/$article->submission_id";

        $this->choose(['highlight_article_metadata' => ['metadata-blocks.funders'], 'sidebar_article_metadata' => [], 'share_options' => ['email', 'copy']]);
        $this->visit($url)->assertOk()->assertSee('article-highlighted-metadata')->assertSee('The Fund')->assertSee('Atoms')
            ->assertSee('mailto:?subject=A%20%26%20B&amp;body=http%3A%2F%2Flocalhost', false)
            ->assertDontSee('facebook.com');
        $this->choose(['highlight_article_metadata' => [], 'share_options' => []]);
        $this->visit($url)->assertOk()->assertDontSee('article-highlighted-metadata')->assertDontSee('article-sidebar-share');
    }

    public function test_downloads_show_as_a_chart_and_a_table(): void
    {
        $article = $this->article(['date_published' => now()->subMonths(2)]);
        $url = "/physics/article/view/$article->submission_id?section=metrics";
        $this->visit($url)->assertOk()->assertSee(__('plugins.themes.eidos.article.noDownloads'))->assertDontSee('usage-chart');

        SubmissionMetric::factory()->ofFile()->for($article->submission)->create(['date' => now()->subMonth()->startOfMonth(), 'metric' => 1234]);
        SubmissionMetric::factory()->for($article->submission)->create(['date' => now()->startOfMonth(), 'metric' => 55]);
        // While the article was online elsewhere
        SubmissionMetric::factory()->for($article->submission)->create(['date' => now()->subMonths(5), 'metric' => 7]);
        cache()->flush();
        $this->visit($url)->assertOk()
            ->assertSee('<td>1,234</td>', false)
            ->assertSee('<td>0</td>', false)
            ->assertSee('<strong>55</strong> views and <strong>1,234</strong> downloads', false);

        $this->choose(['usage_statistics' => 'none']);
        $this->visit($url)->assertOk()->assertDontSee('data-tab="metrics"', false)->assertDontSee('1,234');
    }

    public function test_public_reviews_name_only_those_who_reviewed_openly(): void
    {
        $this->journal->update(['default_review_public_visibility' => true]);
        $article = $this->article(['version_stage' => VersionStage::VersionOfRecord, 'version_major' => 1, 'version_minor' => 0]);
        $url = "/physics/article/view/$article->submission_id?section=peer-review";
        $this->visit($url)->assertOk()->assertDontSee('data-tab="peer-review"', false)->assertDontSee(__('manager.reviewerRecommendations'));

        $round = ReviewRound::factory()->create(['submission_id' => $article->submission_id, 'publication_id' => $article->id]);
        $this->visit($url)->assertOk()->assertSee(__('openReview.dataNotAvailable'))->assertSee(__('openReview.peerReviewNotComplete'))
            ->assertSee('>peer review record</a>', false);
        $this->review($round, 'Openly', ReviewMethod::Open, ['is_review_publicly_visible' => true]);
        $hidden = $this->review($round, 'Nameless', ReviewMethod::DoubleAnonymous, ['is_review_publicly_visible' => true, 'competing_interests' => 'My cousin wrote it', 'competing_interests_declared' => true]);
        $private = $this->review($round, 'Private', ReviewMethod::Open, ['is_review_publicly_visible' => false]);
        ReviewComment::factory()->create(['assoc_id' => $hidden->id, 'comments' => '<p>For the editor only</p>', 'viewable' => false]);
        $response = ReviewRoundAuthorResponse::factory()->create(['review_round_id' => $round->id, 'text' => ['en' => '<p>We are grateful</p>'], 'date_confirmed' => null]);

        foreach (['', '&reviews=reviewer'] as $sorted) {
            $this->visit($url.$sorted)->assertOk()
                ->assertSee('Openly')->assertSee('Says Openly')->assertSee('Says Nameless')
                ->assertDontSee('Reviewer Nameless')->assertDontSee('Private')->assertDontSee('My cousin')->assertDontSee('For the editor only')->assertDontSee('We are grateful');
        }

        $response->update(['date_confirmed' => now()]);
        // It answers the review that nobody may read, too.
        $this->visit($url)->assertDontSee('We are grateful');
        $private->update(['cancelled' => true]);
        $this->visit($url)->assertSee('We are grateful');

        $answer = $this->getJson("/api/v2/journals/physics/publicReviews/$article->submission_id")->assertOk()
            ->assertJsonPath('data.rounds.0.reviews.0.reviewer.name', 'Reviewer Openly')
            ->assertJsonPath('data.rounds.0.reviews.0.comments', ['<p>Says Openly</p>'])
            ->assertJsonPath('data.rounds.0.reviews.1.reviewer', null)
            ->assertJsonPath('data.rounds.0.authorResponse.text', '<p>We are grateful</p>');
        $this->assertDoesNotMatchRegularExpression('/Reviewer Nameless|Private|My cousin|For the editor only/', $answer->content());
        // What the journal does by default is for new reviews. The editors decide about each.
        $this->journal->update(['default_review_public_visibility' => false]);
        $this->visit($url)->assertOk()->assertSee('Says Openly')->assertDontSee('Private');
        ReviewAssignment::query()->update(['is_review_publicly_visible' => false]);
        $this->visit($url)->assertOk()->assertDontSee('Says Openly')->assertDontSee('data-tab="peer-review"', false);
    }

    public function test_a_journal_that_publishes_elsewhere_shows_none(): void
    {
        $article = $this->article();
        $this->journal->update(['publishing_mode' => PublishingMode::None]);

        $this->visit("/physics/article/view/$article->submission_id")->assertForbidden();
        $this->getJson("/api/v2/journals/physics/publicReviews/$article->submission_id")->assertForbidden();
    }

    public function test_the_reviews_of_an_article_that_is_not_published_are_not_public(): void
    {
        $article = $this->article(['status' => PublicationStatus::Queued]);

        $this->getJson("/api/v2/journals/physics/publicReviews/$article->submission_id")->assertNotFound();
    }

    public function test_the_number_of_queries_does_not_grow(): void
    {
        $this->journal->update(['enable_public_comments' => true, 'default_review_public_visibility' => true]);
        $article = $this->article(['issue_id' => $this->issue()->id, 'version_stage' => VersionStage::VersionOfRecord, 'version_major' => 1, 'version_minor' => 0]);
        $url = "/physics/article/view/$article->submission_id";
        $fill = function () use ($article) {
            $author = Contributor::factory()->for($article)->create();
            Affiliation::factory()->create(['author_id' => $author->id]);
            Citation::factory()->for($article)->create();
            Galley::factory()->for($article)->create();
            Funder::factory()->for($article->submission)->create();
            UserComment::factory()->approved()->create(['publication_id' => $article->id]);
            $round = ReviewRound::factory()->create(['submission_id' => $article->submission_id, 'publication_id' => $article->id, 'round' => ReviewRound::query()->count() + 1]);
            $this->review($round, 'Somebody', ReviewMethod::Open, ['is_review_publicly_visible' => true]);
        };

        $fill();
        $this->visit($url);
        $few = $this->queriesFor($url);
        array_map($fill, range(1, 3));

        $this->assertSame($few, $this->queriesFor($url));
        $this->assertLessThan(75, $few);
    }

    /** @param array<string, mixed> $attributes */
    private function versionOf(Publication $first, array $attributes): Publication
    {
        $version = Publication::factory()->create([
            'submission_id' => $first->submission_id, 'section_id' => $first->section_id, 'source_publication_id' => $first->id, 'status' => PublicationStatus::Published,
            'date_published' => now(), 'version_stage' => VersionStage::VersionOfRecord, 'version_major' => 1, 'version_minor' => 1, ...$attributes,
        ]);
        $first->submission->update(['current_publication_id' => $version->id]);

        return $version;
    }

    /** @param array<string, mixed> $attributes */
    private function review(ReviewRound $round, string $name, ReviewMethod $method, array $attributes): ReviewAssignment
    {
        $review = ReviewAssignment::factory()->create([
            'review_round_id' => $round->id,
            'reviewer_id' => User::factory()->create(['given_name' => ['en' => 'Reviewer'], 'family_name' => ['en' => $name], 'preferred_public_name' => ['en' => "Reviewer $name"]])->id,
            'review_method' => $method, 'date_confirmed' => now()->subWeek(), 'date_completed' => now(), 'date_considered' => now(), 'considered' => 4, 'step' => 4,
            'reviewer_recommendation_id' => ReviewerRecommendation::factory()->create(['context_id' => $this->journal->id])->id,
            ...$attributes,
        ]);
        ReviewComment::factory()->create(['assoc_id' => $review->id, 'comments' => "<p>Says $name</p>"]);

        return $review;
    }
}
