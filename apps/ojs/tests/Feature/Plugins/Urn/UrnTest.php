<?php

namespace Tests\Feature\Plugins\Urn;

use App\Models\Issue;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Galleys\Galley;
use Tests\Feature\Site\PageTestCase;
use Urn\CheckDigit;

/** URNs, and with them the API for public identifiers. */
final class UrnTest extends PageTestCase
{
    private const string PREFIX = 'urn:nbn:de:0000-';

    private User $manager;

    private string $url = '/api/v2/journals/physics/identifiers';

    protected function setUp(): void
    {
        parent::setUp();
        $this->journal->forceFill(['acronym' => ['en' => 'P T!', 'fr_CA' => 'LP']])->save();
        $this->manager = $this->userWithRole(Role::Manager, $this->journal);
        $this->enablePlugin('urn', $this->journal);
        $this->configure([]);
    }

    public function test_each_kind_has_its_pattern(): void
    {
        $issue = $this->issue(['volume' => 5, 'number' => '2']);
        $article = $this->article(['issue_id' => $issue->id, 'pages' => '7-9']);
        $galley = Galley::factory()->for($article)->create();
        $this->actAs($this->manager);

        $this->assertSuggests(self::PREFIX.'pt.v5i2', "issue/$issue->id");
        $this->assertSuggests(self::PREFIX."pt.v5i2.$article->submission_id", "publication/$article->id");
        $this->assertSuggests(self::PREFIX."pt.v5i2.$article->submission_id.g$galley->id", "galley/$galley->id");

        $this->configure(['urn_suffix' => 'pattern', 'article_pattern' => '%Y-%p', 'issue_pattern' => 'x%x', 'galley_pattern' => '%g']);
        $this->assertSuggests(self::PREFIX.'2025-7-9', "publication/$article->id");
        $this->assertSuggests(self::PREFIX.$galley->id, "galley/$galley->id");
        $this->getJson("$this->url/issue/$issue->id")->assertOk()
            ->assertJsonPath('data.0.suggestion', null)
            ->assertJsonPath('data.0.problem', fn (string $problem) => str_contains($problem, '%x'));
    }

    public function test_an_article_without_an_issue_cannot_get_one_yet(): void
    {
        $article = $this->article();
        $this->actAs($this->manager);

        $this->getJson("$this->url/publication/$article->id")->assertOk()->assertJsonPath('data.0.problem', __('plugins.pubIds.urn.editor.missingIssue'));
        $this->postJson("$this->url/publication/$article->id/urn/assign")->assertConflict()->assertJsonPath('code', 'identifier_incomplete');
        $this->assertNull($this->urnOf($article));
    }

    public function test_files_get_none(): void
    {
        $file = Galley::factory()->for($this->article())->create()->submission_file_id;
        $this->actAs($this->manager);

        $this->postJson("$this->url/file/$file/urn/assign")->assertConflict()->assertJsonPath('code', 'identifier_not_used');
        $this->putJson("$this->url/file/$file/urn", ['value' => self::PREFIX.'file'])->assertConflict()->assertJsonPath('code', 'identifier_not_used');
    }

    public function test_it_is_assigned_once_with_its_check_number(): void
    {
        $this->configure(['urn_check_no' => true]);
        $issue = $this->issue(['volume' => 5, 'number' => '2', 'published' => false]);
        $this->actAs($this->manager);

        $this->postJson("$this->url/issue/$issue->id/urn/assign")->assertOk()
            ->assertJsonPath('data.value', self::PREFIX.'pt.v5i20')
            ->assertJsonPath('data.url', 'https://resolver.example/'.self::PREFIX.'pt.v5i20');

        $issue->update(['volume' => 6]);
        $this->postJson("$this->url/issue/$issue->id/urn/assign")->assertOk()->assertJsonPath('data.value', self::PREFIX.'pt.v5i20');
        $this->assertDatabaseHas('issue_settings', ['issue_id' => $issue->id, 'locale' => '', 'setting_name' => 'pub-id::other::urn', 'setting_value' => self::PREFIX.'pt.v5i20']);
    }

