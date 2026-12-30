<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\LibraryFile;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\TemporaryFile;
use Pkp\Core\Models\User;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class LibraryFileApiTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;

    private Submission $submission;

    private User $manager;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->createSite();
        $this->submission = Submission::factory()->create();
        $this->journal = $this->submission->context;
        $this->url = "/api/v2/journals/{$this->journal->path}";
        $this->manager = $this->userWithRole(Role::Manager, $this->journal);
        Sanctum::actingAs($this->manager);
    }

    public function test_a_file_of_the_journal(): void
    {
        $id = $this->postJson("$this->url/libraryFiles", ['uploadId' => $this->upload('Contract.pdf')->id, 'type' => 'contract', 'name' => ['en' => 'Our contract']])
            ->assertCreated()->assertJson(['data' => ['type' => 'contract', 'fileName' => 'Contract.pdf', 'isPublic' => false, 'publicUrl' => null, 'submissionId' => null]])
            ->json('data.id');
        $path = LibraryFile::findOrFail($id)->path();
        $this->assertStringStartsWith("contexts/{$this->journal->id}/library/", $path);

        $this->assertStringContainsString('Contract-CON.pdf', $this->get("$this->url/libraryFiles/$id/content")->assertOk()->headers->get('Content-Disposition'));

        $this->patchJson("$this->url/libraryFiles/$id", ['uploadId' => $this->upload('New.pdf', 'new')->id, 'name' => ['fr_CA' => 'Contrat']])->assertOk()
            ->assertJsonPath('data.fileName', 'New.pdf')->assertJsonPath('data.name', ['en' => 'Our contract', 'fr_CA' => 'Contrat']);
        Storage::disk('local')->assertMissing($path);

        $this->deleteJson("$this->url/libraryFiles/$id")->assertNoContent();
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_validation(): void
    {
        $this->postJson("$this->url/libraryFiles", [])->assertUnprocessable()->assertJsonValidationErrors(['uploadId', 'type', 'name']);
        $this->postJson("$this->url/libraryFiles", ['type' => 'none', 'fileName' => 'x'])->assertUnprocessable()->assertJsonValidationErrors(['type', 'fileName']);
    }

    public function test_the_library_of_the_journal_is_for_editors_and_kept_by_managers(): void
    {
        $file = $this->libraryFile();
        Sanctum::actingAs($this->userWithRole(Role::Author, $this->journal));
        $this->getJson("$this->url/libraryFiles")->assertForbidden();
        $this->getJson("$this->url/libraryFiles/$file->id/content")->assertForbidden();

        // An author with a submission finds there what the journal has for authors.
        $this->assign($author = User::factory()->create()->fresh(), $this->submission, Role::Author);
        Sanctum::actingAs($author);
        $this->getJson("$this->url/libraryFiles")->assertOk()->assertJsonPath('data.0.can', ['update' => false, 'delete' => false]);
        $this->postJson("$this->url/libraryFiles", [])->assertForbidden();
        $this->deleteJson("$this->url/libraryFiles/$file->id")->assertForbidden();
        $other = Journal::factory()->create();
        $this->getJson("/api/v2/journals/$other->path/libraryFiles")->assertForbidden();

        Sanctum::actingAs($this->userWithRole(Role::SectionEditor, $this->journal));
        $this->getJson("$this->url/libraryFiles")->assertOk()->assertJsonPath('data.0.can', ['update' => false, 'delete' => false]);
        $this->postJson("$this->url/libraryFiles", [])->assertForbidden();
        $this->deleteJson("$this->url/libraryFiles/$file->id")->assertForbidden();
    }

    public function test_the_library_of_a_submission_is_shared_with_its_authors(): void
    {
        $file = $this->libraryFile(['submission_id' => $this->submission->id]);
        $url = "$this->url/submissions/{$this->submission->id}/libraryFiles";
        $this->assign($author = User::factory()->create()->fresh(), $this->submission, Role::Author);
        Sanctum::actingAs($author);

        $this->getJson($url)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $file->id);
        $this->postJson($url, ['uploadId' => $this->upload('Mine.pdf', user: $author)->id, 'type' => 'other', 'name' => ['en' => 'Mine']])
            ->assertCreated()->assertJsonPath('data.submissionId', $this->submission->id);
        $this->patchJson("$url/$file->id", [])->assertForbidden();
        $this->deleteJson("$url/$file->id")->assertForbidden();

        Sanctum::actingAs($this->userWithRole(Role::Author, $this->journal));
        $this->getJson($url)->assertForbidden();
        $this->getJson("$url/$file->id/content")->assertForbidden();
    }

    public function test_the_libraries_are_kept_apart(): void
    {
        $ofSubmission = $this->libraryFile(['submission_id' => $this->submission->id]);
        $ofJournal = $this->libraryFile();
        $foreign = LibraryFile::factory()->create();

        $this->assertSame([$ofJournal->id], $this->getJson("$this->url/libraryFiles")->json('data.*.id'));
        $this->getJson("$this->url/libraryFiles/$foreign->id")->assertNotFound();
        $this->getJson("$this->url/submissions/{$this->submission->id}/libraryFiles/$ofJournal->id")->assertNotFound();
        $this->getJson("$this->url/submissions/{$this->submission->id}/libraryFiles/$ofSubmission->id")->assertOk();
    }

    public function test_only_files_with_public_access_are_for_everybody(): void
    {
        $file = $this->libraryFile(['public_access' => true]);
        Storage::disk('local')->put($file->path(), 'content');
        $this->app->make('auth')->forgetGuards();
        $address = "/{$this->journal->path}/libraryFiles/downloadPublic/$file->id";

        $this->get($address)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Disposition', 'inline; filename='.$file->downloadName());
        $file->update(['public_access' => false]);
        $this->get($address)->assertNotFound();
        $this->get('/'.Journal::factory()->create()->path."/libraryFiles/downloadPublic/$file->id")->assertNotFound();
    }

    public function test_nobody_publishes_a_file_with_the_library_of_a_submission(): void
    {
        $url = "$this->url/submissions/{$this->submission->id}/libraryFiles";
        $file = $this->libraryFile(['submission_id' => $this->submission->id, 'public_access' => true]);
        Storage::disk('local')->put($file->path(), 'content');

        $this->postJson($url, ['uploadId' => $this->upload('Spam.pdf')->id, 'type' => 'other', 'name' => ['en' => 'Spam'], 'isPublic' => true])
            ->assertJsonValidationErrors('isPublic');
        $this->patchJson("$url/$file->id", ['isPublic' => true])->assertJsonValidationErrors('isPublic');
        $this->patchJson("$this->url/libraryFiles/$file->id", ['isPublic' => true])->assertNotFound();
        $this->get("/{$this->journal->path}/libraryFiles/downloadPublic/$file->id")->assertNotFound();

        Sanctum::actingAs($this->userWithRole(Role::Author, $this->journal));
        $this->getJson("$url/$file->id")->assertForbidden();
        $this->getJson("$url/$file->id/content")->assertForbidden();
    }

    /** @param array<string, mixed> $attributes */
    private function libraryFile(array $attributes = []): LibraryFile
    {
        return LibraryFile::factory()->create(['context_id' => $this->journal->id, ...$attributes]);
    }

    private function upload(string $name, string $content = 'content', ?User $user = null): TemporaryFile
    {
        $upload = TemporaryFile::factory()->create(['user_id' => ($user ?? $this->manager)->id, 'original_file_name' => $name]);
        Storage::disk('local')->put($upload->path(), $content);

        return $upload;
    }
}
