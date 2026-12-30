<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\MediaVariant;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Models\Decision;
use Pkp\Core\Models\EventLogEntry;
use Pkp\Core\Models\Genre;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\StoredFile;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\TemporaryFile;
use Pkp\Core\Models\User;
use Tests\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

final class SubmissionFileApiTest extends TestCase
{
    use RefreshDatabase;

    private Submission $submission;

    private User $manager;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->createSite();
        $this->submission = Submission::factory()->create();
        $this->manager = $this->userWithRole(Role::Manager, $this->submission->context);
        $this->url = $this->urlOf($this->submission);
        Sanctum::actingAs($this->manager);
    }

    public function test_an_upload_becomes_a_file_of_the_submission(): void
    {
        $genre = Genre::factory()->create(['context_id' => $this->submission->context_id]);
        $upload = $this->upload($this->manager, 'My study.pdf');

        $id = $this->postJson($this->url, ['uploadId' => $upload->id, 'fileStage' => 'submission', 'genreId' => $genre->id, 'description' => ['en' => 'About it']])
            ->assertCreated()
            ->assertJsonPath('data.name.en', 'My study.pdf')
            ->assertJsonPath('data.description.en', 'About it')
            ->assertJsonPath('data.fileStage', 'submission')
            ->assertJsonPath('data.genre.id', $genre->id)
            ->assertJsonPath('data.uploader.id', $this->manager->id)
            ->assertJsonPath('data.can', ['update' => true, 'revise' => true, 'delete' => true, 'copy' => true, 'viewHistory' => true])
            ->json('data.id');

        $path = SubmissionFile::findOrFail($id)->file->path;
        $this->assertMatchesRegularExpression("~^journals/{$this->submission->context_id}/articles/{$this->submission->id}/\w+\.pdf$~", $path);
        $this->assertSame('content', Storage::disk('local')->get($path));
        $this->assertNull(TemporaryFile::find($upload->id));
        Storage::disk('local')->assertMissing($upload->path());
        $this->assertSame([SubmissionLogEvent::FileUploaded], $this->loggedEvents());
    }

    public function test_the_body_is_validated(): void
    {
        $foreignUpload = $this->upload(User::factory()->create(), 'a.pdf');
        $foreignGenre = Genre::factory()->create();
        $foreignRound = ReviewRound::factory()->create();

        $this->postJson($this->url, [])->assertUnprocessable()->assertJsonValidationErrors(['uploadId', 'fileStage']);
        $this->postJson($this->url, ['uploadId' => $foreignUpload->id, 'fileStage' => 'reviewFile', 'reviewRoundId' => $foreignRound->id, 'genreId' => $foreignGenre->id])
            ->assertUnprocessable()->assertJsonValidationErrors(['uploadId', 'reviewRoundId', 'genreId']);
        $this->postJson($this->url, ['uploadId' => $this->upload($this->manager)->id, 'fileStage' => 'submission', 'reviewRoundId' => 1, 'typo' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors(['reviewRoundId', 'typo']);
        $this->postJson($this->url, ['uploadId' => $this->upload($this->manager)->id, 'fileStage' => 'discussion'])
            ->assertUnprocessable()->assertJsonValidationErrors('fileStage');
        $this->getJson("$this->url?fileStages[]=none")->assertUnprocessable();
        $this->assertSame(0, SubmissionFile::count());
    }

    public function test_dependent_files_need_a_page_and_a_genre_for_them(): void
    {
        $pdf = $this->file();
        $page = $this->file(['file_id' => StoredFile::factory()->create(['mimetype' => 'text/html'])->id]);
        $text = Genre::factory()->create(['context_id' => $this->submission->context_id]);
        $image = Genre::factory()->create(['context_id' => $this->submission->context_id, 'dependent' => true]);
        $body = fn (SubmissionFile $parent, Genre $genre) => [
            'uploadId' => $this->upload($this->manager, 'a.png')->id, 'fileStage' => 'dependent', 'parentFileId' => $parent->id, 'genreId' => $genre->id,
        ];

        $this->postJson($this->url, $body($pdf, $image))->assertUnprocessable()->assertJsonValidationErrors('parentFileId');
        $this->postJson($this->url, $body($page, $text))->assertUnprocessable()->assertJsonValidationErrors('genreId');
        $id = $this->postJson($this->url, $body($page, $image))->assertCreated()->assertJsonPath('data.parentFileId', $page->id)->json('data.id');

        $this->getJson($this->url)->assertOk()->assertJsonCount(2, 'data');
        $this->getJson("$this->url?parentFileId=$page->id")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $id);
    }

    public function test_the_list_can_be_filtered(): void
    {
        $round = ReviewRound::factory()->create(['submission_id' => $this->submission->id]);
        $this->file();
        $id = $this->postJson($this->url, ['uploadId' => $this->upload($this->manager)->id, 'fileStage' => 'reviewFile', 'reviewRoundId' => $round->id])
            ->assertCreated()->assertJsonPath('data.reviewRoundId', $round->id)->json('data.id');

        $this->getJson($this->url)->assertOk()->assertJsonCount(2, 'data');
        $this->getJson("$this->url?reviewRoundId=$round->id")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $id);
        $this->getJson("$this->url?fileStages[]=submission&fileStages[]=copyedited")->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_the_list_says_where_files_can_be_added(): void
    {
        $round = ReviewRound::factory()->create(['submission_id' => $this->submission->id]);
        $list = "$this->url?fileStages[]=submission&fileStages[]=reviewRevision&reviewRoundId=$round->id";
        $this->getJson($list)->assertOk()->assertJsonPath('meta.canAddTo', ['submission', 'reviewRevision'])->assertJsonPath('meta.languages', ['en', 'fr_CA']);
        $page = $this->file(['file_id' => StoredFile::factory()->create(['mimetype' => 'text/html'])->id]);
        $this->getJson("$this->url?parentFileId=$page->id")->assertOk()->assertJsonPath('meta.canAddTo', ['dependent']);

        $this->assign($author = User::factory()->create()->fresh(), $this->submission, Role::Author);
        Sanctum::actingAs($author);
        $this->getJson($list)->assertOk()->assertJsonPath('meta.canAddTo', []);
        Decision::factory()->create(['submission_id' => $this->submission->id, 'review_round_id' => $round->id, 'decision' => DecisionType::RequestRevisions]);
        $this->app->make(AccessResolver::class)->forget();
        $this->getJson($list)->assertOk()->assertJsonPath('meta.canAddTo', ['reviewRevision']);
    }

    public function test_the_history_of_a_file_has_every_upload(): void
    {
        $id = $this->postJson($this->url, ['uploadId' => $this->upload($this->manager, 'first.pdf')->id, 'fileStage' => 'submission'])->json('data.id');
        $this->postJson("$this->url/$id/revisions", ['uploadId' => $this->upload($this->manager, 'second.pdf')->id])->assertOk();

        $entries = $this->getJson("$this->url/$id/activity")->assertOk()->json('data');
        $this->assertSame(['fileRevised', 'fileUploaded'], array_column($entries, 'type'));
        $this->assertStringContainsString('first.pdf', $entries[1]['text']);
        $first = SubmissionFile::findOrFail($id)->revisions->last();
        $this->assertStringEndsWith("/files/$id/revisions/$first->id/content", $entries[1]['fileUrl']);
        $this->get($entries[1]['fileUrl'])->assertDownload('first.pdf');
        $this->get($entries[0]['fileUrl'])->assertDownload('second.pdf');

        // The submission has the same, also when the file is gone.
        $this->deleteJson("$this->url/$id")->assertNoContent();
        $activity = str_replace('/files', '/activity', $this->url);
        $this->assertSame([null, null, null], $this->getJson($activity)->assertOk()->json('data.*.fileUrl'));

        $this->assign($author = User::factory()->create()->fresh(), $this->submission, Role::Author);
        Sanctum::actingAs($author);
        $file = $this->file();
        $this->getJson("$this->url/$file->id/activity")->assertForbidden();
    }

    public function test_the_list_needs_the_same_queries_for_many_files(): void
    {
        $count = function (): int {
            $this->app->make(AccessResolver::class)->forget();

            return count($this->queriesOf(fn () => $this->getJson($this->url)->assertOk()));
        };
        $this->file();
        $count();
        $one = $count();

        for ($i = 0; $i < 5; $i++) {
            $this->file();
        }

        $this->assertSame($one, $count());
        $this->assertLessThanOrEqual(20, $one);
    }

    public function test_who_is_refused(): void
    {
        $file = $this->file();
        $this->app->make('auth')->forgetGuards();
        $this->getJson($this->url)->assertUnauthorized();

        Sanctum::actingAs($this->userWithRole(Role::Author, $this->submission->context));
        $this->getJson($this->url)->assertForbidden();
        $this->getJson("$this->url/$file->id/content")->assertForbidden();

        $this->assign($author = User::factory()->create()->fresh(), $this->submission, Role::Author);
        Sanctum::actingAs($author);
        $this->getJson("$this->url/$file->id")->assertOk()->assertJsonPath('data.uploader', null)
            ->assertJsonPath('data.can', ['update' => false, 'revise' => false, 'delete' => false, 'copy' => false, 'viewHistory' => false]);
        $this->postJson($this->url, ['uploadId' => $this->upload($author)->id, 'fileStage' => 'submission'])->assertForbidden();
        $this->patchJson("$this->url/$file->id", ['caption' => 'x'])->assertForbidden();
        $this->deleteJson("$this->url/$file->id")->assertForbidden();
        $this->postJson("$this->url/$file->id/revisions", ['uploadId' => 1])->assertForbidden();
        $this->postJson("$this->url/$file->id/copies", ['fileStage' => 'copyedited'])->assertForbidden();
    }

    public function test_files_of_other_submissions_and_journals_are_not_found(): void
    {
        $sibling = SubmissionFile::factory()->create(['submission_id' => Submission::factory()->create(['context_id' => $this->submission->context_id])->id]);
        $other = Submission::factory()->create();
        $mine = $this->file();
        $foreignRevision = $sibling->revisions()->sole();

        $this->getJson("$this->url/$sibling->id")->assertNotFound();
        $this->getJson("$this->url/$sibling->id/content")->assertNotFound();
        $this->getJson("$this->url/$mine->id/revisions/$foreignRevision->id/content")->assertNotFound();
        $this->getJson("$this->url?parentFileId=$sibling->id")->assertNotFound();
        $this->getJson("/api/v2/journals/{$this->submission->context->path}/submissions/$other->id/files")->assertNotFound();
        $this->getJson($this->urlOf($other))->assertForbidden();
    }

    public function test_a_reviewer_gets_neither_names_nor_people(): void
    {
        $round = ReviewRound::factory()->create(['submission_id' => $this->submission->id]);
        $reviewer = $this->userWithRole(Role::Reviewer, $this->submission->context);
        $review = ReviewAssignment::factory()->create(['review_round_id' => $round->id, 'reviewer_id' => $reviewer->id]);
        $ana = User::factory()->create();
        $file = $this->file([
            'file_stage' => FileStage::ReviewFile, 'uploader_user_id' => $ana->id, 'assoc_type' => $round->getMorphClass(), 'assoc_id' => $round->id,
            'name' => ['en' => 'Ana Author.pdf'], 'creator' => ['en' => 'Ana Author'], 'credit' => 'Ana Author', 'summary_of_changes' => 'Ana says',
        ]);
        Storage::disk('local')->put($file->file->path, 'content');
        $file->reviewAssignments()->attach($review->id);
        Sanctum::actingAs($reviewer);

        foreach (["$this->url", "$this->url/$file->id"] as $url) {
            $content = $this->getJson($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('Ana', $content);
            $this->assertStringNotContainsString($ana->username, $content);
        }

        $disposition = $this->get("$this->url/$file->id/content")->assertOk()->headers->get('Content-Disposition');
        $this->assertStringNotContainsStringIgnoringCase('ana author', $disposition);
        $this->assertStringContainsString("-$file->id.pdf", $disposition);
        $this->assertSame(1, preg_match('/\.pdf/', implode('', $this->entries($this->get("$this->url/archive")))));
        $this->assertStringNotContainsString('Ana', implode('', $this->entries($this->get("$this->url/archive"))));
    }

    public function test_metadata_is_changed_as_a_merge_patch(): void
    {
        $file = $this->file(['name' => ['en' => 'Study', 'fr_CA' => 'Etude'], 'credit' => 'Me']);

        $this->patchJson("$this->url/$file->id", ['name' => ['fr_CA' => null], 'credit' => null, 'caption' => 'Figure'])->assertOk()
            ->assertJsonPath('data.name', ['en' => 'Study'])
            ->assertJsonPath('data.credit', null)
            ->assertJsonPath('data.caption', 'Figure');
        $this->patchJson("$this->url/$file->id", ['fileStage' => 'galley'])->assertUnprocessable();
        $this->patchJson("$this->url/$file->id", ['uploaderUserId' => 1])->assertUnprocessable();
        $this->assertSame([SubmissionLogEvent::FileEdited], $this->loggedEvents());
    }

    public function test_a_revision_replaces_the_file_and_keeps_the_former(): void
    {
        $file = $this->stored($this->file(), 'first');

        $this->postJson("$this->url/$file->id/revisions", ['uploadId' => $this->upload($this->manager, 'Second.docx', 'second')->id])
            ->assertOk()->assertJsonPath('data.id', $file->id)->assertJsonPath('data.name.en', 'Second.docx');

        $revisions = $this->getJson("$this->url/$file->id/revisions")->assertOk()->assertJsonCount(2, 'data')->json('data');
        $this->assertSame([true, false], array_column($revisions, 'isCurrent'));
        $this->assertSame('second', $this->get("$this->url/$file->id/content")->streamedContent());
        $this->assertSame('first', $this->get($revisions[1]['url'])->streamedContent());
        $this->assertSame([SubmissionLogEvent::FileRevised], $this->loggedEvents());
    }

    public function test_an_author_sends_a_revision_after_it_was_asked_for(): void
    {
        $this->assign($author = User::factory()->create()->fresh(), $this->submission, Role::Author);
        $round = ReviewRound::factory()->create(['submission_id' => $this->submission->id]);
        Sanctum::actingAs($author);
        $send = fn () => $this->postJson($this->url, ['uploadId' => $this->upload($author)->id, 'fileStage' => 'reviewRevision', 'reviewRoundId' => $round->id]);

        $send()->assertForbidden();
        Decision::factory()->inReview($round, DecisionType::RequestRevisions)->create();
        app(AccessResolver::class)->forget();
        $send()->assertCreated();
    }

    public function test_a_file_is_copied_to_another_stage(): void
    {
        $round = ReviewRound::factory()->create(['submission_id' => $this->submission->id]);
        $file = $this->file(['caption' => 'Figure']);

        $id = $this->postJson("$this->url/$file->id/copies", ['fileStage' => 'reviewFile', 'reviewRoundId' => $round->id])->assertCreated()
            ->assertJsonPath('data.sourceFileId', $file->id)
            ->assertJsonPath('data.reviewRoundId', $round->id)
            ->assertJsonPath('data.caption', 'Figure')
            ->assertJsonPath('data.name', ['en' => $file->name->in('en')])
            ->json('data.id');

        $this->assertSame($file->file_id, SubmissionFile::findOrFail($id)->file_id);
        $this->postJson("$this->url/$file->id/copies", ['fileStage' => 'reviewAttachment'])->assertUnprocessable();
    }

    public function test_deleting(): void
    {
        $file = $this->stored($this->file());

        $this->deleteJson("$this->url/$file->id")->assertNoContent();

        $this->assertNull(SubmissionFile::find($file->id));
        Storage::disk('local')->assertMissing($file->file->path);
        $this->assertSame([SubmissionLogEvent::FileDeleted], $this->loggedEvents());
    }

    public function test_variants_of_a_picture_share_their_description(): void
    {
        $publication = $this->submission->currentPublication;
        [$image, $drawing, $video] = array_map(fn (bool $hasVariants) => Genre::factory()
            ->create(['context_id' => $this->submission->context_id, 'dependent' => true, 'supports_file_variants' => $hasVariants]), [true, true, false]);
        $media = fn (?MediaVariant $variant, ?Publication $of = null, array $attributes = []) => $this->file([
            'file_stage' => FileStage::Media, 'variant_type' => $variant, 'genre_id' => $image->id,
            'assoc_type' => $publication->getMorphClass(), 'assoc_id' => ($of ?? $publication)->id, ...$attributes,
        ]);
        [$web, $print] = [$media(MediaVariant::Web, null, ['caption' => 'A cell']), $media(MediaVariant::HighResolution, null, ['caption' => 'Old', 'credit' => 'Me'])];
        $elsewhere = $media(MediaVariant::HighResolution, Publication::factory()->create(['submission_id' => $this->submission->id]));

        $film = [$media(MediaVariant::Web, null, ['genre_id' => $video->id]), $media(MediaVariant::HighResolution, null, ['genre_id' => $video->id])];
        $this->putJson("$this->url/{$film[0]->id}/variant", ['variantFileId' => $film[1]->id])->assertJsonValidationErrors(['variantFileId' => __('api.submissionFiles.422.genreWithoutVariants')]);

        foreach ([$web->id, $media(MediaVariant::Web)->id, $media(MediaVariant::HighResolution, null, ['genre_id' => $drawing->id])->id, $media(null)->id, $elsewhere->id, $this->file()->id, 0] as $wrong) {
            $this->putJson("$this->url/$web->id/variant", ['variantFileId' => $wrong ?: 999999999])->assertUnprocessable()->assertJsonValidationErrors('variantFileId');
        }

        $this->putJson("$this->url/$web->id/variant", ['variantFileId' => $print->id])->assertOk();
        $print->refresh();
        $this->assertSame($web->refresh()->variant_group_id, $print->variant_group_id);
        $this->assertSame(['A cell', 'Me'], [$print->caption, $print->credit]);
        $this->assertSame([SubmissionLogEvent::FileEdited, SubmissionLogEvent::FileEdited], $this->loggedEvents());
        $this->patchJson("$this->url/$print->id", ['genreId' => $drawing->id])->assertJsonValidationErrors('genreId');

        $this->getJson("$this->url/$print->id")->assertOk()->assertJsonPath('data.size', null);
        $this->getJson("$this->url/{$this->stored($web)->id}")->assertOk()->assertJsonPath('data.size', Storage::disk('local')->size($web->file->path));

        $this->patchJson("$this->url/$print->id", ['caption' => 'Both', 'name' => ['en' => 'Mine']])->assertOk();
        $this->assertSame('Both', $web->refresh()->caption);
        $this->assertNotSame('Mine', $web->name->in('en'));

        $this->putJson("$this->url/$print->id/variant", ['variantFileId' => null])->assertOk()->assertJsonPath('data.variantGroupId', null);
        $this->assertNull($web->refresh()->variant_group_id);
        $this->assertCount(6, $this->loggedEvents());
        $this->patchJson("$this->url/$print->id", ['genreId' => $video->id])->assertJsonValidationErrors(['variantType' => __('api.submissionFiles.422.genreWithoutVariants')]);
    }

    public function test_media_need_a_type_and_have_a_print_version_only_if_the_type_has_one(): void
    {
        $video = Genre::factory()->create(['context_id' => $this->submission->context_id, 'dependent' => true]);
        $body = fn (array $more) => ['uploadId' => $this->upload($this->manager)->id, 'fileStage' => 'media', 'publicationId' => $this->submission->current_publication_id, ...$more];

        $this->postJson($this->url, $body(['variantType' => 'web']))->assertJsonValidationErrors('genreId');
        $this->postJson($this->url, $body(['variantType' => 'highResolution', 'genreId' => $video->id]))->assertJsonValidationErrors('variantType');
        $this->postJson($this->url, $body(['variantType' => 'web', 'genreId' => $video->id]))->assertCreated();
    }

    /** @return iterable<array{string, bool}> */
    public static function types(): iterable
    {
        yield ['application/pdf', true];
        yield ['image/png', true];
        yield ['text/html', false];
        yield ['image/svg+xml', false];
        yield ['application/xml', false];
    }

    #[DataProvider('types')]
    public function test_a_download_cannot_run_scripts(string $type, bool $canBeShown): void
    {
        $file = $this->stored($this->file(['name' => ['en' => "Étude \"1\"\r\nX: y"]]));
        $file->file->update(['mimetype' => $type]);

        $download = $this->get("$this->url/$file->id/content")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('attachment;', $download->headers->get('Content-Disposition'));
        $this->assertStringContainsString("filename*=utf-8''%C3%89tude", $download->headers->get('Content-Disposition'));
        $this->assertStringContainsString('sandbox', $download->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('private', $download->headers->get('Cache-Control'));

        $shown = $this->get("$this->url/$file->id/content?inline=1")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith($canBeShown ? 'inline;' : 'attachment;', $shown->headers->get('Content-Disposition'));
    }

    public function test_a_file_that_is_missing_on_the_disk_is_not_found(): void
    {
        $this->get("$this->url/{$this->file()->id}/content", ['Accept' => 'application/json'])->assertNotFound();
        $this->get("$this->url/archive", ['Accept' => 'application/json'])->assertNotFound();
    }

    public function test_all_files_in_one_archive(): void
    {
        $this->stored($this->file(['name' => ['en' => 'Study.pdf']]), 'one');
        $this->stored($this->file(['name' => ['en' => 'study.pdf']]), 'two');
        $this->stored($this->file(['name' => ['en' => '../../Data']]), 'three');

        $response = $this->get("$this->url/archive")->assertOk()->assertHeader('Content-Type', 'application/zip');

        $this->assertSame(['Study.pdf', 'study (2).pdf', 'Data.pdf'], $this->entries($response));

        // The name says which list it was.
        $this->get("$this->url/archive?fileStages[]=submission")->assertHeader('Content-Disposition', "attachment; filename={$this->submission->id}-submission-files.zip");
    }

    /** @return list<string> */
    private function entries(TestResponse $response): array
    {
        Storage::disk('local')->put('archive.zip', $response->assertOk()->streamedContent());
        $archive = new ZipArchive;
        $archive->open(Storage::disk('local')->path('archive.zip'));

        return array_map($archive->getNameIndex(...), range(0, $archive->count() - 1));
    }

    private function urlOf(Submission $submission): string
    {
        return "/api/v2/journals/{$submission->context->path}/submissions/$submission->id/files";
    }

    private function upload(User $user, string $name = 'a.pdf', string $content = 'content'): TemporaryFile
    {
        $upload = TemporaryFile::factory()->create(['user_id' => $user->id, 'original_file_name' => $name]);
        Storage::disk('local')->put($upload->path(), $content);

        return $upload;
    }

    /** @param array<string, mixed> $attributes */
    private function file(array $attributes = []): SubmissionFile
    {
        return SubmissionFile::factory()->create(['submission_id' => $this->submission->id, ...$attributes])->fresh();
    }

    private function stored(SubmissionFile $file, string $content = 'content'): SubmissionFile
    {
        Storage::disk('local')->put($file->file->path, $content);

        return $file;
    }

    /** @return list<SubmissionLogEvent> */
    private function loggedEvents(): array
    {
        // The submission has the same in its history.
        return EventLogEntry::query()->where('assoc_type', (new SubmissionFile)->getMorphClass())->orderBy('log_id')->get()->pluck('event_type')->all();
    }
}
