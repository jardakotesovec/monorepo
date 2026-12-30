<?php

namespace Tests\Feature\Jats;

use App\Events\ContentViewed;
use App\Events\JatsComposing;
use App\Jats\JatsArticle;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Enums\CitationType;
use Pkp\Core\Enums\ContributorType;
use Pkp\Core\Enums\DataIdentifierType;
use Pkp\Core\Enums\DataRelationship;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Models\Affiliation;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Decision;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Funder;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\StoredFile;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Pkp\Core\Xml\XmlDocument;
use Pkp\Galleys\Galley;
use Tests\Feature\Site\PageTestCase;

/** The JATS XML that is made from what the journal knows about an article. */
final class JatsArticleTest extends PageTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        // The DTD wants an ISSN.
        $this->journal->update(['online_issn' => '2049-3630', 'publishing_mode' => PublishingMode::OpenAccess, 'country' => 'CZ', 'publisher_url' => 'https://press.example.org']);
    }

    public function test_has_all_metadata(): void
    {
        $article = $this->article([
            'title' => ['en' => '<i>Sphagnum</i> &amp; Water', 'fr_CA' => 'Le sel'], 'prefix' => ['en' => 'The'], 'subtitle' => ['en' => 'A H<sub>2</sub>O Study'],
            'abstract' => ['fr_CA' => '<p>Premier</p>', 'en' => '<p>First <b>bold</b> <a href="https://example.org/?a=1&amp;b=2">link</a></p><ul><li>One<ul><li>Inner</li></ul></li><li>Two</li></ul><p>x &lt;i&gt;</p>'],
            'plain_language_summary' => ['en' => '<p>Simple</p>'], 'funding_statement' => ['en' => '<p>Paid by <i>X</i></p>'],
            'summary_of_changes' => ['en' => '<p>Typos</p>'], 'data_availability' => ['en' => '<p>On request</p>'], 'keywords' => ['en' => [['name' => 'moss & peat']]],
            'copyright_holder' => ['en' => 'The Authors'], 'copyright_year' => 2025, 'license_url' => 'https://creativecommons.org/licenses/by/4.0',
            'issue_id' => $this->issue(['cover_image' => ['en' => 'cover.png']])->id, 'pages' => 'pp. 12–19', 'version_stage' => VersionStage::VersionOfRecord, 'version_major' => 1, 'version_minor' => 0,
            'doi_id' => Doi::factory()->for($this->journal)->create(['doi' => '10.1234/moss'])->id,
        ]);
        $article->submission->update(['date_submitted' => '2025-01-02 10:00:00']);
        Decision::factory()->for($article->submission)->create(['decision' => DecisionType::Accept, 'date_decided' => '2025-02-03 10:00:00']);
        $ana = $this->contributor($article, ['given_name' => ['en' => 'Ana'], 'family_name' => ['en' => 'Silva'], 'preferred_public_name' => ['en' => 'A. Silva'], 'email' => 'ana@example.org', 'orcid' => 'https://orcid.org/0000-0002-1825-0097',
            'biography' => ['en' => '<p>Knows moss.</p>'], 'competing_interests' => ['en' => '<p>None</p><ul><li>Really</li></ul>'], 'country' => 'BR', 'url' => 'https://ana.example.org']);
        $this->contributor($article, ['given_name' => ['en' => 'Suharto'], 'family_name' => [], 'email' => 'suharto@example.org']);
        $this->contributor($article, ['contributor_type' => ContributorType::Organization, 'organization_name' => ['en' => 'Moss Group']]);
        $this->contributor($article, ['contributor_type' => ContributorType::Anonymous]);
        $article->update(['primary_contact_id' => $ana->id]);
        Funder::factory()->for($article->submission)->create(['ror' => null, 'name' => ['en' => 'Fund of X'], 'grants' => [['grantNumber' => 'A-1'], ['grantNumber' => '', 'grantDoi' => '10.1234/grant']]]);

        $xml = $this->compose($article);

        foreach ([
            '//article-title' => 'The Sphagnum & Water',
            '//article-title/italic' => 'Sphagnum',
            '//subtitle/sub' => '2',
            '//title-group/trans-title-group[@xml:lang="fr-CA"]/trans-title' => 'Le sel',
            '//article-version[@content-type="semantic-version-number"]/@designator' => '1.0',
            '//abstract[not(@abstract-type)]/p[1]/bold' => 'bold',
            '//abstract/p/ext-link/@xlink:href' => 'https://example.org/?a=1&b=2',
            '//abstract/p/list/list-item[1]/list/list-item/p' => 'Inner',
            '//abstract/p[3]' => 'x <i>',
            '//trans-abstract[@xml:lang="fr-CA"]/p' => 'Premier',
            '//abstract[@abstract-type="plain-language-summary"]/p' => 'Simple',
            '//contrib[1]//string-name' => 'A. Silva',
            '//contrib[1]//surname' => 'Silva',
            '//contrib[1]/contrib-id' => 'https://orcid.org/0000-0002-1825-0097',
            '//contrib[1]/bio/p' => 'Knows moss.',
            '//contrib[1]/address/country' => 'Brazil',
            '//contrib[2]//name/@name-style' => 'given-only',
            '//contrib[2]//given-names' => 'Suharto',
            '//contrib[3]/collab' => 'Moss Group',
            '//corresp/email' => 'ana@example.org',
            '//author-notes/fn/p/list/list-item/p' => 'Really',
            '//fpage' => '12',
            '//lpage' => '19',
            '//page-count/@count' => '8',
            '//history/date[@date-type="accepted"]/@iso-8601-date' => '2025-02-03',
            '//copyright-statement' => 'Copyright (c) 2025 The Authors',
            '//kwd' => 'moss & peat',
            '//award-id[2]' => '10.1234/grant',
            '//funding-statement/italic' => 'X',
            '//front/notes/p' => 'Typos',
            '//back/sec/p' => 'On request',
            '//publisher-loc/uri' => 'https://press.example.org',
            '//meta-name' => 'issue-cover',
        ] as $path => $text) {
            $this->assertSame($text, $xml->evaluate("string($path)"), $path);
        }

        $this->assertSame(1.0, $xml->evaluate('count(//contrib[4]/anonymous)'));
        $this->assertSame(1.0, $xml->evaluate('count(//email)'), 'Only the corresponding author wants to be written to.');
        $this->assertSame(1.0, $xml->evaluate('count(//*[local-name() = "free_to_read"])'));
        $this->assertSame(0.0, $xml->evaluate('count(//body)'));
    }

    public function test_little_is_enough(): void
    {
        $this->assertSame('Alone', $this->compose($this->article(['title' => ['en' => 'Alone'], 'issue_id' => null]))->evaluate('string(//article-title)'));
    }

    public function test_colleagues_share_an_affiliation(): void
    {
        $article = $this->article();

        foreach (['Ana', 'Bo'] as $name) {
            $contributor = $this->contributor($article, ['given_name' => ['en' => $name]]);
            Affiliation::factory()->for($contributor)->create(['ror' => null, 'name' => ['en' => 'University of X']]);
        }

        $xml = $this->compose($article);
        $this->assertSame(1.0, $xml->evaluate('count(//aff)'));
        $this->assertSame(2.0, $xml->evaluate('count(//contrib/xref[@rid = "aff-1"])'));
    }

    public function test_references(): void
    {
        $article = $this->article();
        $texts = [
            ['raw_citation' => 'Ito, S. (2020). Moss. doi:10.1234/ito.', 'doi' => '10.1234/ito'],
            ['raw_citation' => 'Ito, S. https://doi.org/10.1234/linked and more', 'doi' => '10.1234/linked'],
            ['raw_citation' => 'Ito, S. See <i>Moss</i> at https://example.org/x', 'handle' => '2027/abc'],
            ['raw_citation' => 'raw', 'doi' => '10.1234/full', 'title' => 'Moss <&> Peat', 'authors' => [['givenName' => 'Sora', 'familyName' => 'Ito']], 'type' => CitationType::JournalArticle, 'source_name' => 'J. Moss', 'publication_date' => '2020-01-01', 'volume' => '3', 'first_page' => '1'],
        ];

        foreach ($texts as $index => $citation) {
            $article->citations()->create([...$citation, 'seq' => $index + 1]);
        }

        $article->dataCitations()->create(['title' => 'Data', 'relationship_type' => DataRelationship::Supporting, 'identifier' => '10.5555/data', 'identifier_type' => DataIdentifierType::Doi, 'repository' => 'Zenodo', 'year' => 2021, 'url' => 'https://zenodo.org/1', 'seq' => 1]);
        $xml = $this->compose($article);

        $this->assertSame('Ito, S. (2020). Moss. doi:10.1234/ito.', $xml->evaluate('string(//ref[@id="R1"]/mixed-citation)'));
        $this->assertSame('10.1234/ito', $xml->evaluate('string(//ref[@id="R1"]//pub-id[@pub-id-type="doi"])'));
        $this->assertSame('https://doi.org/10.1234/linked', $xml->evaluate('string(//ref[@id="R2"]//pub-id/@xlink:href)'));
        $this->assertSame('Ito, S. https://doi.org/10.1234/linked and more', $xml->evaluate('string(//ref[@id="R2"]/mixed-citation)'));
        $this->assertSame('https://example.org/x', $xml->evaluate('string(//ref[@id="R3"]//ext-link)'));
        $this->assertSame('2027/abc', $xml->evaluate('string(//ref[@id="R3"]//pub-id[@pub-id-type="handle"])'));
        $this->assertSame('Moss <&> Peat', $xml->evaluate('string(//ref[@id="R4"]/element-citation[@publication-type="journal"]/article-title)'));
        $this->assertSame('J. Moss', $xml->evaluate('string(//ref[@id="R4"]//source)'));
        $this->assertSame('Zenodo', $xml->evaluate('string(//ref[@id="D1"]/element-citation[@specific-use="supporting"]/source)'));
    }

    public function test_lists_and_quotations_in_each_other_have_an_end(): void
    {
        $article = $this->article();
        $this->galley($article, str_repeat('<blockquote><ul><li>', 1000).'<p>Inmost</p>', 'text/html');

        $xml = $this->compose($article);
        $this->assertSame('Inmost', $xml->evaluate('normalize-space(//body)'));
        $this->assertEquals(20, $xml->evaluate('count(//body//disp-quote | //body//list)'));
    }

    public function test_the_text_comes_from_the_galley_of_this_version(): void
    {
        $article = $this->article(['title' => ['en' => 'Salt &amp; Water']]);
        $html = <<<'HTML'
            <!DOCTYPE html><html><head><title>No</title><style>p{color:red}</style></head><body><h1>Salt &amp; Water</h1>
            <p>Before.</p><h2>Methods</h2><p>Text with <strong>bold</strong> &amp; <a href="javascript:alert(1)">bad</a><br>and a line.</p>
            <h3>Details</h3><ol><li><p>One</p><blockquote>Quoted</blockquote></li></ol><p><img src="fig.png" alt="A figure"><img src="unknown.png"></p>
            <h2>Results</h2><table><caption>Numbers</caption><thead><tr><th colspan="2">A</th></tr></thead><tbody><tr><td>1</td><td><p>2</p><p>3</p></td></tr></tbody></table>
            <pre>  code
            more</pre><script>alert(1)</script></body></html>
            HTML;
        $galley = $this->galley($article, $html, 'text/html');
        SubmissionFile::factory()->for($article->submission)->for(StoredFile::factory(['mimetype' => 'image/png']), 'file')
            ->create(['file_stage' => FileStage::Dependent, 'name' => ['en' => 'fig.png'], 'assoc_type' => $galley->submissionFile->getMorphClass(), 'assoc_id' => $galley->submission_file_id]);

        $xml = $this->compose($article);

        foreach ([
            '//body/p' => 'Before.',
            '//body/sec[1]/title' => 'Methods',
            '//body/sec[1]/p' => 'Text with bold & bad',
            '//body/sec[1]/p[2]' => 'and a line.',
            '//body/sec[1]/sec/title' => 'Details',
            '//body//list[@list-type="order"]/list-item/p[2]/disp-quote/p' => 'Quoted',
            '//body//inline-graphic/alt-text' => 'A figure',
            '//body/sec[2]/table-wrap/caption/p' => 'Numbers',
            '//body//thead/tr/th/@colspan' => '2',
            '//body//tbody/tr/td[2]/p[2]' => '3',
        ] as $path => $text) {
            $this->assertSame($text, $xml->evaluate("string($path)"), $path);
        }

        $this->assertStringContainsString("/article/download/$article->submission_id/$galley->id/", $xml->evaluate('string(//inline-graphic/@xlink:href)'));
        $this->assertStringNotContainsString('alert', $xml->evaluate('string(//body)'));

        // The next version has none yet.
        $next = $article->submission->publications()->create(['title' => ['en' => 'Next'], 'section_id' => $article->section_id]);
        $this->assertSame(0.0, $this->compose($next)->evaluate('count(//body)'));
    }

    public function test_the_text_of_other_files(): void
    {
        $article = $this->article();
        $this->galley($article, "Plain\ntext <1>", 'text/plain');
        $this->assertSame('Plain text <1>', $this->compose($article)->evaluate('string(//body/p)'));

        $this->galley($article, '<article xmlns:mml="http://www.w3.org/1998/Math/MathML"><front><article-meta/></front><body><p>In <mml:math><mml:mi>x</mml:mi></mml:math></p></body></article>', 'application/xml');
        $this->assertSame('In x', $this->compose($article->fresh())->evaluate('string(//body/p)'));
    }

    public function test_public_reviews_are_parts_of_it(): void
    {
        $article = $this->article(['title' => ['en' => 'Moss'], 'version_stage' => VersionStage::VersionOfRecord, 'version_major' => 1, 'version_minor' => 0, 'doi_id' => Doi::factory()->for($this->journal)->create(['doi' => '10.1234/moss'])->id]);
        $round = ReviewRound::factory()->for($article->submission)->create(['publication_id' => $article->id]);
        $reviewer = User::factory()->create(['given_name' => ['en' => 'Rita'], 'family_name' => ['en' => 'Open'], 'affiliation' => ['en' => 'University of Y']]);
        $hidden = User::factory()->create(['given_name' => ['en' => 'Secret'], 'family_name' => ['en' => 'Person'], 'username' => 'secretperson']);
        $review = fn (User $by, ReviewMethod $method, array $attributes = []) => ReviewAssignment::factory()->for($article->submission)->for($round)->for($by, 'reviewer')->create([
            'review_method' => $method, 'date_confirmed' => now(), 'date_completed' => '2025-03-04 10:00:00', 'date_considered' => now(), 'considered' => 2, 'is_review_publicly_visible' => true, ...$attributes,
        ]);
        $open = $review($reviewer, ReviewMethod::Open, ['competing_interests_declared' => true, 'doi_id' => Doi::factory()->for($this->journal)->create(['doi' => '10.1234/review'])->id]);
        $open->comments()->create(['submission_id' => $article->submission_id, 'author_id' => $reviewer->id, 'viewable' => true, 'comments' => '<p>Good <b>work</b></p>']);
        $open->comments()->create(['submission_id' => $article->submission_id, 'author_id' => $reviewer->id, 'viewable' => false, 'comments' => '<p>Only for the editor</p>']);
        $review($hidden, ReviewMethod::DoubleAnonymous);
        $private = $review(User::factory()->create(), ReviewMethod::Open, ['is_review_publicly_visible' => false]);
        $answer = $round->authorResponse()->create(['user_id' => $reviewer->id, 'text' => ['en' => '<p>Thanks</p>'], 'date_confirmed' => now()]);
        $answer->contributors()->attach($this->contributor($article, ['given_name' => ['en' => 'Ana'], 'family_name' => ['en' => 'Silva']]));

        $this->assertSame(0.0, $this->compose($article)->evaluate('count(//sub-article[contains(., "Thanks")])'), 'It answers the review that is not public, too.');
        $private->update(['cancelled' => true]);
        $xml = $this->compose($article);

        foreach ([
            '//sub-article[1]/@id' => 'rr1',
            '//sub-article[1]//article-id' => '10.1234/review',
            '//sub-article[1]//article-title' => 'Peer Review #1 of "Moss" (Round 1, Version of Record 1.0)',
            '//sub-article[1]//surname' => 'Open',
            '//sub-article[1]//aff' => 'University of Y',
            '//sub-article[1]//related-object/@document-id' => '10.1234/moss',
            '//sub-article[1]/body/p/bold' => 'work',
            '//sub-article[1]//meta-value' => 'all-identities-visible',
            '//sub-article[2]//meta-value' => 'double-anonymized',
            '//sub-article[3]/@article-type' => 'author-comment',
            '//sub-article[3]//surname' => 'Silva',
            '//sub-article[3]/body/p' => 'Thanks',
        ] as $path => $text) {
            $this->assertSame($text, $xml->evaluate("string($path)"), $path);
        }

        $this->assertSame(3.0, $xml->evaluate('count(//sub-article)'));
        $this->assertSame(1.0, $xml->evaluate('count(//sub-article[2]//anonymous)'));

        foreach (['Secret', 'secretperson', 'Only for the editor'] as $secret) {
            $this->assertStringNotContainsString($secret, $xml->document->textContent);
        }
    }

    public function test_plugins_can_change_it(): void
    {
        Event::listen(function (JatsComposing $event) {
            $event->document->getElementsByTagName('article-title')->item(0)->textContent = "{$event->article->id} changed";
        });
        $article = $this->article();

        $this->assertSame("$article->id changed", $this->compose($article)->evaluate('string(//article-title)'));
    }

    public function test_readers_get_it_if_the_editors_want_that(): void
    {
        $article = $this->article(['title' => ['en' => 'Moss']]);
        $url = "/physics/article/jats/$article->submission_id";
        $this->visit($url)->assertNotFound();

        $article->update(['jats_public_visibility' => true]);
        $response = $this->visit($url)->assertOk()->assertHeader('Content-Type', 'application/xml')
            ->assertHeader('Content-Disposition', "attachment; filename=submission-$article->submission_id-publication-$article->id-jats.xml");
        $this->assertStringContainsString('Moss</article-title>', $response->getContent());
        $this->visit("/physics/article/view/$article->submission_id")->assertOk()->assertSee("/article/jats/$article->submission_id");

        // What it says now, not what it said when the first reader came.
        $article->update(['title' => ['en' => 'Peat']]);
        $this->assertStringContainsString('Peat</article-title>', $this->visit($url)->getContent());

        $file = $this->file($article, '<article>By hand</article>', 'application/xml', ['file_stage' => FileStage::Jats, 'assoc_type' => $article->getMorphClass(), 'assoc_id' => $article->id]);
        $file->update(['name' => ['en' => 'Lena "1".pdf']]);
        // Only the editors know it under its own name.
        $response = $this->visit($url)->assertHeader('Content-Disposition', "attachment; filename=submission-$article->submission_id-publication-$article->id-jats.xml");
        $this->assertSame('attachment; filename="Lena \\"1\\".pdf"', JatsArticle::disposition($article->refresh(), asUploaded: true));
        $this->assertSame('<article>By hand</article>', $response->getContent());
        $this->assertNotNull($file->file);

        // Statistics count the text, not the metadata.
        Event::fake([ContentViewed::class]);
        $this->visit($url);
        Event::assertNotDispatched(ContentViewed::class);
        Storage::disk('local')->put($file->file->path, '<article><body><p>Text</p></body></article>');
        $this->visit($url);
        Event::assertDispatchedTimes(ContentViewed::class, 1);

        // After signing in they see the article, as the download does not leave the page.
        $this->journal->update(['restrict_work_access' => true]);
        $this->visit($url)->assertRedirect()->assertSessionHas('url.intended', $article->fresh()->url());
    }

    private function compose(Publication $article): DOMXPath
    {
        $source = app(JatsArticle::class)->compose($article->fresh());
        $this->assertSame([], XmlDocument::dtdErrors($source, base_path(JatsArticle::DIRECTORY)));
        $document = new DOMDocument;
        $document->loadXML($source);
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('xlink', 'http://www.w3.org/1999/xlink');

        return $xpath;
    }

    /** @param array<string, mixed> $attributes */
    private function contributor(Publication $article, array $attributes): Contributor
    {
        return Contributor::factory()->for($article)->create($attributes);
    }

    private function galley(Publication $article, string $content, string $type): Galley
    {
        return Galley::factory()->for($article)->create(['locale' => 'en', 'submission_file_id' => $this->file($article, $content, $type, ['file_stage' => FileStage::Galley])->submission_file_id]);
    }

    /** @param array<string, mixed> $attributes */
    private function file(Publication $article, string $content, string $type, array $attributes): SubmissionFile
    {
        $stored = StoredFile::factory()->create(['mimetype' => $type]);
        Storage::disk('local')->put($stored->path, $content);

        return SubmissionFile::factory()->for($article->submission)->for($stored, 'file')->create($attributes);
    }
}