    /** @return array<string, array{string, string|null}> */
    public static function checkNumbers(): array
    {
        return [
            'letters and digits' => ['urn:nbn:de:0000-pt.v5i2', '0'],
            'capital letters count as small ones' => ['urn:nbn:de:0000-PT.v5i2.7', '8'],
            'from the documentation of the national library' => ['urn:nbn:de:gbv:089-332175294', '5'],
            'a sign without a number' => ['urn:nbn:de:0000-(1)', null],
        ];
    }

    #[DataProvider('checkNumbers')]
    public function test_the_check_number(string $urn, ?string $expected): void
    {
        $this->assertSame($expected, CheckDigit::of($urn));
    }

    public function test_it_can_be_typed_in(): void
    {
        $this->configure(['urn_suffix' => 'customId', 'urn_check_no' => true]);
        $article = $this->article();
        $this->actAs($this->manager);
        $url = "$this->url/publication/$article->id/urn";

        $this->getJson("$this->url/publication/$article->id")->assertJsonPath('data.0.isManual', true)->assertJsonPath('data.0.completion', 'Add Check Number')->assertJsonPath('data.0.problem', __('plugins.pubIds.urn.editor.customSuffixMissing'));
        $this->putJson($url, ['value' => 'urn:nbn:at:1'])->assertUnprocessable()->assertJsonValidationErrors('value');
        $this->putJson($url, ['value' => self::PREFIX])->assertJsonValidationErrors('value');
        $this->putJson($url, ['value' => self::PREFIX.'a b'])->assertJsonValidationErrors('value');
        $this->putJson($url, [])->assertJsonValidationErrors('value');

        $this->postJson("$this->url/urn/complete", ['value' => self::PREFIX.'pt.v5i2'])->assertOk()->assertExactJson(['data' => ['value' => self::PREFIX.'pt.v5i20']]);
        $this->postJson("$this->url/urn/complete", ['value' => self::PREFIX.'(1)'])->assertConflict();
        $this->putJson($url, ['value' => self::PREFIX.'mine'])->assertOk()->assertJsonPath('data.value', self::PREFIX.'mine');
        $this->assertSame(self::PREFIX.'mine', $this->urnOf($article));

        $this->putJson($url, ['value' => null])->assertOk()->assertJsonPath('data.value', null);
        $this->assertNull($this->urnOf($article));
    }

    public function test_a_suffix_from_before_the_upgrade_is_used(): void
    {
        $this->configure(['urn_suffix' => 'customId']);
        $article = $this->article();
        DB::table('publication_settings')->insert(['publication_id' => $article->id, 'locale' => '', 'setting_name' => 'urnSuffix', 'setting_value' => 'typed']);
        $this->actAs($this->manager);

        $this->postJson("$this->url/publication/$article->id/urn/assign")->assertOk()->assertJsonPath('data.value', self::PREFIX.'typed');
    }

    public function test_nothing_else_in_the_journal_may_have_the_same(): void
    {
        $this->configure(['urn_suffix' => 'customId']);
        [$article, $other] = [$this->article(), $this->article()];
        $galley = Galley::factory()->for($article)->create();
        $version = Publication::factory()->for($article->submission()->firstOrFail(), 'submission')->create();
        $elsewhere = Journal::factory()->create();
        $far = $this->article(journal: $elsewhere);
        $far->forceFill(['urn' => self::PREFIX.'far'])->save();
        $this->actAs($this->manager);
        $put = fn (string $item, string $suffix) => $this->putJson("$this->url/$item/urn", ['value' => self::PREFIX.$suffix]);

        $put("publication/$article->id", 'one')->assertOk();
        $put("publication/$article->id", 'one')->assertOk();
        $put("publication/$version->id", 'one')->assertOk();
        $put("publication/$other->id", 'ONE')->assertConflict()->assertJsonPath('code', 'identifier_in_use');
        $put("galley/$galley->id", 'one')->assertConflict();
        $put("issue/{$this->issue()->id}", 'one')->assertConflict();
        $put("publication/$other->id", 'far')->assertOk();
    }

