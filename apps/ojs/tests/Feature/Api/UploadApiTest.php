<?php

namespace Tests\Feature\Api;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Enums\Role;
use Pkp\Core\Files\FileName;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\TemporaryFile;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class UploadApiTest extends TestCase
{
    use RefreshDatabase;

    private string $url;

    private Journal $journal;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->createSite();
        $this->journal = Journal::factory()->create();
        $this->url = "/api/v2/journals/{$this->journal->path}/uploads";
    }

    public function test_a_file_is_kept_privately_under_a_new_name(): void
    {
        $user = $this->userWithRole(Role::Author, $this->journal);
        $file = UploadedFile::fake()->createWithContent('My study.php', 'text');

        $id = $this->actingAs($user)->post($this->url, ['file' => $file], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('data.name', 'My study.php')->json('data.id');

        $upload = TemporaryFile::findOrFail($id);
        $this->assertSame($user->id, $upload->user_id);
        $this->assertStringNotContainsString('php', $upload->path());
        Storage::disk('local')->assertExists($upload->path());
    }

    public function test_only_the_owner_can_delete_an_upload(): void
    {
        $owner = $this->userWithRole(Role::Author, $this->journal);
        $id = $this->actingAs($owner)->post($this->url, ['file' => UploadedFile::fake()->create('a.pdf', 1)], ['Accept' => 'application/json'])->json('data.id');
        $path = TemporaryFile::findOrFail($id)->path();

        $this->actingAs($this->userWithRole(Role::Manager, $this->journal))->deleteJson("$this->url/$id")->assertNotFound();
        Storage::disk('local')->assertExists($path);

        $this->actingAs($owner)->deleteJson("$this->url/$id")->assertNoContent();
        Storage::disk('local')->assertMissing($path);
        $this->assertNull(TemporaryFile::find($id));
    }

    public function test_a_request_without_a_file_or_without_an_account_is_refused(): void
    {
        $this->postJson($this->url)->assertUnauthorized();
        $this->actingAs($this->userWithRole(Role::Author, $this->journal))->postJson($this->url)->assertUnprocessable();
    }

    public function test_nobody_can_fill_the_disk(): void
    {
        config(['pkp.upload_quota' => 1]);
        $send = fn (int $kilobytes) => $this->post($this->url, ['file' => UploadedFile::fake()->create('a.pdf', $kilobytes)], ['Accept' => 'application/json']);
        $this->actingAs($this->userWithRole(Role::Author, $this->journal));

        // One large file is possible, the next one not before it is used or removed.
        $id = $send(3000)->assertCreated()->json('data.id');
        $send(1)->assertUnprocessable()->assertJsonPath('errors.file.0', __('api.uploads.quotaReached', ['size' => 1]));
        $this->deleteJson("$this->url/$id")->assertNoContent();
        $send(1)->assertCreated();

        $this->actingAs($this->userWithRole(Role::Author, $this->journal));
        $send(1)->assertCreated();
    }

    public function test_the_limit_of_requests_is_for_each_user_and_each_route(): void
    {
        $this->freezeTime();
        $upload = fn () => $this->postJson($this->url);
        $this->actingAs($this->userWithRole(Role::Author, $this->journal));

        foreach (range(1, 120) as $ignored) {
            $upload();
        }

        $upload()->assertTooManyRequests()->assertJsonPath('detail', __('api.429.tooManyRequests', ['seconds' => 60]));
        $this->postJson('/api/v2/passwordConfirmation')->assertUnprocessable();
        $this->actingAs($this->userWithRole(Role::Author, $this->journal));
        $upload()->assertUnprocessable();
    }

    public function test_names_from_outside_are_made_safe(): void
    {
        $this->assertSame('passwd', FileName::clean('../../etc/passwd'));
        $this->assertSame('a.pdf', FileName::clean('C:\\files\\a.pdf'));
        $this->assertSame('file', FileName::clean("\x00"));
        $this->assertSame(127, mb_strlen(FileName::clean(str_repeat('é', 300).'.pdf')));
        $this->assertSame('txt', FileName::safeExtension('shell.PHP'));
        $this->assertSame('tar.gz', FileName::safeExtension('data.tar.gz'));
    }
}
