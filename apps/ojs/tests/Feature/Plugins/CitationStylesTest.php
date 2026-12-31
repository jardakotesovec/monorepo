<?php

namespace Tests\Feature\Plugins;

use CitationStyles\Styles;
use Pkp\Core\Context\ContextIdentity;
use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\Enums\ContributorType;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ContributorRole;
use Pkp\Core\Models\Publication;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Support\CurrentContext;
use Tests\Feature\Site\PageTestCase;

final class CitationStylesTest extends PageTestCase
{
    public function test_readers_get_a_citation_in_every_style(): void
    {
        $article = $this->published();
        $query = "submissionId=$article->submission_id&publicationId=$article->id";

        $this->visit("/physics/article/view/$article->submission_id")->assertOk()
            ->assertSee('http://localhost/physics/en/citationstylelanguage/get/apa?'.str_replace('&', '&amp;', $query), false);
        $this->visit("/physics/citationstylelanguage/get/apa?$query")->assertOk()
            ->assertSee('Meitner, L., &amp; O’Neil &amp; Sons. (2025). Salt &amp; &lt;i&gt; <i>Physics Today</i>, <i>3</i>(2), 12–19.', false)
            ->assertSee("citationstylelanguage/download/bibtex?submissionId=$article->submission_id")
            ->assertSee('noindex');

        foreach (array_keys(Styles::LABELS) as $style) {
            $this->visit("/physics/fr_CA/citationstylelanguage/get/$style?$query&return=json")->assertOk()->assertJsonPath('status', true)->assertSee('La physique');
        }
    }

    public function test_nothing_in_a_citation_can_run(): void
    {
        $article = $this->published();
        $evil = '<img src=x onerror=alert(1)><script>alert(2)</script>';
        $article->update(['pages' => "12$evil", 'article_number' => "e1$evil"]);
        $article->issue->update(['number' => '2<img src=x onerror=alert(1)>']);

        foreach (['apa', 'ieee', 'modern-language-association', 'vancouver'] as $style) {
            $citation = $this->visit("/physics/citationstylelanguage/get/$style?submissionId=$article->submission_id&return=json")->assertOk()->json('content');
            $this->assertStringContainsString('Physics Today', $citation);
            $this->assertDoesNotMatchRegularExpression('/<script|<[^>]*onerror/', $citation);
        }
    }

    public function test_reference_managers_get_files(): void
    {
        $article = $this->published();
        $query = "submissionId=$article->submission_id&publicationId=$article->id";

        $this->visit("/physics/citationstylelanguage/download/ris?$query")->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="salt-i.ris"')
            ->assertSeeInOrder(["TY  - JOUR\r\n", "AU  - Meitner, Lise\r\n", "AU  - O'Neil & Sons\r\n", "TI  - Salt & <i>\r\n", "PY  - 2025\r\n", "DA  - 2025/03/04\r\n", "SP  - 12\r\n", "EP  - 19\r\n", 'ER  - '], false);
        $this->visit("/physics/citationstylelanguage/download/bibtex?$query")->assertOk()
            ->assertSeeInOrder(["@article{meitner_2025_$article->submission_id,", 'title = {Salt \& <i>}', "author = {Meitner, Lise and {O'Neil \\& Sons}}", 'pages = {12--19}', 'month = mar,'], false);
    }

    public function test_journals_choose(): void
    {
        $article = $this->published();
        $query = "submissionId=$article->submission_id";
        app(PluginManager::class)->settings('citation-styles', $this->journal)
            ->update(['primary_citation_style' => 'ieee', 'enabled_citation_styles' => ['ama'], 'enabled_citation_downloads' => ['ris']]);

        $this->visit("/physics/article/view/$article->submission_id")->assertSee('citationstylelanguage/get/ieee');
        // The first one is only among the others if it was chosen for them, too.
        $this->visit("/physics/citationstylelanguage/get/ieee?$query")->assertOk()->assertSee(__('plugins.generic.citationStyleLanguage.style.ama'))->assertDontSee(__('plugins.generic.citationStyleLanguage.style.ieee'))->assertDontSee('get/apa')->assertDontSee('download/bibtex');
        // Beside another one it is there as the way back.
        $this->visit("/physics/citationstylelanguage/get/ama?$query")->assertOk()->assertSee(__('plugins.generic.citationStyleLanguage.style.ama'))->assertSee(__('plugins.generic.citationStyleLanguage.style.ieee'));
        $this->visit("/physics/citationstylelanguage/get/apa?$query")->assertNotFound();
        $this->visit("/physics/citationstylelanguage/get/nonsense?$query")->assertNotFound();
        $this->visit("/physics/citationstylelanguage/download/bibtex?$query")->assertNotFound();
        app(PluginManager::class)->settings('citation-styles', $this->journal)->setEnabled(false);
        $this->visit("/physics/article/view/$article->submission_id")->assertOk()->assertDontSee('citationstylelanguage');
        $this->visit("/physics/citationstylelanguage/get/ieee?$query")->assertNotFound();
    }

