<?php

namespace Tests\Feature\Publications;

use App\Jats\JatsArticle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\StoredFile;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Pkp\Galleys\Galley;

/** The text of an article that is written in the editor, and the galleys that are made of it. */
final class BodyTextTest extends PublicationTestCase
{
    private const array DOCUMENT = ['type' => 'doc', 'content' => [['type' => 'paragraph', 'attrs' => ['id' => 'a1'], 'content' => [['type' => 'text', 'text' => ' Žluť ']]]]];

    private Publication $publication;

    private string $bodyText;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->publication = $this->submission()->currentPublication;
        $this->bodyText = $this->toPublication($this->publication, 'bodyText');
        $this->actAs($this->manager);
    }

    public function test_the_text_is_kept_for_each_language(): void
    {
        $this->getJson($this->bodyText)->assertOk()->assertJson(['data' => ['fileId' => null, 'documents' => [], 'citationStyle' => null]]);
        $this->putJson($this->bodyText, ['locale' => 'en', 'document' => ['type' => 'paragraph']])->assertJsonValidationErrors('document.type');
        $this->putJson($this->bodyText, ['locale' => 'xx', 'document' => self::DOCUMENT])->assertJsonValidationErrors('locale');

        $id = $this->putJson($this->bodyText, ['locale' => 'en', 'document' => self::DOCUMENT, 'citationStyle' => 'apa'])->assertOk()
            ->assertJsonPath('data.documents.en', self::DOCUMENT)->assertJsonPath('data.citationStyle', 'apa')->json('data.fileId');
        $this->putJson($this->bodyText, ['locale' => 'en', 'document' => ['type' => 'doc', 'content' => []]])->assertOk()
            ->assertJsonPath('data.documents.en.content', [])->assertJsonPath('data.citationStyle', 'apa')->assertJsonPath('data.fileId', $id);

        $file = SubmissionFile::query()->findOrFail($id);
        $this->assertSame(FileStage::BodyText, $file->file_stage);
        $this->assertSame(1, $file->revisions()->count(), 'Not every press of "Save" is a revision.');
        $this->assertSame([$file->file->path], Storage::disk('local')->allFiles("journals/{$this->journal->id}"));

        $this->actAs($this->author($this->publication->submission));
        $this->getJson($this->bodyText)->assertOk();
        $this->putJson($this->bodyText, ['locale' => 'en', 'document' => self::DOCUMENT])->assertForbidden();
        $this->postJson("$this->bodyText/galley", ['locale' => 'en', 'html' => 'x'])->assertForbidden();

        $this->actAs($this->manager);
        $this->deleteJson($this->bodyText)->assertNoContent();
        $this->deleteJson($this->bodyText)->assertNotFound();
        $this->getJson($this->bodyText)->assertJsonPath('data.fileId', null);
    }

    public function test_files_from_before_there_were_languages(): void
    {
        foreach ([self::DOCUMENT, ['doc' => self::DOCUMENT], ['doc' => ['en' => self::DOCUMENT], 'citationStyle' => 'ieee']] as $content) {
            $this->publication->files()->delete();
            $this->file(FileStage::BodyText, $this->publication, json_encode($content), 'application/json');
            $this->getJson($this->bodyText)->assertJsonPath('data.documents.en', self::DOCUMENT);
        }

        $this->publication->files()->delete();
        $this->file(FileStage::BodyText, $this->publication, 'broken', 'application/json');
        $this->getJson($this->bodyText)->assertOk()->assertJsonPath('data.documents', []);
    }

    public function test_an_html_galley_with_its_pictures(): void
    {
        $id = $this->putJson($this->bodyText, ['locale' => 'en', 'document' => self::DOCUMENT])->json('data.fileId');
        $upload = $this->postJson("$this->url/uploads", ['file' => UploadedFile::fake()->image('a.png')])->json('data.id');
        $picture = SubmissionFile::query()->findOrFail($this->postJson("$this->url/submissions/{$this->publication->submission_id}/files", ['uploadId' => $upload, 'fileStage' => 'dependent', 'parentFileId' => $id])->assertCreated()->json('data.id'));
        $address = fn (SubmissionFile $file) => "http://localhost/api/v2/journals/{$this->journal->path}/submissions/$file->submission_id/files/$file->submission_file_id/content";
        $html = '<!doctype html><html lang="en"><body><p>Text</p><figure data-src="x"><img src="'.$address($picture).'"></figure><img src="https://example.org/a.png"></body></html>';

        $galleyId = $this->postJson("$this->bodyText/galley", ['locale' => 'en', 'html' => $html])->assertCreated()
            ->assertJsonPath('data.label', 'HTML')->assertJsonPath('data.generatedFrom', 'editor')->json('data.id');
        $file = Galley::query()->findOrFail($galleyId)->submissionFile;
        $name = "figure-$picture->submission_file_id-$picture->file_id.png";
        $source = Storage::disk('local')->get($file->file->path);
        $this->assertStringContainsString("data-src=\"$name\"><img src=\"$name\">", $source);
        $this->assertStringContainsString('https://example.org/a.png', $source);
        $this->assertSame([$name], $file->dependentFiles()->get()->map(fn (SubmissionFile $picture) => $picture->name->best())->all());

        // It is the same galley the next time, with the same picture.
        $this->postJson("$this->bodyText/galley", ['locale' => 'en', 'html' => str_replace('Text', 'New text', $html)])->assertCreated()->assertJsonPath('data.id', $galleyId)->assertJsonPath('data.revision', 2);
        $this->getJson($this->toPublication($this->publication, 'galleys'))->assertOk()->assertJsonPath('data.0.revision', 2);
        $this->assertSame(2, $file->revisions()->count());
        $this->assertSame(1, $file->dependentFiles()->count());
        $this->assertStringContainsString('<p>New text</p>', app(JatsArticle::class)->compose($this->publication->fresh()));

        // Pictures of others are not for readers.
        $other = $this->file(FileStage::Submission, null, 'PNG', 'image/png');
        $this->postJson("$this->bodyText/galley", ['locale' => 'en', 'html' => '<img src="'.$address($other).'">'])->assertConflict()->assertJsonPath('code', 'image_not_attached');
        $this->assertSame(2, $file->revisions()->count());
    }

    public function test_a_new_version_has_pictures_of_its_own(): void
    {
        $id = $this->putJson($this->bodyText, ['locale' => 'en', 'document' => self::DOCUMENT])->json('data.fileId');
        $picture = $this->file(FileStage::Dependent, SubmissionFile::query()->findOrFail($id), 'PNG', 'image/png');
        $document = fn (int $id) => ['type' => 'doc', 'content' => [['type' => 'figure', 'attrs' => ['src' => "http://localhost/submissions/1/files/$id/content"]]]];
        $this->putJson($this->bodyText, ['locale' => 'en', 'document' => $document($picture->submission_file_id)])->assertOk();

        $this->publication->update($this->numbered());
        $version = $this->newVersion($this->publication->fresh(), isMinor: true, actor: $this->manager);
        $copy = $this->getJson($this->toPublication($version, 'bodyText'))->assertOk();
        $own = SubmissionFile::query()->findOrFail($copy->json('data.fileId'))->dependentFiles()->sole();
        $this->assertNotSame($picture->submission_file_id, $own->submission_file_id);
        $copy->assertJsonPath('data.documents.en', $document($own->submission_file_id));
        $this->getJson($this->bodyText)->assertJsonPath('data.documents.en', $document($picture->submission_file_id));
    }

    public function test_the_journal_chooses_the_styles_of_citations(): void
    {
        $this->enablePlugin('citation-styles', $this->journal, ['enabled_citation_styles' => ['apa', 'vancouver']]);

        $this->getJson($this->bodyText)->assertOk()->assertJsonPath('data.citationStyles', ['apa', 'nlm-citation-sequence']);
    }

    public function test_a_text_that_is_too_large_says_how_large_it_may_be(): void
    {
        $this->call('PUT', $this->bodyText, server: ['CONTENT_LENGTH' => PHP_INT_MAX, 'HTTP_ACCEPT' => 'application/json'])->assertStatus(413)
            ->assertJsonPath('detail', __('api.413.postTooLarge', ['maxSize' => ini_get('post_max_size')]));
    }

    public function test_the_text_of_what_is_online_stays(): void
    {
        $id = $this->putJson($this->bodyText, ['locale' => 'en', 'document' => self::DOCUMENT])->assertOk()->json('data.fileId');
        $this->publication->update(['status' => PublicationStatus::Published]);

        $this->putJson($this->bodyText, ['locale' => 'en', 'document' => ['type' => 'doc', 'content' => []]])->assertForbidden();
        $this->deleteJson($this->bodyText)->assertForbidden();
        $this->deleteJson($this->to($this->publication->submission, "files/$id"))->assertForbidden();
        $this->getJson($this->bodyText)->assertOk()->assertJsonPath('data.documents.en', self::DOCUMENT);
        $this->getJson($this->toPublication($this->publication))->assertJsonPath('data.can.manageFullText', false)->assertJsonPath('data.can.manage', true);
    }

    public function test_who_can_send_a_file_to_the_editor(): void
    {
        $submission = $this->publication->submission;
        $submission->update(['stage_id' => WorkflowStage::Copyediting]);
        $can = function (User $user) use ($submission): bool {
            $this->actAs($user);

            return $this->getJson($this->to($submission))->assertOk()->json('data.can.sendToEditor');
        };
        $assigned = fn (Role $role, array $assignment = ['can_change_metadata' => true], ?array $stages = null) => tap(
            User::factory()->create()->fresh(), fn (User $user) => $this->assign($user, $submission, $role, $assignment, $stages));
        $editor = $assigned(Role::SectionEditor);
        $assistant = $assigned(Role::Assistant);

        $this->assertTrue($can($this->manager));
        $this->assertTrue($can($editor));
        $this->assertTrue($can($assistant));
        $this->assertFalse($can($assigned(Role::Assistant, ['can_change_metadata' => false])));
        $this->assertFalse($can($assigned(Role::Assistant, stages: [WorkflowStage::Copyediting])));
        $this->assertFalse($can($this->author($submission)));

        // All that is left is a new version, which assistants cannot create.
        $this->publication->update(['status' => PublicationStatus::Published]);
        $this->assertTrue($can($this->manager));
        $this->assertTrue($can($editor));
        $this->assertFalse($can($assistant));
    }

    public function test_a_pdf_galley_beside_one_that_somebody_uploaded(): void
    {
        Galley::factory()->for($this->publication)->create(['label' => 'PDF', 'locale' => 'en']);
        $upload = fn (string $name, string $content) => $this->postJson("$this->url/uploads", ['file' => UploadedFile::fake()->createWithContent($name, $content)])->json('data.id');
        $this->postJson("$this->bodyText/galley", ['locale' => 'en', 'uploadId' => $upload('a.txt', 'no PDF')])->assertJsonValidationErrors('uploadId');
        $this->postJson("$this->bodyText/galley", ['locale' => 'en'])->assertUnprocessable();

        $id = $this->postJson("$this->bodyText/galley", ['locale' => 'en', 'uploadId' => $upload('a.pdf', "%PDF-1.4\n%%EOF")])->assertCreated()->assertJsonPath('data.file.name.en', "bodyText-{$this->publication->id}.pdf")->json('data.id');
        $this->assertSame(2, $this->publication->galleys()->count());

        // What readers of the published version have does not change with the next one.
        $this->publication->update($this->numbered());
        $version = $this->newVersion($this->publication->fresh(), isMinor: true, actor: $this->manager);
        $this->postJson($this->toPublication($version, 'bodyText/galley'), ['locale' => 'en', 'uploadId' => $upload('b.pdf', "%PDF-1.5\n%%EOF")])->assertCreated();
        $this->assertSame(2, $version->galleys()->count());
        $this->assertStringStartsWith('%PDF-1.4', Storage::disk('local')->get(Galley::query()->findOrFail($id)->submissionFile->file->path));
    }

    private function file(FileStage $stage, Publication|SubmissionFile|null $owner, string $content, string $type): SubmissionFile
    {
        $stored = StoredFile::factory()->create(['mimetype' => $type, 'path' => 'tests/'.uniqid().($type === 'image/png' ? '.png' : '.json')]);
        Storage::disk('local')->put($stored->path, $content);

        return SubmissionFile::factory()->for($this->publication->submission)->for($stored, 'file')->create(['file_stage' => $stage, 'assoc_type' => $owner?->getMorphClass(), 'assoc_id' => $owner?->getKey()]);
    }
}
