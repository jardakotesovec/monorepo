<?php

namespace Tests\Feature\Plugins\PubMed;

use App\Models\Issue;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Decision;
use Pkp\Core\Models\User;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Xml\XmlDocument;
use Tests\Feature\Plugins\MakesFullArticle;
use Tests\Feature\Site\PageTestCase;

/** The files are checked against the DTD of the library, a copy of which comes with the plugin. */
final class PubMedTest extends PageTestCase
{
    use MakesFullArticle;

    private const string DTD = __DIR__.'/../../../../plugins/pubmed/dtd';

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2025-01-10 12:00:00');
        $this->manager = $this->userWithRole(Role::Manager, $this->journal);
    }

    public function test_the_file_for_an_article(): void
    {
        $submission = $this->fullArticle();
        $submission->currentPublication->update(['publisher_id' => 'salt-7', 'plain_language_summary' => ['en' => '<p>Salt is salty.</p>']]);
        Decision::factory()->create(['submission_id' => $submission->id, 'decision' => DecisionType::Accept, 'date_decided' => '2025-02-20']);
        Decision::factory()->create(['submission_id' => $submission->id, 'decision' => DecisionType::Accept, 'date_decided' => '2025-02-01']);

        $run = $this->export('articles', ['ids' => [$submission->id]]);

        $this->assertSame([], $run['messages']);
        $this->assertSame([], XmlDocument::dtdErrors($run['content'], self::DTD));

        if (getenv('UPDATE_FILES')) {
            file_put_contents(__DIR__.'/article.xml', $run['content']);
        }

        $this->assertStringEqualsFile(__DIR__.'/article.xml', $run['content']);
    }

    public function test_the_journal_has_its_name_in_the_catalogue(): void
    {
        $submission = $this->fullArticle();
        app(PluginManager::class)->settings('pubmed', $this->journal)->update(['nlm_title' => 'Phys Today']);

        $this->assertStringContainsString('<JournalTitle>Phys Today</JournalTitle>', $this->export('articles', ['ids' => [$submission->id]])['content']);
    }

    public function test_an_article_in_another_language(): void
    {
        $submission = $this->fullArticle();
        $submission->update(['locale' => 'fr_CA']);

        $content = $this->export('articles', ['ids' => [$submission->id]])['content'];

        $this->assertStringContainsString('<VernacularTitle>Sel et eau</VernacularTitle>', $content);
        $this->assertStringContainsString('<Language>fre</Language>', $content);
        $this->assertStringContainsString('<Abstract>Premier.</Abstract>', $content);
        $this->assertStringNotContainsString('CoiStatement', $content);
    }

    public function test_the_published_articles_of_issues(): void
    {
        $this->fullArticle();
        $issue = Issue::sole();
        $this->article(['title' => ['en' => 'Second'], 'issue_id' => $issue->id, 'seq' => 9]);
        $this->article(['title' => ['en' => 'Not yet'], 'issue_id' => $issue->id, 'status' => PublicationStatus::Queued]);
        $this->article(['title' => ['en' => 'Elsewhere']]);
        $empty = $this->issue(['number' => '3']);

        $run = $this->export('issues', ['ids' => [$issue->id, $empty->id]]);

        $this->assertSame('done', $run['status']);
        $this->assertSame([['level' => 'warning', 'place' => $empty->identification()]], array_map(fn (array $message) => ['level' => $message['level'], 'place' => $message['place']], $run['messages']));
        $this->assertSame(['The Salt & Water: A Study', 'Second'], array_map(trim(...), $this->titles($run['content'])));
        $this->assertSame([], XmlDocument::dtdErrors($run['content'], self::DTD));

        $this->assertSame('failed', $this->export('issues', ['ids' => [$empty->id]])['status']);
    }

    public function test_what_is_missing_is_told_with_the_title(): void
    {
        $this->fullArticle();
        $this->journal->forceFill(['online_issn' => null, 'print_issn' => null])->save();

        $run = $this->export('articles', ['all' => true]);

        $this->assertSame('failed', $run['status']);
        $this->assertSame(['The Salt & Water: A Study'], array_column($run['messages'], 'place'));
        $this->assertStringContainsString('ISSN', $run['messages'][0]['text']);
    }

    public function test_many_articles_are_in_one_file(): void
    {
        $this->journal->forceFill(['online_issn' => '2049-3630'])->save();
        array_map(fn (int $number) => $this->article(['title' => ['en' => "Article $number"]]), range(1, 53));

        $content = $this->export('articles', ['all' => true])['content'];

        $this->assertCount(53, $this->titles($content));
        $this->assertSame([], XmlDocument::dtdErrors($content, self::DTD));
    }

    /**
     * @param  array<string, mixed>  $choice
     * @return array<string, mixed>
     */
    private function export(string $operation, array $choice): array
    {
        $run = $this->actingAs($this->manager)->postJson('/api/v2/journals/physics/tools/pubmed/runs', ['operation' => $operation, ...$choice])->assertStatus(202)->json('data');

        return [...$run, 'content' => $run['status'] === 'done' ? $this->get($run['result']['url'])->assertOk()->streamedContent() : null];
    }

    /** @return list<string> */
    private function titles(string $xml): array
    {
        $document = new \DOMDocument;
        $document->loadXML($xml);

        return array_map(fn (\DOMNode $node) => $node->textContent, iterator_to_array($document->getElementsByTagName('ArticleTitle'), false));
    }
}
