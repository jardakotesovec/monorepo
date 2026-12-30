<?php

namespace Tests\Feature;

use App\Models\Chapter;
use Pkp\Core\Models\Contributor;
use Tests\TestCase;

final class ChapterApiTest extends TestCase
{
    public function test_p4_chapters_are_added_changed_and_deleted(): void
    {
        [$ada, $bert] = Contributor::factory(2)->create(['publication_id' => $this->publication()->id]);
        $this->as($this->editor);

        $first = $this->postJson($this->toPublication('chapters'), ['title' => ['en' => 'Moss'], 'pages' => '1-20', 'contributorIds' => [$bert->id, $ada->id]])
            ->assertCreated()
            ->assertJsonPath('data.fullTitle', 'Moss')
            ->assertJsonPath('data.authors.*.id', [$bert->id, $ada->id])
            ->assertJsonPath('data.can', ['update' => true, 'delete' => true])
            ->json('data.id');
        $second = $this->postJson($this->toPublication('chapters'), ['title' => ['en' => 'Liverworts'], 'subtitle' => ['en' => 'And friends']])->assertCreated()->json('data.id');
        $this->getJson($this->toPublication('chapters'))->assertOk()->assertJsonPath('data.*.id', [$first, $second]);

        $this->patchJson($this->toPublication("chapters/$first"), ['title' => ['en' => 'Mosses'], 'contributorIds' => [$ada->id]])
            ->assertOk()->assertJsonPath('data.title.en', 'Mosses')->assertJsonPath('data.pages', '1-20')->assertJsonPath('data.authors.*.id', [$ada->id]);
        $this->putJson($this->toPublication('chapters/order'), ['chapterIds' => [$second, $first]])->assertNoContent();
        $this->getJson($this->toPublication('chapters'))->assertJsonPath('data.*.id', [$second, $first]);

        $this->deleteJson($this->toPublication("chapters/$second"))->assertNoContent();
        $this->assertSame([$first], Chapter::query()->pluck('chapter_id')->all());
    }

    public function test_p4_authors_of_a_chapter_are_contributors_of_the_same_version(): void
    {
        $other = Contributor::factory()->create();

        $this->as($this->editor)->postJson($this->toPublication('chapters'), ['title' => ['en' => 'Moss'], 'contributorIds' => [$other->id]])->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['contributorIds.0']]);
        $this->postJson($this->toPublication('chapters'), ['pages' => '1'])->assertUnprocessable()->assertJsonStructure(['errors' => ['title.en']]);
    }

    public function test_p4_who_can_change_the_version_can_change_its_chapters(): void
    {
        $chapter = $this->addChapter('Moss');
        $stranger = $this->person('Sam', 'Stranger', 'sectionEditor');

        $this->as($this->author)->getJson($this->toPublication('chapters'))->assertOk()
            ->assertJsonPath('data.0.can', ['update' => false, 'delete' => false]);
        $this->patchJson($this->toPublication("chapters/$chapter->id"), ['pages' => '7'])->assertForbidden();
        $this->as($stranger)->getJson($this->toPublication('chapters'))->assertForbidden();
        $this->postJson($this->toPublication('chapters'), ['title' => ['en' => 'Mine']])->assertForbidden();

        // While it is a draft, it is the author's.
        $this->submission->stageAssignments()->where('user_id', $this->author->id)->update(['can_change_metadata' => true]);
        $this->submission->update(['submission_progress' => 'start', 'date_submitted' => null]);
        $this->as($this->author)->patchJson($this->toPublication("chapters/$chapter->id"), ['pages' => '7'])->assertOk();
    }

    /** A file has one chapter at most. */
    public function test_a_chapter_takes_files_of_the_formats(): void
    {
        [$moss, $fern] = [$this->addChapter('Moss'), $this->addChapter('Fern')];
        $format = $this->addFormat('PDF');
        $this->as($this->manager);
        [$one, $two] = array_map(fn (string $name) => $this->addFile('galley', $name, ['publicationFormatId' => $format->id, 'chapterId' => $fern->id]), ['One.pdf', 'Two.pdf']);
        $manuscript = $this->addFile('submission', 'Draft.pdf');
        $chapters = fn () => $this->getJson($this->toPublication('publicationFormats'))->json('data.0.files.*.chapterId');

        $this->patchJson($this->toPublication("chapters/$moss->id"), ['fileIds' => [$one]])->assertOk();
        $this->assertSame([$moss->id, $fern->id], $chapters());
        $this->patchJson($this->toPublication("chapters/$fern->id"), ['fileIds' => [$one]])->assertOk();
        $this->assertSame([$fern->id, null], $chapters());
        $this->patchJson($this->toPublication("chapters/$fern->id"), ['pages' => '7'])->assertOk();
        $this->assertSame([$fern->id, null], $chapters());

        $this->patchJson($this->toPublication("chapters/$fern->id"), ['fileIds' => [$two, $manuscript]])->assertJsonValidationErrors('fileIds.1');
    }

    public function test_a_book_with_many_chapters_and_files_needs_no_more_queries(): void
    {
        $contributor = Contributor::factory()->create(['publication_id' => $this->publication()->id]);
        $format = $this->addFormat('PDF');
        $this->as($this->manager);
        $add = fn (string $title) => $this->addFile('galley', "$title.pdf", ['publicationFormatId' => $format->id, 'chapterId' => $this->addChapter($title, $contributor)->id]);
        $add('Moss');

        foreach (['chapters', 'publicationFormats', 'publishing'] as $part) {
            $this->assertSameQueries($this->toPublication($part), fn () => array_map($add, ['Fern', 'Lichen', 'Agate']));
        }
    }

    public function test_the_version_says_whether_chapters_and_formats_have_publisher_ids(): void
    {
        $this->as($this->editor)->getJson($this->toPublication())->assertJsonPath('data.requirements.chapterPublisherId', false)->assertJsonPath('data.requirements.formatPublisherId', false);
        $this->press->update(['enable_publisher_id' => ['chapter', 'representation']]);
        $this->getJson($this->toPublication())->assertJsonPath('data.requirements.chapterPublisherId', true)->assertJsonPath('data.requirements.formatPublisherId', true)
            ->assertJsonPath('data.requirements.publisherId', false);
    }

    public function test_p4_a_chapter_of_another_version_is_not_found(): void
    {
        $chapter = Chapter::create(['publication_id' => Contributor::factory()->create()->publication_id, 'title' => ['en' => 'Elsewhere'], 'seq' => 1]);

        $this->as($this->editor)->getJson($this->toPublication("chapters/$chapter->id"))->assertNotFound();
    }
}
