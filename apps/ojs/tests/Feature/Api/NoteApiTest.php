<?php

namespace Tests\Feature\Api;

use Laravel\Sanctum\Sanctum;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Models\Note;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class NoteApiTest extends TestCase
{
    use RefreshDatabase;

    private Submission $submission;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->submission = Submission::factory()->create();
        $this->url = "/api/v2/journals/{$this->submission->context->path}/submissions/{$this->submission->id}";
    }

    public function test_an_editor_keeps_notes_on_a_submission(): void
    {
        $editor = $this->signInAs(Role::SectionEditor);

        $id = $this->postJson("$this->url/notes", ['text' => '<p>Check the <b>figures</b>.<script>x()</script></p>'])
            ->assertCreated()
            ->assertJsonPath('data.author', ['id' => $editor->id, 'name' => $editor->name()])
            ->assertJsonPath('data.can.delete', true)
            ->json('data.id');

        $note = $this->getJson("$this->url/notes")->assertOk()->assertJsonCount(1, 'data')->json('data.0');
        $this->assertStringContainsString('figures', $note['text']);
        $this->assertStringNotContainsString('script', $note['text']);
        $this->assertSame(SubmissionLogEvent::NotePosted, $this->submission->eventLog()->sole()->event_type);

        $this->postJson("$this->url/notes", ['text' => '<p> </p>'])->assertUnprocessable()->assertJsonValidationErrors('text');
        $this->deleteJson("$this->url/notes/$id")->assertNoContent();
        $this->getJson("$this->url/notes")->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_notes_on_a_submission_are_for_those_who_read_its_history(): void
    {
        foreach ([Role::Author, Role::Assistant] as $role) {
            $this->signInAs($role);
            $this->getJson("$this->url/notes")->assertForbidden();
            $this->postJson("$this->url/notes", ['text' => 'x'])->assertForbidden();
        }
    }

    public function test_everybody_who_works_with_a_file_can_note_something_on_it(): void
    {
        $file = $this->file();
        $note = Note::factory()->for($file, 'owner')->create();

        $this->signInAs(Role::Assistant);
        $url = "$this->url/files/$file->id/notes";
        $own = $this->postJson($url, ['text' => 'The legend is missing.'])->assertCreated()->json('data.id');

        $this->getJson($url)->assertOk()
            ->assertJsonPath('data.0.can.delete', false)
            ->assertJsonPath('data.1.can.delete', true);
        $this->deleteJson("$url/$note->id")->assertForbidden();
        $this->deleteJson("$url/$own")->assertNoContent();
        $this->assertSame(0, $this->submission->eventLog()->count());

        $this->signInAs(Role::SectionEditor);
        $this->deleteJson("$url/$note->id")->assertNoContent();

        $this->signInAs(Role::Author);
        $this->getJson($url)->assertForbidden();
        $this->postJson($url, ['text' => 'x'])->assertForbidden();
    }

    public function test_a_copy_shows_the_notes_of_the_file_it_was_made_from(): void
    {
        $source = $this->file();
        Note::factory()->for($source, 'owner')->create(['contents' => 'Blurred']);
        $copy = $this->file(['source_submission_file_id' => $source->id]);

        $this->signInAs(Role::SectionEditor);
        $this->getJson("$this->url/files/$copy->id/notes")->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.sourceNotes.0.text', 'Blurred');
    }

    public function test_notes_and_messages_of_something_else_are_not_found(): void
    {
        $file = $this->file();
        $note = Note::factory()->for($file, 'owner')->create();
        $elsewhere = Note::factory()->create();

        $this->signInAs(Role::SectionEditor);
        $this->deleteJson("$this->url/notes/$note->id")->assertNotFound();
        $this->deleteJson("$this->url/files/$file->id/notes/$elsewhere->id")->assertNotFound();
    }

    /** @param array<string, mixed> $values */
    private function file(array $values = []): SubmissionFile
    {
        return SubmissionFile::factory()->inStage(FileStage::Submission)->for($this->submission)->create($values);
    }

    private function signInAs(Role $role): User
    {
        $this->assign($user = User::factory()->create()->fresh(), $this->submission, $role);
        Sanctum::actingAs($user);

        return $user;
    }
}
