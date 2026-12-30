<?php

namespace Tests\Feature\Content;

use App\Models\Issue;
use App\Models\IssueFile;
use App\Models\IssueGalley;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Enums\Role;

final class IssueGalleyApiTest extends ContentTestCase
{
    private Issue $issue;

    protected function setUp(): void
    {
        parent::setUp();
        $this->issue = Issue::factory()->for($this->journal)->create();
        $this->url .= "/issues/{$this->issue->id}/galleys";
    }

    public function test_a_galley_is_added_changed_and_deleted(): void
    {
        $user = $this->actAs(Role::Manager);
        $pdf = fn (string $text) => $this->upload($user, UploadedFile::fake()->createWithContent('whole issue.pdf', "%PDF-1.4 $text"));

        $id = $this->postJson($this->url, ['label' => 'PDF', 'locale' => 'en', 'uploadId' => $pdf('one')])
            ->assertCreated()->assertJson(['data' => ['label' => 'PDF', 'file' => ['name' => 'whole issue.pdf', 'type' => 'application/pdf']]])->json('data.id');
        $this->assertStringContainsString('one', $this->get("$this->url/$id/content")->assertOk()->streamedContent());

        $this->patchJson("$this->url/$id", ['label' => 'Complete', 'urlPath' => 'complete', 'uploadId' => $pdf('two')])->assertOk()->assertJsonPath('data.urlPath', 'complete');
        $this->assertStringContainsString('two', $this->get("$this->url/$id/content")->streamedContent());
        $this->assertCount(1, Storage::disk('local')->allFiles("journals/{$this->journal->id}/issues"));

        $this->deleteJson("$this->url/$id")->assertNoContent();
        $this->assertSame([], Storage::disk('local')->allFiles("journals/{$this->journal->id}/issues"));
        $this->assertSame(0, IssueFile::query()->count());
    }

    public function test_input_is_validated(): void
    {
        $this->actAs(Role::Manager);
        $this->galley(['url_path' => 'taken']);
        $strangersUpload = $this->upload($this->userWithRole(Role::Manager, $this->journal));

        $this->postJson($this->url, ['urlPath' => 'taken', 'locale' => 'xx', 'uploadId' => $strangersUpload])
            ->assertJsonValidationErrors(['label', 'urlPath', 'locale', 'uploadId']);
    }

    public function test_a_language_that_the_journal_gave_up_can_stay(): void
    {
        $this->actAs(Role::Manager);
        $galley = $this->galley(['locale' => 'de']);

        $this->patchJson("$this->url/$galley->id", ['label' => 'Heft', 'locale' => 'de'])->assertOk()->assertJsonPath('data.label', 'Heft');
        $this->patchJson("$this->url/$galley->id", ['locale' => 'es'])->assertJsonValidationErrors(['locale']);
    }

    public function test_galleys_are_ordered(): void
    {
        $this->actAs(Role::Manager);
        [$a, $b, $c] = [$this->galley(), $this->galley(), $this->galley()];

        $this->putJson("$this->url/order", ['galleyIds' => [$c->id, $a->id]])->assertNoContent();
        $this->getJson($this->url)->assertJsonPath('data.*.id', [$c->id, $a->id, $b->id]);
        $this->putJson("$this->url/order", ['galleyIds' => [IssueGalley::factory()->create()->id]])->assertConflict()->assertJsonPath('code', 'list_changed');
    }

    public function test_files_go_with_the_issue(): void
    {
        $this->actAs(Role::Manager);
        $path = $this->galley()->file->setRelation('issue', $this->issue)->path();
        Storage::disk('local')->put($path, 'x');

        $this->deleteJson("/api/v2/journals/{$this->journal->path}/issues/{$this->issue->id}")->assertNoContent();

        Storage::disk('local')->assertMissing($path);
    }

    public function test_galleys_of_another_issue_are_not_found(): void
    {
        $this->actAs(Role::Manager);
        $other = IssueGalley::factory()->create();

        $this->getJson("$this->url/$other->id")->assertNotFound();
        $this->getJson("$this->url/$other->id/content")->assertNotFound();
        $this->deleteJson("$this->url/$other->id")->assertNotFound();
    }

    /** @param array<string, mixed> $attributes */
    private function galley(array $attributes = []): IssueGalley
    {
        return IssueGalley::factory()->for($this->issue)->create($attributes)->load('file');
    }
}
