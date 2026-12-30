<?php

namespace Tests\Feature;

use App\Enums\UsageType;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Funder;
use Pkp\Core\Models\Genre;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\SubmissionMetric;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Galleys\Galley;
use Tests\PostsPreprints;
use Tests\TestCase;

/** The page of a preprint has a place for each thing, and none for what there is not. */
final class PreprintPageTest extends TestCase
{
    use PostsPreprints;

    private Submission $moss;

    private Publication $publication;

    protected function setUp(): void
    {
        parent::setUp();
        $this->moss = $this->preprint('Moss', '2026-02-01');
        $this->publication = $this->moss->currentPublication;
    }

    public function test_it_shows_what_there_is(): void
    {
        $parts = [
            '<h2 class="subtitle">', '<ul class="authors">', '<section class="item doi">', '<section class="item keywords">', '<h2 class="label">Abstract</h2>',
            '<h2 class="label">Plain Language Summary</h2>', '<div class="item cover_image">', '<ul class="value galleys_links">', '<ul class="value supplementary_galleys_links">',
            '<div class="item categories">', 'id="data-availability-statement"', 'id="funding-statement"', 'id="funding-data"', '<div class="item copyright">',
        ];
        $shown = fn () => array_values(array_filter($parts, fn (string $part) => str_contains($this->page(), $part)));
        $this->publication->update(['abstract' => null]);
        $this->assertSame([], $shown());

        $this->publication->update([
            'subtitle' => ['en' => 'A handbook'], 'abstract' => ['en' => '<p>Moss is green.</p>'], 'plain_language_summary' => ['en' => '<p>Green.</p>'],
            'keywords' => ['en' => [['name' => 'green']]], 'license_url' => 'https://example.org/licence', 'doi_id' => Doi::create(['context_id' => $this->server->id, 'doi' => '10.1234/moss'])->id,
            'cover_image' => ['en' => ['uploadName' => 'moss.png', 'altText' => 'Moss']],
            'data_availability' => ['en' => '<p>On request.</p>'], 'funding_statement' => ['en' => '<p>By the wood.</p>'],
        ]);
        Contributor::factory()->for($this->publication)->create(['given_name' => ['en' => 'Ambrose'], 'family_name' => ['en' => 'Vexley']]);
        Funder::factory()->for($this->moss)->create();
        $this->publication->categories()->attach($this->category('mosses', ['parent_id' => $this->category('biology')->id]));
        $this->addGalleyOf('PDF', isSupplementary: false);
        $this->addGalleyOf('Data', isSupplementary: true);
        $this->assertSame($parts, $shown());

        $this->guest()->get($this->address())->assertSee('/moss/en/preprints/category/mosses"', false)->assertSee('Biology > Mosses');
    }

    public function test_its_categories_stand_in_the_order_of_the_alphabet(): void
    {
        foreach (['Zoology', 'Écologie', 'part 10', 'Part 2'] as $number => $title) {
            $this->publication->categories()->attach($this->category("category-$number", ['title' => ['en' => $title]]));
        }

        $this->guest()->get($this->address())->assertSeeInOrder(['<div class="item categories">', 'Écologie', 'Part 2', 'part 10', 'Zoology'], false);
    }

    public function test_readers_are_told_of_a_newer_version(): void
    {
        $this->publication->update(['version_stage' => 'AO', 'version_major' => 1, 'version_minor' => 0]);
        $this->guest()->get($this->address())->assertOk()->assertSee('2026-02-01 (Author&#039;s Original 1.0)', false)->assertDontSee('cmp_notification', false);
        $newer = Publication::factory()->for($this->moss)->create(['status' => PublicationStatus::Published, 'date_published' => '2026-03-01', 'section_id' => $this->publication->section_id, 'version_stage' => 'AO', 'version_major' => 2, 'version_minor' => 0]);
        $this->moss->update(['current_publication_id' => $newer->id]);

        $this->get($this->address())->assertOk()->assertDontSee('cmp_notification', false)->assertSee("/version/{$this->publication->id}\"", false);
        $this->get("{$this->address()}/version/{$this->publication->id}")->assertOk()
            ->assertSeeText('This is an outdated version published on 2026-02-01. Read the most recent version.')->assertSee('href="http://localhost/moss/en/preprint/view/'.$this->moss->id.'"', false);
    }

    public function test_only_who_works_on_it_sees_it_before_it_is_posted(): void
    {
        $this->publication->update(['status' => PublicationStatus::Queued, 'date_published' => null]);
        $this->guest()->get($this->address())->assertNotFound();

        $this->as($this->manager)->get($this->address())->assertOk()
            ->assertSee("/moss/en/dashboard/editorial?workflowSubmissionId&#61;{$this->moss->id}\"", false)
            ->assertDontSee('<div class="item published">', false);
    }

    public function test_the_chart_counts_the_downloads(): void
    {
        $this->travelTo('2026-03-15');
        $this->addViews(UsageType::Galley, '2026-02-03', 3);
        $this->addViews(UsageType::Galley, '2026-02-20', 4);
        $this->addViews(UsageType::Galley, '2026-03-01', 5);
        $this->addViews(UsageType::Preprint, '2026-03-01', 100);
        $this->setStatistics('none');
        $this->assertStringNotContainsString('usageStatsGraph', $this->page());

        $this->setStatistics('bar');
        $this->assertMatchesRegularExpression('~data-downloads="\[[0,]*7,5\]"~', html_entity_decode($this->page()));
    }

    private function address(): string
    {
        return "/moss/preprint/view/{$this->moss->id}";
    }

    private function page(): string
    {
        return (string) $this->guest()->get($this->address())->assertOk()->getContent();
    }

    private function setStatistics(string $shape): void
    {
        app(PluginManager::class)->settings('default', $this->server)->update(['display_stats' => $shape]);
    }

    private function addViews(UsageType $type, string $date, int $times): void
    {
        SubmissionMetric::factory()->create(['context_id' => $this->server->id, 'submission_id' => $this->moss->id, 'assoc_type' => $type, 'date' => $date, 'metric' => $times]);
    }

    private function addGalleyOf(string $label, bool $isSupplementary): void
    {
        $genre = Genre::query()->where('context_id', $this->server->id)->where('supplementary', $isSupplementary)->where('dependent', false)->firstOrFail();
        $file = SubmissionFile::factory()->for($this->moss)->create(['file_stage' => FileStage::Galley, 'genre_id' => $genre->genre_id]);
        Galley::create(['publication_id' => $this->publication->id, 'label' => $label, 'locale' => 'en', 'is_approved' => true, 'seq' => 1, 'submission_file_id' => $file->submission_file_id]);
    }
}
