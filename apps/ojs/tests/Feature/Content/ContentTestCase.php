<?php

namespace Tests\Feature\Content;

use App\Models\Issue;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Files\Uploads;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Tests\RefreshDatabase;
use Tests\TestCase;

/** For what a journal shows besides its articles: a journal, its address and people to act as. */
abstract class ContentTestCase extends TestCase
{
    use RefreshDatabase;

    protected Journal $journal;

    protected string $url;

    protected function setUp(): void
    {
        parent::setUp();
        // The database rounds, so that what begins now could begin a moment later.
        $this->freezeSecond();
        Storage::fake('local');
        Storage::fake('public');
        $this->createSite();
        $this->journal = Journal::factory()->create(['supported_form_locales' => ['en', 'fr_CA']]);
        $this->url = "/api/v2/journals/{$this->journal->path}";
    }

    protected function actAs(Role $role): User
    {
        return tap($this->userWithRole($role, $this->journal), fn (User $user) => Sanctum::actingAs($user));
    }

    protected function upload(User $user, ?UploadedFile $file = null): int
    {
        return app(Uploads::class)->add($file ?? UploadedFile::fake()->image('picture.png', 40, 30), $user)->id;
    }

    /** @param array<string, mixed> $attributes of the current version */
    protected function article(Issue $issue, PublicationStatus $status = PublicationStatus::Published, array $attributes = []): Publication
    {
        $submission = Submission::factory()->create([
            'context_id' => $issue->journal_id,
            'status' => $status === PublicationStatus::Published ? SubmissionStatus::Published : SubmissionStatus::Scheduled,
        ]);
        $publication = $submission->currentPublication()->first();
        $publication->update([
            'issue_id' => $issue->id,
            'section_id' => $attributes['section_id'] ?? Section::factory()->create(['journal_id' => $issue->journal_id])->id,
            'status' => $status,
            'date_published' => $status === PublicationStatus::Published ? now() : null,
            ...$attributes,
        ]);

        return $publication;
    }
}
