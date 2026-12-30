<?php

namespace Tests\Feature\Plugins;

use App\Enums\IssueAccess;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Models\Affiliation;
use Pkp\Core\Models\Citation;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Funder;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\StoredFile;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Xml\XmlDocument;
use Pkp\Galleys\Galley;
use Tests\Feature\Site\PageTestCase;

/** Articles as JATS XML for harvesters. */
final class OaiJatsTest extends PageTestCase
{
    private const string TEXT = <<<'XML'
        <?xml version="1.0"?>
        <!DOCTYPE article PUBLIC "-//NLM//DTD JATS (Z39.96) Journal Publishing DTD v1.2 20190208//EN" "JATS-journalpublishing1.dtd" [<!ENTITY secret SYSTEM "file:///etc/hosts">]>
        <article xmlns:mml="http://www.w3.org/1998/Math/MathML"><front><article-meta><title-group><article-title>Old title</article-title></title-group></article-meta></front>
        <body><!-- note --><p>Salt&nbsp;&amp; <mml:math><mml:mi>x</mml:mi></mml:math>&secret;</p></body>
        <back><ref-list><ref id="r1"><mixed-citation>From the file</mixed-citation></ref></ref-list></back></article>
        XML;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        // The DTD wants an ISSN.
        $this->journal->update(['enable_oai' => true, 'publishing_mode' => PublishingMode::OpenAccess, 'online_issn' => '2049-3630']);
        $this->enablePlugin('oai-jats', $this->journal);
    }

    public function test_tells_what_the_journal_knows(): void
    {
        $article = $this->fullArticle();
        $answer = $this->ask('verb=GetRecord', $article);

        foreach ([
            '//journal-id' => 'physics',
            '//article-id[@pub-id-type="doi"]' => '10.1234/salt',
            '//article-title' => 'Salt & Water',
            '//subtitle' => 'A Study',
            '//title-group/trans-title-group[@xml:lang="fr-CA"]/trans-title' => 'Le sel',
            '//contrib//surname' => 'Meitner',
            '//aff[@id=//contrib/xref/@rid]//institution' => 'University of X',
            '//pub-date[@date-type="collection"]/year' => '2025',
            '//volume' => '3',
            '//fpage' => '12',
            '//lpage' => '19',
            '//copyright-statement' => 'Copyright (c) 2025 The Authors',
            '//abstract/p[2]' => 'Second',
            '//kwd' => 'radium',
            '//award-id' => 'A-1',
            '//funding-source//institution' => 'Fund of X',
            '//back/ref-list/ref/mixed-citation' => 'Curie 1898',
        ] as $path => $text) {
            $this->assertSame($text, $answer->evaluate("string($path)"), $path);
        }

        $this->assertSame(0, $answer->query('//body | //email')->length);
    }

    public function test_little_is_enough(): void
    {
        $answer = $this->ask('verb=GetRecord', $this->article(['title' => ['en' => 'Alone'], 'issue_id' => null]));

        $this->assertSame('Alone', $answer->evaluate('string(//article-title)'));
    }

    public function test_has_the_text_of_the_file_with_the_present_metadata(): void
    {
        $article = $this->fullArticle();
        $this->jats($article, isShown: true);
        $answer = $this->ask('verb=GetRecord', $article);

        $this->assertSame("Salt\u{A0}& x", $answer->evaluate('string(//body/p)'));
        $this->assertSame('x', $answer->evaluate('string(//*[namespace-uri() = "http://www.w3.org/1998/Math/MathML"][local-name() = "mi"])'));
        $this->assertSame('Salt & Water', $answer->evaluate('string(//article-title)'));
        $this->assertSame('From the file', $answer->evaluate('string(//back//mixed-citation)'));
        $this->assertSame(1, $answer->query('//ref')->length);

        app(PluginManager::class)->settings('oai-jats', $this->journal)->update(['force_jats_template' => true]);
        $this->assertSame(0, $this->ask('verb=GetRecord', $article)->query('//body')->length);
    }

    public function test_has_the_text_of_an_xml_galley(): void
    {
        $article = $this->article();
        $this->galley($article, '<html><p>Another kind of XML</p></html>');
        $this->assertSame(0, $this->ask('verb=GetRecord', $article)->query('//body')->length);

        $this->galley($article, self::TEXT);
        $this->assertSame(1, $this->ask('verb=GetRecord', $article)->query('//body')->length);
    }

    public function test_has_no_text_that_readers_do_not_get(): void
    {
        $article = $this->fullArticle();
        $file = $this->jats($article, isShown: false);
        $hasText = fn () => $this->ask('verb=GetRecord', $article)->query('//body')->length === 1;
        $this->assertFalse($hasText());

        $article->update(['jats_public_visibility' => true]);
        $this->assertTrue($hasText());

        $this->journal->update(['restrict_work_access' => true]);
        $this->assertFalse($hasText());

        $this->journal->update(['restrict_work_access' => false, 'publishing_mode' => PublishingMode::Subscription]);
        $article->issue->update(['access_status' => IssueAccess::Subscription]);
        $this->assertFalse($hasText());

        $article->issue->update(['access_status' => IssueAccess::Open]);
        $this->assertTrue($hasText());

        Storage::disk('local')->put($file->file->path, 'no XML');
        $this->assertFalse($hasText());
    }

    public function test_is_a_format_only_where_it_is_switched_on(): void
    {
        $article = $this->article();
        $answer = $this->ask('verb=ListMetadataFormats', null);
        $this->assertStringContainsString('jats', $answer->document->textContent);

        app(PluginManager::class)->settings('oai-jats', $this->journal)->setEnabled(false);
        $this->visit("/physics/oai?verb=GetRecord&metadataPrefix=jats&identifier=oai:ojs.example.org:article/$article->submission_id")->assertSee('cannotDisseminateFormat');
    }

    public function test_the_number_of_queries_does_not_grow_with_the_articles(): void
    {
        $url = '/physics/oai?verb=ListRecords&metadataPrefix=jats';
        $this->jats($this->fullArticle(), isShown: true);
        $this->visit($url);
        $one = $this->queriesFor($url);
        $this->jats($this->fullArticle(), isShown: true);
        $this->jats($this->fullArticle(), isShown: true);

        $this->assertSame($one, $this->queriesFor($url));
    }

    private function fullArticle(): Publication
    {
        $article = $this->article([
            'title' => ['en' => 'Salt &amp; Water', 'fr_CA' => 'Le sel'], 'subtitle' => ['en' => 'A Study'],
            'abstract' => ['en' => '<p>First</p><p>Second</p>', 'fr_CA' => '<p>Premier</p>'], 'keywords' => ['en' => [['name' => 'radium']]],
            'copyright_holder' => ['en' => 'The Authors'], 'copyright_year' => 2025, 'license_url' => 'https://creativecommons.org/licenses/by/4.0',
            'issue_id' => $this->issue()->id, 'pages' => '12-19',
            'doi_id' => (Doi::query()->first() ?? Doi::factory()->for($this->journal)->create(['doi' => '10.1234/salt']))->id,
        ]);
        $contributor = Contributor::factory()->for($article)->create(['given_name' => ['en' => 'Lise'], 'family_name' => ['en' => 'Meitner'], 'orcid' => 'https://orcid.org/0000-0002-1825-0097']);
        Affiliation::factory()->for($contributor)->create(['ror' => null, 'name' => ['en' => 'University of X']]);
        Citation::factory()->for($article)->create(['raw_citation' => 'Curie 1898']);
        Funder::factory()->for($article->submission)->create(['ror' => null, 'name' => ['en' => 'Fund of X'], 'grants' => [['grantNumber' => 'A-1']]]);

        return $article;
    }

    private function jats(Publication $article, bool $isShown): SubmissionFile
    {
        $article->update(['jats_public_visibility' => $isShown]);

        return $this->file($article, self::TEXT, FileStage::Jats, ['assoc_type' => $article->getMorphClass(), 'assoc_id' => $article->id]);
    }

    private function galley(Publication $article, string $content): void
    {
        Galley::factory()->for($article)->create(['submission_file_id' => $this->file($article, $content, FileStage::Galley)->submission_file_id]);
    }

    /** @param array<string, mixed> $attributes */
    private function file(Publication $article, string $content, FileStage $stage, array $attributes = []): SubmissionFile
    {
        $path = 'journals/1/'.md5($content.$article->id).'.xml';
        Storage::disk('local')->put($path, $content);

        return SubmissionFile::factory()->inStage($stage)->create([
            'submission_id' => $article->submission_id,
            'file_id' => StoredFile::factory()->create(['path' => $path, 'mimetype' => 'text/xml'])->file_id, ...$attributes,
        ]);
    }

    /** The article alone, valid and without its namespace, which the DTD does not know. */
    private function ask(string $query, ?Publication $article): DOMXPath
    {
        config(['pkp.oai.repository_id' => 'ojs.example.org']);
        $query .= $article === null ? '' : "&metadataPrefix=jats&identifier=oai:ojs.example.org:article/$article->submission_id";
        $xml = $this->visit("/physics/oai?$query")->assertOk()->getContent();
        $answer = new DOMDocument;
        $this->assertTrue($answer->loadXML($xml));

        if ($article === null) {
            return new DOMXPath($answer);
        }

        $found = $answer->getElementsByTagNameNS('https://jats.nlm.nih.gov/publishing/1.2/', 'article')->item(0);
        $this->assertNotNull($found, $xml);
        $plain = '<!DOCTYPE article PUBLIC "-//NLM//DTD JATS (Z39.96) Journal Publishing DTD v1.2 20190208//EN" "JATS-journalpublishing1.dtd">'
            .str_replace(' xmlns="https://jats.nlm.nih.gov/publishing/1.2/"', '', (string) $answer->saveXML($found));
        $this->assertSame([], XmlDocument::dtdErrors($plain, base_path('resources/dtd/jats/1.2')), $plain);
        $document = new DOMDocument;
        $document->loadXML($plain);

        return new DOMXPath($document);
    }
}
