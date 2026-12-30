<?php

namespace Tests\Feature\Activity;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Activity\EventText;
use Pkp\Core\Auth\Impersonation;
use Pkp\Core\Enums\EditorialTaskType;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Enums\TaskLogEvent;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    private Submission $submission;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->submission = Submission::factory()->create(['date_last_activity' => now()->subYear()]);
        $this->user = User::factory()->create(['username' => 'anna', 'given_name' => ['en' => 'Anna'], 'family_name' => ['en' => 'Editor']]);
    }

    public function test_it_records_who_did_what(): void
    {
        $entry = app(ActivityLog::class)->record($this->submission, SubmissionLogEvent::ReviewerAssigned, $this->user, [
            'reviewer_name' => 'Rita Reviewer', 'round' => 2, 'submission_id' => $this->submission->id,
        ])->fresh();

        $this->assertSame(SubmissionLogEvent::ReviewerAssigned, $entry->event_type);
        $this->assertSame("Rita Reviewer has been assigned to review submission {$this->submission->id} for review round 2.", app(EventText::class)->of($entry));
        $this->assertSame('Anna Editor', app(EventText::class)->actor($entry));
        $this->assertTrue($this->submission->fresh()->date_last_activity->isToday());
    }

    public function test_the_submission_is_touched_when_the_transaction_is_through(): void
    {
        DB::transaction(function (): void {
            app(ActivityLog::class)->record($this->submission, SubmissionLogEvent::ReviewerAssigned, $this->user);
            $this->assertFalse($this->submission->fresh()->date_last_activity->isToday());
        });
        $this->assertTrue($this->submission->fresh()->date_last_activity->isToday());
    }

    public function test_it_names_the_person_and_the_account_while_working_as_another_user(): void
    {
        $admin = User::factory()->create(['given_name' => ['en' => 'Sara'], 'family_name' => ['en' => 'Admin']]);
        app(Impersonation::class)->start($admin, $this->user);

        $entry = app(ActivityLog::class)->record($this->submission, SubmissionLogEvent::Submitted, $this->user);

        $this->assertSame([$admin->id, $this->user->id], [$entry->user_id, $entry->impersonated_user_id]);
        $this->assertSame('Sara Admin (acting as Anna Editor)', app(EventText::class)->actor($entry));
    }

    public function test_what_the_system_does_has_no_actor(): void
    {
        $entry = app(ActivityLog::class)->record($this->submission, SubmissionLogEvent::Published, null, message: 'publication.event.scheduled');

        $this->assertNull($entry->user_id);
        $this->assertNull(app(EventText::class)->actor($entry));
        $this->assertSame('The submission was scheduled for publication.', app(EventText::class)->of($entry));
    }

    public function test_a_file_event_is_in_the_history_of_the_file_and_of_the_submission(): void
    {
        $file = SubmissionFile::factory()->inStage(FileStage::Submission)->for($this->submission)->create(['name' => ['en' => 'article.pdf']]);

        app(ActivityLog::class)->recordFile($file, SubmissionLogEvent::FileUploaded, $this->user);

        $text = "A file \"article.pdf\" was uploaded for submission {$this->submission->id} by anna.";
        $this->assertSame($text, app(EventText::class)->of($file->eventLog()->sole()));
        $this->assertSame($text, app(EventText::class)->of($this->submission->eventLog()->sole()));
    }

    public function test_dates_and_types_are_written_out(): void
    {
        $task = EditorialTask::factory()->create();

        $entry = app(ActivityLog::class)->record($task, TaskLogEvent::Closed, $this->user, ['username' => 'anna', 'task_type' => EditorialTaskType::Task]);
        $moved = app(ActivityLog::class)->record($task, TaskLogEvent::DueDateModified, $this->user, [
            'username' => 'anna', 'task_date_due_old' => '2026-01-02', 'task_date_due_new' => '2026-03-04',
        ]);

        $today = now()->format('Y-m-d');
        $this->assertSame("Task closed by anna on $today", app(EventText::class)->of($entry->fresh()));
        $this->assertSame("Due date changed from 2026-01-02 to 2026-03-04 by anna on $today", app(EventText::class)->of($moved->fresh()));
    }

    public function test_every_event_has_a_text(): void
    {
        foreach ([...SubmissionLogEvent::cases(), ...TaskLogEvent::cases()] as $event) {
            $this->assertNotSame($event->message(), __($event->message()), $event->name);
        }
    }
}
