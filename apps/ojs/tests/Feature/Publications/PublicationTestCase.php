<?php

namespace Tests\Feature\Publications;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ContributorRole;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Tests\RefreshDatabase;
use Tests\TestCase;

abstract class PublicationTestCase extends TestCase
{
    use RefreshDatabase;

    protected Journal $journal;

    protected Section $section;

    protected User $manager;

    protected string $url;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private');
        Storage::fake('public');
        Mail::fake();

        $this->createSite();
        $this->journal = Journal::factory()->create();
        $this->section = Section::factory()->for($this->journal)->create();
        ContributorRole::factory()->for($this->journal)->create();
        $this->manager = $this->userWithRole(Role::Manager, $this->journal);
        $this->url = "/api/v2/journals/{$this->journal->path}";
    }

    /** @param array<string, mixed> $attributes of the publication */
    protected function submission(array $attributes = [], WorkflowStage $stage = WorkflowStage::Production): Submission
    {
        $submission = Submission::factory()->for($this->journal)->create(['stage_id' => $stage]);
        $submission->currentPublication->update(['section_id' => $this->section->id, ...$attributes]);

        return $submission->fresh();
    }

    protected function draft(User $author): Submission
    {
        $submission = Submission::factory()->draft()->for($this->journal)->create();
        $submission->currentPublication->update(['section_id' => $this->section->id]);
        $this->assign($author, $submission, Role::Author, ['can_change_metadata' => true]);

        return $submission->fresh();
    }

    /** Somebody who wrote it, with this right to change it. */
    protected function author(Submission $submission, bool $canEdit = true): User
    {
        return tap(User::factory()->create(), fn (User $user) => $this->assign($user, $submission, Role::Author, ['can_change_metadata' => $canEdit]));
    }

    /** @param array<string, mixed> $attributes */
    protected function contributor(Publication $publication, array $attributes = []): Contributor
    {
        return Contributor::factory()->for($publication)->create($attributes);
    }

    protected function to(Submission $submission, string $path = ''): string
    {
        return "$this->url/submissions/$submission->id".($path === '' ? '' : "/$path");
    }

    protected function toPublication(Publication $publication, string $path = ''): string
    {
        return $this->to($publication->submission, "publications/$publication->id".($path === '' ? '' : "/$path"));
    }

    protected function actAs(User $user): User
    {
        Sanctum::actingAs($user, ['*']);

        return $user;
    }

    protected function numbered(VersionStage $stage = VersionStage::VersionOfRecord, int $major = 1, int $minor = 0): array
    {
        return ['version_stage' => $stage, 'version_major' => $major, 'version_minor' => $minor];
    }
}
