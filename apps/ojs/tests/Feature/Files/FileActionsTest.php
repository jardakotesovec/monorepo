<?php

namespace Tests\Feature\Files;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Pkp\Core\Actions\Files\AddSubmissionFile;
use Pkp\Core\Actions\Files\CopySubmissionFile;
use Pkp\Core\Actions\Files\CreateSubmissionFile;
use Pkp\Core\Actions\Files\DeleteSubmissionFile;
use Pkp\Core\Actions\Files\LinkMediaVariants;
use Pkp\Core\Actions\Files\ReviseSubmissionFile;
use Pkp\Core\Actions\Files\UpdateSubmissionFile;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\MediaVariant;
use Pkp\Core\Events\SubmissionFileAdded;
use Pkp\Core\Events\SubmissionFileDeleted;
use Pkp\Core\Events\SubmissionFileRevised;
use Pkp\Core\Events\SubmissionFileUpdated;
use Pkp\Core\Models\Note;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\StoredFile;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\TemporaryFile;
use Pkp\Core\Models\User;
use Pkp\Core\Models\VariantGroup;
use Pkp\Galleys\Galley;
use RuntimeException;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class FileActionsTest extends TestCase
{
    use RefreshDatabase;

    private Submission $submission;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Event::fake([SubmissionFileAdded::class, SubmissionFileRevised::class, SubmissionFileUpdated::class, SubmissionFileDeleted::class]);
        $this->createSite();
        $this->submission = Submission::factory()->create();
        $this->user = User::factory()->create();
    }

    public function test_every_change_is_announced(): void
    {
        $file = app(AddSubmissionFile::class)->handle($this->submission, $this->upload(), FileStage::Submission, $this->user);
        Event::assertDispatched(SubmissionFileAdded::class, fn ($event) => $event->file->is($file) && $event->actor->is($this->user));

        app(UpdateSubmissionFile::class)->handle($file, ['caption' => 'Figure'], $this->user);
        app(UpdateSubmissionFile::class)->handle($file, ['caption' => 'Figure'], $this->user);
        Event::assertDispatchedTimes(SubmissionFileUpdated::class, 1);

        app(ReviseSubmissionFile::class)->handle($file, $this->upload(), null);
        Event::assertDispatched(SubmissionFileRevised::class, fn ($event) => $event->actor === null);

        app(DeleteSubmissionFile::class)->handle($file, $this->user);
        Event::assertDispatched(SubmissionFileDeleted::class, fn ($event) => $event->file->id === $file->id);
    }

    public function test_a_file_in_review_belongs_to_the_round(): void
    {
        $review = ReviewAssignment::factory()->create(['review_round_id' => ReviewRound::factory()->create(['submission_id' => $this->submission->id])->id]);

        $file = app(AddSubmissionFile::class)->handle($this->submission, $this->upload(), FileStage::ReviewAttachment, $this->user, owner: $review);

        $this->assertTrue($file->owner->is($review));
        $this->assertSame([$review->review_round_id], $file->reviewRounds()->pluck('review_rounds.review_round_id')->all());
    }

    public function test_the_owner_has_to_fit_the_stage(): void
    {
        $this->expectException(InvalidArgumentException::class);
        app(CreateSubmissionFile::class)->handle($this->submission, StoredFile::factory()->create(), FileStage::ReviewFile, null, ['name' => ['en' => 'a']], $this->submission->currentPublication);
    }

    public function test_a_galley_gets_its_file(): void
    {
        $galley = $this->galley(null);
        $file = app(AddSubmissionFile::class)->handle($this->submission, $this->upload(), FileStage::Galley, $this->user, owner: $galley);

        $this->assertSame($file->id, $galley->refresh()->submission_file_id);
    }

    public function test_nothing_is_left_or_lost_on_the_disk_when_saving_fails(): void
    {
        $upload = $this->upload();

        try {
            DB::transaction(function () use ($upload) {
                app(AddSubmissionFile::class)->handle($this->submission, $upload, FileStage::Submission, $this->user);
                throw new RuntimeException;
            });
        } catch (RuntimeException) {
        }

        $this->assertSame([$upload->path()], Storage::disk('local')->allFiles());
        $this->assertNotNull(TemporaryFile::find($upload->id));
    }

    public function test_a_copy_lives_on_after_the_original(): void
    {
        $file = app(AddSubmissionFile::class)->handle($this->submission, $this->upload(), FileStage::Submission, $this->user);
        $copy = app(CopySubmissionFile::class)->handle($file, FileStage::Copyedited, User::factory()->create());
        $this->assertSame($this->user->id, $copy->uploader_user_id);
        $this->assertSame($file->id, $copy->source_submission_file_id);

        app(DeleteSubmissionFile::class)->handle($file, null);
        Storage::disk('local')->assertExists($copy->file->path);
        $this->assertNull($copy->refresh()->source_submission_file_id);

        // Its first file is now only in the history.
        app(ReviseSubmissionFile::class)->handle($copy, $this->upload(), null);
        $second = app(CopySubmissionFile::class)->handle($copy, FileStage::ProductionReady, null);
        app(DeleteSubmissionFile::class)->handle($second, null);
        $this->assertCount(2, Storage::disk('local')->allFiles());

        app(DeleteSubmissionFile::class)->handle($copy, null);
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame(0, StoredFile::count());
    }

    public function test_earlier_revisions_and_dependent_files_are_deleted_too(): void
    {
        $file = app(AddSubmissionFile::class)->handle($this->submission, $this->upload(), FileStage::ProductionReady, $this->user);
        app(ReviseSubmissionFile::class)->handle($file, $this->upload(), $this->user);
        app(AddSubmissionFile::class)->handle($this->submission, $this->upload(), FileStage::Dependent, $this->user, owner: $file);
        Note::factory()->create(['assoc_type' => $file->getMorphClass(), 'assoc_id' => $file->id]);
        $this->assertCount(3, Storage::disk('local')->allFiles());

        app(DeleteSubmissionFile::class)->handle($file, $this->user);

        $this->assertSame([0, 0, 0], [SubmissionFile::count(), StoredFile::count(), Note::count()]);
        $this->assertSame([], Storage::disk('local')->allFiles());
        Event::assertDispatchedTimes(SubmissionFileDeleted::class, 2);
    }

    public function test_a_published_version_keeps_the_file_when_the_next_version_changes(): void
    {
        [$file, $first, $second] = $this->sharedGalleys();
        $stored = $file->file_id;

        app(ReviseSubmissionFile::class)->handle($file, $this->upload(), $this->user);

        $this->assertSame($file->id, $second->refresh()->submission_file_id);
        $kept = $first->refresh()->submissionFile;
        $this->assertNotSame($file->id, $kept->id);
        $this->assertSame($stored, $kept->file_id);
        $this->assertTrue($kept->owner->is($first));
        $this->assertSame(1, $kept->dependentFiles()->count());

        app(DeleteSubmissionFile::class)->handle($file, $this->user);
        $this->assertNull($second->refresh()->submission_file_id);
        Storage::disk('local')->assertExists($kept->file->path);
        $this->assertSame(1, $kept->dependentFiles()->count());
    }

    public function test_a_variant_group_ends_with_one_of_its_files(): void
    {
        $owner = $this->submission->currentPublication;
        [$web, $print] = array_map(fn (MediaVariant $variant) => app(AddSubmissionFile::class)
            ->handle($this->submission, $this->upload(), FileStage::Media, $this->user, ['variant_type' => $variant], $owner), [MediaVariant::Web, MediaVariant::HighResolution]);
        app(LinkMediaVariants::class)->handle($web, $print, $this->user);
        $this->assertNotNull($print->variant_group_id);

        app(DeleteSubmissionFile::class)->handle($web, $this->user);

        $this->assertNull($print->refresh()->variant_group_id);
        $this->assertSame(0, VariantGroup::count());
    }

    /** @return array{SubmissionFile, Galley, Galley} a file with an image, used by two versions */
    private function sharedGalleys(): array
    {
        $first = $this->galley($this->submission->currentPublication);
        $second = $this->galley(Publication::factory()->create(['submission_id' => $this->submission->id]));
        $file = app(AddSubmissionFile::class)->handle($this->submission, $this->upload(), FileStage::Galley, $this->user, owner: $first);
        app(AddSubmissionFile::class)->handle($this->submission, $this->upload(), FileStage::Dependent, $this->user, owner: $file);
        $second->update(['submission_file_id' => $file->id]);

        return [$file, $first, $second];
    }

    private function galley(?Publication $publication): Galley
    {
        return Galley::factory()->remote()->create(['publication_id' => ($publication ?? $this->submission->currentPublication)->id]);
    }

    private function upload(): TemporaryFile
    {
        $upload = TemporaryFile::factory()->create(['user_id' => $this->user->id]);
        Storage::disk('local')->put($upload->path(), 'content');

        return $upload;
    }
}