    public function test_an_older_version_is_cited_with_the_address_of_the_article(): void
    {
        $old = $this->published();
        $new = $old->replicate()->fill(['title' => ['en' => 'More salt'], 'date_published' => '2026-01-02']);
        $new->save();
        $old->submission->update(['current_publication_id' => $new->id]);

        $citation = $this->visit("/physics/citationstylelanguage/get/apa?submissionId=$old->submission_id&publicationId=$old->id&return=json")->assertOk()->json('content');
        $this->assertStringContainsString('Salt', $citation);
        $this->assertStringContainsString("http://localhost/physics/article/view/$old->submission_id\"", $citation);
    }

    public function test_the_place_of_the_publisher_is_that_of_the_day_of_publication(): void
    {
        $article = $this->published();
        $settings = app(PluginManager::class)->settings('citation-styles', $this->journal);
        $place = "/physics/citationstylelanguage/download/ris?submissionId=$article->submission_id";
        $publish = function () use ($article) {
            app(CurrentContext::class)->run($this->journal, fn () => app(ContextIdentity::class)->giveTo($article->fill(['journal_primary_locale' => null]), $this->journal));
            $article->save();
        };

        $publish();
        $settings->update(['publisher_location' => 'London']);
        $this->visit($place)->assertOk()->assertDontSee('London');
        $publish();
        $settings->update(['publisher_location' => 'Paris']);
        $this->visit($place)->assertOk()->assertSee('London')->assertDontSee('Paris');
        $this->visit(str_replace('ris?', 'bibtex?', $place))->assertOk()->assertSee('address = {London}', false);
        $article->update(['status' => PublicationStatus::Queued]);
        $this->visit($place, $this->userWithRole(Role::Manager, $this->journal))->assertOk()->assertSee('Paris');

        // Of articles from before version 3.6 nobody has noted it.
        $article->update(['status' => PublicationStatus::Published, 'journal_primary_locale' => null, 'publisher_location' => null]);
        $this->visit($place)->assertOk()->assertSee('Paris');
    }

    public function test_an_unpublished_article_has_no_citation(): void
    {
        $article = $this->published();
        $article->update(['status' => PublicationStatus::Queued]);

        foreach (['get/apa', 'download/ris'] as $page) {
            $this->visit("/physics/citationstylelanguage/$page?submissionId=$article->submission_id")->assertNotFound();
            $this->visit("/physics/citationstylelanguage/$page")->assertNotFound();
        }
    }

    private function published(): Publication
    {
        $article = $this->article(['title' => ['en' => 'Salt &amp; &lt;i&gt;'], 'issue_id' => $this->issue()->id, 'pages' => '12-19', 'date_published' => '2025-03-04']);
        $role = ContributorRole::query()->firstWhere(['context_id' => $this->journal->id, 'contributor_role_identifier' => ContributorRoleType::Author])
            ?? ContributorRole::factory()->create(['context_id' => $this->journal->id, 'contributor_role_identifier' => ContributorRoleType::Author]);
        Contributor::factory()->for($article)->create(['seq' => 1, 'given_name' => ['en' => 'Lise'], 'family_name' => ['en' => 'Meitner']])->roles()->attach($role);
        Contributor::factory()->for($article)->create(['seq' => 2, 'contributor_type' => ContributorType::Organization, 'organization_name' => ['en' => "O'Neil & Sons"]])->roles()->attach($role);

        return $article;
    }
}
