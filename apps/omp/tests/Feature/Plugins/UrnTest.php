<?php

namespace Tests\Feature\Plugins;

use App\Models\Chapter;
use App\Models\PublicationFormat;
use Pkp\Core\Plugins\PluginManager;
use Tests\TestCase;

/** URNs of a press. What is the same everywhere, such as the check number, is tested in OJS. */
final class UrnTest extends TestCase
{
    private const string PREFIX = 'urn:nbn:de:0000-';

    private Chapter $chapter;

    private PublicationFormat $format;

    private int $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->chapter = $this->addChapter('Moss in spring');
        $this->format = $this->addFormat('PDF');
        $this->as($this->manager);
        $this->file = $this->addFile('galley', 'Moss.pdf', ['publicationFormatId' => $this->format->id]);
        app(PluginManager::class)->settings('urn', $this->press)->setEnabled(true);
        $this->configure([]);
    }

    public function test_each_kind_has_the_pattern_of_version_3(): void
    {
        $book = "mp.{$this->submission->id}";

        $this->assertUrnsAre([$book, "$book.c{$this->chapter->id}", "$book.{$this->format->id}", "$book.$this->file"]);
    }

    /** A file knows its format, which version 3 did not find. */
    public function test_a_press_can_have_patterns_of_its_own(): void
    {
        $this->configure(['urn_suffix' => 'pattern', 'book_pattern' => 'b%m', 'chapter_pattern' => '%m/%c', 'format_pattern' => 'f%f', 'file_pattern' => '%f/%s']);

        $this->assertUrnsAre(["b{$this->submission->id}", "{$this->submission->id}/{$this->chapter->id}", "f{$this->format->id}", "{$this->format->id}/$this->file"]);
    }

    public function test_it_is_kept_with_the_item(): void
    {
        $urn = self::PREFIX."mp.{$this->submission->id}.c{$this->chapter->id}";

        $this->postJson($this->url("identifiers/chapter/{$this->chapter->id}/urn/assign"))->assertOk()
            ->assertJsonPath('data.value', $urn)->assertJsonPath('data.url', "https://resolver.example/$urn");
        $this->assertDatabaseHas('submission_chapter_settings', ['chapter_id' => $this->chapter->id, 'setting_name' => 'pub-id::other::urn', 'setting_value' => $urn]);
    }

    public function test_editors_see_before_publishing_what_has_none(): void
    {
        $this->postJson($this->url("identifiers/chapter/{$this->chapter->id}/urn/assign"))->assertOk();
        $this->addFormat('EPUB');

        $this->getJson($this->toPublication('publishing'))->assertOk()->assertJsonPath('data.identifiers', [
            ['title' => 'URN', 'item' => 'Monograph', 'value' => null],
            ['title' => 'URN', 'item' => 'Moss in spring', 'value' => self::PREFIX."mp.{$this->submission->id}.c{$this->chapter->id}"],
            ['title' => 'URN', 'item' => 'PDF', 'value' => null],
            ['title' => 'URN', 'item' => 'PDF / Moss.pdf', 'value' => null],
            ['title' => 'URN', 'item' => 'EPUB', 'value' => null],
        ]);
    }

    /** Only what was assigned. Version 3 names in OAI what nobody has given out yet. */
    public function test_readers_and_harvesters_learn_it(): void
    {
        $this->postJson($this->toPublication('publish'), ['versionStage' => 'versionOfRecord', 'isMinor' => false])->assertOk();
        $urn = fn (string $end) => self::PREFIX."mp.{$this->submission->id}$end";
        $book = "/moss/catalog/book/{$this->submission->id}";
        $record = '/moss/oai?verb=ListRecords&metadataPrefix=oai_dc';
        $this->guest()->get($book)->assertOk()->assertDontSee(self::PREFIX);
        $this->get($record)->assertOk()->assertDontSee(self::PREFIX);

        $this->as($this->manager);
        foreach (["publication/{$this->publication()->id}", "representation/{$this->format->id}"] as $item) {
            $this->postJson($this->url("identifiers/$item/urn/assign"))->assertOk();
        }
        $this->guest()->get($book)->assertOk()->assertSee("<a href=\"https://resolver.example/{$urn(".{$this->format->id}")}\">", false);
        $this->get($record)->assertOk()
            ->assertSee("<dc:identifier>{$urn(".{$this->format->id}")}</dc:identifier>", false)->assertSee("<dc:relation>{$urn('')}</dc:relation>", false);
    }

    /** Files as well, which version 3 refused if nothing else was chosen. */
    public function test_one_kind_is_enough(): void
    {
        $url = $this->url('plugins/urn/settings');
        $none = ['forBooks' => false, 'forChapters' => false, 'forFormats' => false, 'forFiles' => false];

        $this->patchJson($url, $none)->assertJsonValidationErrors('forBooks');
        $this->patchJson($url, [...$none, 'forFiles' => true])->assertOk();
        $this->getJson($this->url('identifiers'))->assertOk()->assertJsonPath('data.0.kinds', ['file']);
        $this->getJson($this->url('me'))->assertOk()->assertJsonPath('data.context.features.identifiers', true);
    }

    public function test_settings_stay_where_version_3_keeps_them(): void
    {
        $url = $this->url('plugins/urn/settings');

        $this->patchJson($url, ['urnSuffix' => 'pattern'])->assertJsonValidationErrors(['bookPattern', 'chapterPattern', 'formatPattern', 'filePattern']);
        // The symbols of a journal.
        $this->patchJson($url, ['chapterPattern' => '%j.%a'])->assertJsonValidationErrors('chapterPattern');
        $this->patchJson($url, ['urnSuffix' => 'pattern', 'bookPattern' => '%m', 'chapterPattern' => '%c', 'formatPattern' => '%f', 'filePattern' => '%s'])->assertOk();

        foreach (['urnPublicationSuffixPattern' => '%m', 'urnChapterSuffixPattern' => '%c', 'urnRepresentationSuffixPattern' => '%f', 'urnSubmissionFileSuffixPattern' => '%s', 'enableSubmissionFileURN' => '1'] as $name => $value) {
            $this->assertDatabaseHas('plugin_settings', ['plugin_name' => 'urnpubidplugin', 'context_id' => $this->press->id, 'setting_name' => $name, 'setting_value' => $value]);
        }
    }

    public function test_it_speaks_of_books(): void
    {
        $this->assertStringContainsString('%s for the file id', __('plugins.pubIds.urn.manager.settings.urnSuffixPattern'));
        $this->assertStringContainsString('publication formats', __('plugins.pubIds.urn.description'));
        $this->assertSame('Monographien', __('plugins.pubIds.urn.manager.settings.enablePublicationURN', locale: 'de'));
        $this->assertSame('plugins.pubIds.urn.editor.missingIssue', __('plugins.pubIds.urn.editor.missingIssue'));
    }

    /** @param array<string, mixed> $settings */
    private function configure(array $settings): void
    {
        app(PluginManager::class)->settings('urn', $this->press)->update([
            'for_books' => true, 'for_chapters' => true, 'for_formats' => true, 'for_files' => true, 'urn_prefix' => self::PREFIX,
            'urn_suffix' => 'default', 'urn_check_no' => false, 'urn_resolver' => 'https://resolver.example/', ...$settings,
        ]);
    }

    /** @param array{string, string, string, string} $suffixes of the book, the chapter, the format and the file */
    private function assertUrnsAre(array $suffixes): void
    {
        $items = ["publication/{$this->publication()->id}", "chapter/{$this->chapter->id}", "representation/{$this->format->id}", "file/$this->file"];

        $this->assertSame(array_map(fn (string $suffix) => self::PREFIX.$suffix, $suffixes), array_map(
            fn (string $item) => $this->getJson($this->url("identifiers/$item"))->assertOk()->json('data.0.suggestion'), $items,
        ));
    }
}
