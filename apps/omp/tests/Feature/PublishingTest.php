<?php

namespace Tests\Feature;

use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\SubmissionFile;
use Tests\TestCase;

final class PublishingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->submission->update(['stage_id' => WorkflowStage::Production]);
        $this->publication()->update(['abstract' => ['en' => '<p>Moss is green.</p>']]);
    }

    public function test_p6_a_book_is_published_without_an_issue(): void
    {
        $this->as($this->manager)->getJson($this->toPublication('publishing'))->assertOk()
            ->assertJsonPath('data.outcome', 'published')->assertJsonPath('data.can.publish', true)->assertJsonMissing(['issue']);
        $this->postJson($this->toPublication('publish'), ['versionStage' => 'versionOfRecord', 'isMinor' => false])->assertOk()->assertJsonPath('data.status', 'published');

        $this->submission->refresh();
        $this->assertSame([WorkflowStage::Done, SubmissionStatus::Published], [$this->submission->stage_id, $this->submission->status]);
        $this->assertNotNull($this->publication()->date_published);
    }

    public function test_a_version_that_nobody_has_numbered_says_which_number_it_gets(): void
    {
        $this->as($this->manager);
        $this->getJson($this->toPublication('publishing'))->assertOk()
            ->assertJsonPath('data.needsDetails', false)->assertJsonPath('data.versionNameToCome', 'Version of Record 1.0');
        $this->postJson($this->toPublication('publish'))->assertOk();

        $publication = $this->publication();
        $this->assertSame([VersionStage::VersionOfRecord, 1, 0], [$publication->version_stage, $publication->version_major, $publication->version_minor]);
        $this->getJson($this->toPublication('publishing'))->assertOk()->assertJsonPath('data.versionNameToCome', null);
    }

    public function test_a_second_version_under_review_needs_no_review_of_its_own(): void
    {
        $first = $this->publication();
        ReviewRound::factory()->for($this->submission)->create(['publication_id' => $first->id]);
        $this->as($this->manager)->postJson($this->toPublication('publish'), ['versionStage' => 'versionOfRecord', 'isMinor' => false])->assertOk();

        $id = $this->postJson($this->toPublication('versions'), ['versionStage' => 'underReview', 'isMinor' => false])->assertCreated()->json('data.id');
        $this->getJson($this->to("publications/$id/publishing"))->assertOk()->assertJsonPath('data.can.publish', true)->assertJsonPath('data.problems', []);
        $this->postJson($this->to("publications/$id/publish"))->assertOk()->assertJsonPath('data.status', 'published');
    }

    public function test_a_book_of_before_gets_the_publisher_with_a_command(): void
    {
        $this->press->update(['publisher' => 'Moss Press', 'location' => 'Reykjavik', 'code_type' => '16', 'code_value' => '0000 0001 2150 090X']);
        $book = $this->publication();
        $book->update(['status' => PublicationStatus::Published, 'date_published' => '2012-03-01']);

        $this->artisan("omp:identity moss --submission=$book->submission_id --set=publisherLocation=Oslo --set=codeType= --force")->assertSuccessful();

        $this->assertSame(['Moss Press', 'Oslo', null, '0000 0001 2150 090X'], [$book->refresh()->publisher, $book->publisher_location, $book->code_type, $book->code_value]);

        $this->artisan("omp:identity moss --submission=$book->submission_id --set=codeType=ZZ --force")->expectsOutputToContain('[codeType=ZZ]')->assertExitCode(2);
    }

    public function test_p6_a_new_version_gets_copies_of_the_chapters_and_formats(): void
    {
        $authors = Contributor::factory(2)->create(['publication_id' => $this->publication()->id]);
        $chapter = $this->addChapter('Moss', $authors[1], $authors[0]);
        $format = $this->addFormat('PDF');
        $this->as($this->manager);
        $this->addFile('galley', 'Whole.pdf', ['publicationFormatId' => $format->id]);
        $this->addFile('galley', 'Moss.pdf', ['publicationFormatId' => $format->id, 'chapterId' => $chapter->id]);
        $this->postJson($this->toPublication('publish'), ['versionStage' => 'versionOfRecord', 'isMinor' => false])->assertOk();

        $new = Publication::find($this->postJson($this->toPublication('versions'), ['versionStage' => 'versionOfRecord', 'isMinor' => false])->assertCreated()->json('data.id'));

        $copy = $new->chapters()->sole();
        $this->assertSame([$chapter->id, 'Moss'], [$copy->source_chapter_id, (string) $copy->title]);
        $this->assertSame(
            [$authors[1]->family_name->in('en'), $authors[0]->family_name->in('en')],
            $copy->authors->map(fn (Contributor $author) => $author->family_name->in('en'))->all(),
        );
        $this->assertSame([$new->id], $copy->authors->pluck('publication_id')->unique()->all());

        $files = $new->publicationFormats()->sole()->files;
        $this->assertSame(['Whole.pdf', 'Moss.pdf'], $files->map(fn (SubmissionFile $file) => (string) $file->name)->all());
        $this->assertSame([null, $copy->id], $files->pluck('chapter_id')->all());
        $this->assertSame(['openAccess'], $files->pluck('sales_type')->unique()->all());

        // The old one is as it was.
        $this->assertCount(2, $format->files()->get());
        $this->assertSame($chapter->id, $format->files()->get()->pluck('chapter_id')->last());
        $this->deleteJson($this->to("publications/$new->id"))->assertNoContent();
        $this->assertSame(2, SubmissionFile::query()->count());
    }
}