    /** The window of the browser assigns it before, if the box for it is ticked. */
    public function test_an_issue_is_published_without_one_if_nobody_wants_it(): void
    {
        $issue = $this->issue(['volume' => 5, 'number' => '2', 'published' => false]);
        $this->actAs($this->manager);
        $this->postJson("/api/v2/journals/physics/issues/$issue->id/publish", ['makeCurrent' => false, 'notifyReaders' => false])->assertOk();
        $this->assertNull($this->urnOf($issue));
    }

    public function test_editors_see_before_publishing_what_has_none(): void
    {
        $article = $this->article(['status' => PublicationStatus::Queued]);
        $galley = Galley::factory()->for($article)->create(['label' => 'PDF']);
        $galley->forceFill(['urn' => self::PREFIX.'g'])->save();
        $this->actAs($this->manager);
        $url = "/api/v2/journals/physics/submissions/$article->submission_id/publications/$article->id/publishing";

        $this->getJson($url)->assertOk()->assertJsonPath('data.identifiers', [
            ['title' => 'URN', 'item' => __('common.publication'), 'value' => null],
            ['title' => 'URN', 'item' => 'Galley: PDF', 'value' => self::PREFIX.'g'],
        ]);
        $this->getJson('/api/v2/journals/physics/me')->assertJsonPath('data.context.features.identifiers', true);

        app(PluginManager::class)->settings('urn', $this->journal)->setEnabled(false);
        $this->getJson($url)->assertJsonPath('data.identifiers', []);
    }

    public function test_readers_and_search_engines_find_it(): void
    {
        $issue = $this->issue();
        $issue->forceFill(['urn' => self::PREFIX.'issue'])->save();
        $article = $this->article(['issue_id' => $issue->id]);
        $article->forceFill(['urn' => self::PREFIX.'article'])->save();

        $this->visit("/physics/article/view/$article->submission_id")->assertOk()
            ->assertSee('<h2 class="metadata-block-title">URN</h2>', false)
            ->assertSee('href="https://resolver.example/'.self::PREFIX.'article"', false)
            ->assertSee('<meta name="DC.Identifier.URN"  content="'.self::PREFIX.'article">', false)
            ->assertSee('<meta name="citation_urn"  content="'.self::PREFIX.'article">', false);
        $this->visit("/physics/issue/view/$issue->id")->assertOk()->assertSee('https://resolver.example/'.self::PREFIX.'issue');

        app(PluginManager::class)->settings('urn', $this->journal)->setEnabled(false);
        $this->visit("/physics/article/view/$article->submission_id")->assertOk()->assertDontSee('URN');
    }

    public function test_all_can_be_taken_away(): void
    {
        $issue = $this->issue();
        [$in, $out, $far] = [$this->article(['issue_id' => $issue->id]), $this->article(), $this->article(journal: Journal::factory()->create())];
        $galley = Galley::factory()->for($in)->create();

        foreach ([$issue, $in, $out, $far, $galley] as $number => $item) {
            $item->forceFill(['urn' => self::PREFIX.$number])->save();
        }

        $this->actAs($this->manager);
        $this->deleteJson("$this->url/urn/articlesOf/$issue->id")->assertNoContent();
        $this->assertSame([self::PREFIX.'0', null, self::PREFIX.'2', self::PREFIX.'3', null], array_map($this->urnOf(...), [$issue, $in, $out, $far, $galley]));

        $this->deleteJson("$this->url/urn")->assertNoContent();
        $this->assertSame([null, null, null, self::PREFIX.'3', null], array_map($this->urnOf(...), [$issue, $in, $out, $far, $galley]));
        $this->deleteJson("$this->url/unknown")->assertNotFound();
    }

