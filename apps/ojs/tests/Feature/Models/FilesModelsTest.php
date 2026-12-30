<?php

namespace Tests\Feature\Models;

use App\Enums\IssueAccess;
use App\Models\Issue;
use App\Models\IssueFile;
use Carbon\CarbonImmutable;
use Pkp\Core\Enums\DoiStatus;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\GenreCategory;
use Pkp\Core\Enums\LibraryFileType;
use Pkp\Core\Enums\MediaVariant;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\AutomaticAssignment;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Genre;
use Pkp\Core\Models\LibraryFile;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\StoredFile;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\TemporaryFile;
use Pkp\Core\Models\User;
use Pkp\Core\Models\VariantGroup;
use Pkp\Core\Support\AssocType;
use Pkp\Galleys\Galley;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class FilesModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_columns_have_their_types(): void
    {
        $genre = Genre::factory()->create(['category' => GenreCategory::Artwork, 'supports_file_variants' => true])->refresh();
        $this->assertSame([GenreCategory::Artwork, true, true, false], [$genre->category, $genre->supports_file_variants, $genre->enabled, $genre->required]);

        $issue = Issue::factory()->published()->create(['access_status' => IssueAccess::Subscription])->refresh();
        $this->assertSame([IssueAccess::Subscription, true, false], [$issue->access_status, $issue->published, $issue->show_title]);
        $this->assertInstanceOf(CarbonImmutable::class, $issue->date_published);
        $this->assertInstanceOf(CarbonImmutable::class, $issue->last_modified);

        $file = SubmissionFile::factory()->inStage(FileStage::Media)->create(['variant_type' => MediaVariant::HighResolution])->refresh();
        $this->assertSame([FileStage::Media, MediaVariant::HighResolution, null], [$file->file_stage, $file->variant_type, $file->viewable]);
        $this->assertInstanceOf(CarbonImmutable::class, $file->created_at);

        $this->assertSame(LibraryFileType::Other, LibraryFile::factory()->create()->refresh()->type);
        $this->assertInstanceOf(CarbonImmutable::class, TemporaryFile::factory()->create()->refresh()->date_uploaded);
        $this->assertSame(DoiStatus::Unregistered, (new Doi)->status);
    }

    public function test_every_model_knows_its_number_in_the_morph_map(): void
    {
        foreach (AssocType::models() as $number => $class) {
            $this->assertSame($number, (new $class)->getMorphClass());
        }
    }

    public function test_submission_file_keeps_its_history(): void
    {
        $file = SubmissionFile::factory()->create();
        $first = $file->file_id;
        $file->update(['name' => ['en' => 'renamed.pdf']]);
        $this->assertCount(1, $file->revisions()->get());

        $second = StoredFile::factory()->create()->id;
        $file->update(['file_id' => $second]);
        $this->assertSame([$second, $first], $file->revisions()->pluck('file_id')->all());

        $file->update(['file_id' => $first]);
        $this->assertCount(2, $file->revisions()->get());
        $this->assertCount(1, StoredFile::find($first)->submissionFiles);
        $this->assertCount(1, StoredFile::find($second)->revisions);
    }

    public function test_files_know_what_they_are_attached_to(): void
    {
        $galley = Galley::factory()->create();
        $html = $galley->submissionFile;
        $image = SubmissionFile::factory()->for($html->submission)->for($html, 'owner')->inStage(FileStage::Dependent)->create();

        $this->assertTrue($html->owner->is($galley));
        $this->assertTrue($html->galleys->sole()->is($galley));
        $this->assertTrue($image->refresh()->owner->is($html));
        $this->assertSame(515, $image->assoc_type);
        $this->assertTrue($html->dependentFiles->sole()->is($image));

        $owners = SubmissionFile::with('owner')->inStage(FileStage::Dependent, FileStage::Galley)->orderBy('submission_file_id')->get()->pluck('owner');
        $this->assertInstanceOf(Galley::class, $owners[0]);
        $this->assertInstanceOf(SubmissionFile::class, $owners[1]);
    }

    public function test_review_files(): void
    {
        $review = ReviewAssignment::factory()->create();
        $file = SubmissionFile::factory()->for($review->submission)->inStage(FileStage::ReviewFile)->create();
        $attachment = SubmissionFile::factory()->for($review->submission)->for($review, 'owner')->inStage(FileStage::ReviewAttachment)->create();

        $file->reviewRounds()->attach($review->review_round_id, ['submission_id' => $file->submission_id, 'stage_id' => WorkflowStage::Review->value]);
        $review->files()->attach($file);

        $this->assertTrue(ReviewRound::find($review->review_round_id)->files->sole()->is($file));
        $this->assertTrue($file->reviewAssignments->sole()->is($review));
        $this->assertTrue($review->attachments->sole()->is($attachment));
    }

    public function test_only_markup_has_dependent_files(): void
    {
        $html = StoredFile::factory()->create(['mimetype' => 'text/html']);

        $this->assertTrue(SubmissionFile::factory()->inStage(FileStage::Galley)->create(['file_id' => $html->id])->supportsDependentFiles());
        $this->assertFalse(SubmissionFile::factory()->inStage(FileStage::Dependent)->create(['file_id' => $html->id])->supportsDependentFiles());
        $this->assertFalse(SubmissionFile::factory()->inStage(FileStage::Galley)->create()->supportsDependentFiles());
    }

    public function test_relations_of_submission_and_publication(): void
    {
        $submission = Submission::factory()->create();
        $publication = $submission->currentPublication;
        $second = Galley::factory()->for($publication)->create(['seq' => 2]);
        $first = Galley::factory()->for($publication)->remote()->create(['seq' => 1]);
        $media = SubmissionFile::factory()->for($submission)->for($publication, 'owner')->inStage(FileStage::Media)->for(VariantGroup::factory())->create();
        $doi = Doi::factory()->for($submission->context)->create();
        $publication->update(['doi_id' => $doi->id]);
        LibraryFile::factory()->for($submission->context)->for($submission)->create();

        $this->assertSame([$first->id, $second->id], $publication->galleys->modelKeys());
        $this->assertSame([true, false], $publication->galleys->map->isRemote()->all());
        $this->assertTrue($publication->files->sole()->is($media));
        $this->assertTrue($media->variantGroup->submissionFiles->sole()->is($media));
        $this->assertCount(2, $submission->files);
        $this->assertTrue(Publication::find($publication->id)->doi->is($doi));
        $this->assertTrue($doi->publications->sole()->is($publication));
        $this->assertCount(1, $submission->libraryFiles);
        $this->assertCount(0, $submission->context->libraryFiles()->get());
    }

    public function test_automatic_assignments_of_sections_and_categories(): void
    {
        $category = Category::factory()->create();
        $ofCategory = AutomaticAssignment::factory()->forCategory($category)->create();
        $ofSection = AutomaticAssignment::factory()->create();

        $this->assertInstanceOf(Section::class, $ofSection->area);
        $this->assertSame($ofSection->context_id, $ofSection->area->journal_id);
        $this->assertTrue($ofSection->area->automaticAssignments->sole()->is($ofSection));
        $this->assertTrue($category->automaticAssignments->sole()->is($ofCategory));
        $this->assertTrue(User::find($ofCategory->user_id)->automaticAssignments->sole()->is($ofCategory));
        $this->assertTrue($ofCategory->userGroup->automaticAssignments->sole()->is($ofCategory));
        $this->assertTrue($ofCategory->context->automaticAssignments->sole()->is($ofCategory));
    }

    public function test_issues_are_ordered_by_hand_then_newest_first(): void
    {
        $journal = Journal::factory()->create();
        $issue = fn (int $year) => Issue::factory()->for($journal)->create(['published' => true, 'date_published' => "$year-01-01"])->id;
        [$a, $b, $c, $d] = [$issue(2001), $issue(2002), $issue(2003), $issue(2004)];

        $this->assertSame([$d, $c, $b, $a], $journal->issues()->published()->ordered()->pluck('issue_id')->all());

        $journal->customIssueOrder()->sync([$a => ['seq' => 1], $c => ['seq' => 2], $b => ['seq' => 3]]);
        $this->assertSame([$d, $a, $c, $b], $journal->issues()->ordered()->pluck('issue_id')->all());
        $this->assertSame([$a, $c, $b], $journal->customIssueOrder->modelKeys());
    }

    public function test_section_order_of_an_issue(): void
    {
        $issue = Issue::factory()->create();
        [$a, $b] = Section::factory()->for($issue->context)->count(2)->create()->modelKeys();
        $issue->customSectionOrder()->sync([$a => ['seq' => 2], $b => ['seq' => 1]]);

        $this->assertSame([$b, $a], $issue->customSectionOrder->modelKeys());
    }

    public function test_identification_of_an_issue(): void
    {
        $issue = Issue::factory()->make(['volume' => 1, 'number' => '2', 'year' => 2014, 'title' => ['en' => 'Trees']]);
        $this->assertSame('Vol. 1 No. 2 (2014)', $issue->identification('en'));

        $issue->show_title = true;
        $this->assertSame('Vol. 1 No. 2 (2014): Trees', $issue->identification('en'));

        $issue->fill(['show_volume' => false, 'show_number' => false]);
        $this->assertSame('2014: Trees', $issue->identification('en'));

        $issue->fill(['show_year' => false]);
        $this->assertSame('Trees', $issue->identification('en'));
        $this->assertSame('', $issue->series('en'));

        $issue->show_title = false;
        $this->assertSame('Vol. 1 No. 2 (2014)', $issue->identification('en'));
    }

    public function test_open_access_of_an_issue(): void
    {
        $issue = Issue::factory()->make(['access_status' => IssueAccess::Subscription]);
        $this->assertFalse($issue->isOpenAccess());
        $this->assertFalse($issue->fill(['open_access_date' => now()->addDay()])->isOpenAccess());
        $this->assertTrue($issue->fill(['open_access_date' => now()->subDay()])->isOpenAccess());
        $this->assertTrue($issue->fill(['access_status' => IssueAccess::Open, 'open_access_date' => null])->isOpenAccess());
    }

    public function test_url_id_is_the_path_or_the_id(): void
    {
        $plain = Issue::factory()->create();
        $named = Issue::factory()->create(['url_path' => 'spring']);

        $this->assertSame([(string) $plain->id, 'spring'], [$plain->urlId(), $named->urlId()]);
        $this->assertTrue(Issue::whereUrlId('spring')->sole()->is($named));
        $this->assertTrue(Issue::whereUrlId((string) $plain->id)->sole()->is($plain));
        $this->assertNull(Issue::whereUrlId('99999999999999999999999')->first());
    }

    public function test_dois(): void
    {
        $this->assertSame('https://doi.org/10.1234/a%20b%3cc%3e%23', (new Doi(['doi' => '10.1234/a b<c>#']))->url());

        foreach (DoiStatus::cases() as $status) {
            Doi::factory()->create(['status' => $status]);
        }

        $this->assertEqualsCanonicalizing(DoiStatus::depositable(), Doi::depositable()->pluck('status')->all());
    }

    public function test_paths_on_the_private_disk(): void
    {
        $file = IssueFile::factory()->create(['file_name' => 'a.pdf']);
        $this->assertSame("journals/{$file->issue->journal_id}/issues/{$file->issue_id}/public/a.pdf", $file->path());
        $this->assertSame('contexts/3/library/b.pdf', (new LibraryFile(['context_id' => 3, 'file_name' => 'b.pdf']))->path());
        $this->assertSame('temp/c.pdf', (new TemporaryFile(['file_name' => 'c.pdf']))->path());
    }
}