    public function test_who_may_change_it(): void
    {
        $issue = $this->issue();
        $article = $this->article(['issue_id' => $issue->id]);
        $far = $this->article(journal: Journal::factory()->create());

        foreach ([$this->userWithRole(Role::Reader, $this->journal), $this->userWithRole(Role::Author, $this->journal)] as $user) {
            $this->actAs($user);
            $this->getJson("$this->url/publication/$article->id")->assertForbidden();
            $this->putJson("$this->url/publication/$article->id/urn", ['value' => self::PREFIX.'x'])->assertForbidden();
            $this->postJson("$this->url/issue/$issue->id/urn/assign")->assertForbidden();
            $this->deleteJson("$this->url/urn")->assertForbidden();
            $this->deleteJson("$this->url/urn/articlesOf/$issue->id")->assertForbidden();
        }

        $this->actAs($this->manager);
        $this->getJson($this->url)->assertOk()->assertJsonPath('data', [['name' => 'urn', 'title' => 'URN', 'kinds' => ['publication', 'galley', 'issue'], 'isManual' => false]]);
        $this->getJson("$this->url/publication/$far->id")->assertNotFound();
        $this->putJson("$this->url/publication/$far->id/urn", ['value' => self::PREFIX.'x'])->assertNotFound();
        $this->getJson("$this->url/file/99999")->assertNotFound();
        $this->getJson("$this->url/author/1")->assertNotFound();
    }

    public function test_the_api_of_articles_shows_it_and_does_not_change_it(): void
    {
        $article = $this->article(['status' => PublicationStatus::Queued]);
        $article->forceFill(['urn' => self::PREFIX.'one'])->save();
        $this->actAs($this->manager);
        $url = "/api/v2/journals/physics/submissions/$article->submission_id/publications/$article->id";

        $this->getJson($url)->assertOk()->assertJsonPath('data.urn', self::PREFIX.'one')->assertJsonMissingPath('data.urnSuffix');
        $this->patchJson($url, ['urn' => 'other']);
        $this->assertSame(self::PREFIX.'one', $this->urnOf($article));
    }

    public function test_the_settings_have_to_fit(): void
    {
        $this->actAs($this->manager);
        $url = '/api/v2/journals/physics/plugins/urn/settings';

        $this->patchJson($url, ['forIssues' => false, 'forArticles' => false, 'forGalleys' => false])->assertJsonValidationErrors('forIssues');
        $this->patchJson($url, ['urnPrefix' => 'nbn:de'])->assertJsonValidationErrors('urnPrefix');
        $this->patchJson($url, ['urnSuffix' => 'pattern'])->assertJsonValidationErrors(['issuePattern', 'articlePattern', 'galleyPattern']);
        $this->patchJson($url, ['articlePattern' => 'a b'])->assertJsonValidationErrors('articlePattern');
        $this->patchJson($url, ['articlePattern' => '%z'])->assertJsonValidationErrors('articlePattern');
        $this->patchJson($url, ['urnSuffix' => 'pattern', 'forIssues' => false, 'forGalleys' => false, 'articlePattern' => '%j.%a'])->assertOk();
        $this->assertDatabaseHas('plugin_settings', ['plugin_name' => 'urnpubidplugin', 'context_id' => $this->journal->id, 'setting_name' => 'urnPublicationSuffixPattern', 'setting_value' => '%j.%a']);
    }

    /** @param array<string, mixed> $settings */
    private function configure(array $settings): void
    {
        app(PluginManager::class)->settings('urn', $this->journal)->update([
            'for_issues' => true, 'for_articles' => true, 'for_galleys' => true, 'urn_prefix' => self::PREFIX,
            'urn_suffix' => 'default', 'urn_check_no' => false, 'urn_resolver' => 'https://resolver.example/', ...$settings,
        ]);
    }

    private function assertSuggests(string $urn, string $item): void
    {
        $this->getJson("$this->url/$item")->assertOk()->assertJsonPath('data.0.value', null)->assertJsonPath('data.0.suggestion', $urn);
    }

    private function urnOf(Publication|Galley|Issue $item): ?string
    {
        return $item->fresh()?->getAttribute('urn');
    }

    private function actAs(User $user): void
    {
        $this->actingAs($user, 'web')->withHeader('Origin', config('app.url'));
    }
}
