<?php

namespace Tests\Feature\Installation;

use App\Actions\Journals\CreateJournal;
use App\Actions\Journals\DeleteJournal;
use App\Actions\Journals\UpdateJournal;
use App\Enums\MetadataRequirement;
use App\Enums\PaymentType;
use App\Enums\Role;
use App\Events\JournalAvailabilityChanged;
use App\Events\JournalCreated;
use App\Mail\Variables\JournalVariables;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\EditorialTask;
use App\Models\EmailLogEntry;
use App\Models\EventLogEntry;
use App\Models\Galley;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Note;
use App\Models\OpenPayment;
use App\Models\ReviewAssignment;
use App\Models\ReviewComment;
use App\Models\ReviewForm;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\User;
use App\Models\UserGroup;
use App\Models\UserNotification;
use App\Payments\PaymentData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class JournalLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->admin = $this->userWithRole(Role::SiteAdmin, null);
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_a_new_journal_has_all_its_defaults(): void
    {
        Event::fake([JournalCreated::class]);

        $journal = $this->createJournal()->fresh();

        $this->assertCount(18, $journal->userGroups);
        $this->assertCount(12, $journal->genres);
        $this->assertCount(2, $journal->contributorRoles);
        $this->assertCount(6, $journal->reviewerRecommendations);
        $this->assertCount(10, $journal->taskTemplates);
        $this->assertSame('Articles', $journal->sections->sole()->title->in('en'));
        $this->assertSame(['primary', 'user'], $journal->navigationMenus->pluck('area_name')->sort()->values()->all());
        $this->assertSame(MetadataRequirement::Requested, $journal->keywords);
        $this->assertSame(['en', 'fr_CA'], $journal->locales());
        $this->assertSame(['en'], $journal->formLocales());
        $this->assertTrue($journal->enabled);
        Storage::disk('local')->assertExists("journals/$journal->id");
        Storage::disk('public')->assertExists("journals/$journal->id");
        Event::assertDispatched(JournalCreated::class);
    }

    public function test_the_default_texts_name_the_journal(): void
    {
        $journal = $this->createJournal();

        // Emails fill in the name and the address when they are sent.
        $this->assertStringContainsString('<a href="{$contextUrl}">{$contextName}</a>', $journal->email_signature);
        $this->assertStringContainsString('>Physics Letters</a>', (string) new JournalVariables($journal)->contextSignature());
        $this->assertStringContainsString('href="http://localhost/physics', $journal->begin_submission_help->in('en'));
        $this->assertNotEmpty($journal->privacy_statement->in('fr_CA'));

        foreach ($journal->getAttributes() as $value) {
            $this->assertStringNotContainsString('##', (string) $value);
        }
    }

    public function test_the_creator_becomes_journal_manager(): void
    {
        $journal = $this->createJournal();

        $group = UserGroup::query()->whereHas('memberships', fn ($query) => $query->where('user_id', $this->admin->id))->where('context_id', $journal->id)->sole();
        $this->assertSame('default.groups.name.manager', $group->name_locale_key);
    }

    public function test_default_texts_follow_a_new_path_unless_they_were_edited(): void
    {
        $journal = $this->createJournal();
        $journal->patch(['submission_checklist' => ['en' => 'See http://localhost/physics/about']])->save();

        app(UpdateJournal::class)->handle($journal, ['path' => 'chemistry', 'name' => ['en' => 'Chemistry Letters']]);

        $journal = $journal->fresh();
        $this->assertStringContainsString('href="http://localhost/chemistry', $journal->begin_submission_help->in('en'));
        $this->assertStringContainsString('>Chemistry Letters</a>', (string) new JournalVariables($journal)->contextSignature());
        $this->assertSame('See http://localhost/physics/about', $journal->submission_checklist->in('en'));
    }

    public function test_going_offline_is_announced(): void
    {
        $journal = $this->createJournal();
        Event::fake([JournalAvailabilityChanged::class]);

        app(UpdateJournal::class)->handle($journal, ['contact_name' => 'Somebody']);
        Event::assertNotDispatched(JournalAvailabilityChanged::class);

        app(UpdateJournal::class)->handle($journal, ['enabled' => false]);
        Event::assertDispatchedTimes(JournalAvailabilityChanged::class, 1);
    }

    public function test_a_deleted_journal_leaves_nothing_behind(): void
    {
        $user = User::factory()->create();
        $other = $this->fillJournal($this->createJournal('other'), $user);
        $before = $this->rowCounts();

        $journal = $this->fillJournal($this->createJournal('gone'), $user);
        Storage::disk('local')->put("contexts/$journal->id/library/guide.pdf", 'x');
        $this->assertNotSame($before, $this->rowCounts());

        app(DeleteJournal::class)->handle($journal);

        $this->assertSame($before, $this->rowCounts());
        $this->assertModelExists($other);
        Storage::disk('local')->assertMissing("journals/$journal->id");
        Storage::disk('local')->assertMissing("contexts/$journal->id");
        Storage::disk('local')->assertExists("journals/$other->id");
    }

    private function createJournal(string $path = 'physics'): Journal
    {
        return app(CreateJournal::class)->handle([
            'path' => $path,
            'name' => ['en' => 'Physics Letters'],
            'contact_name' => 'Ada',
            'contact_email' => 'ada@example.org',
        ], $this->admin);
    }

    /** One of everything that a foreign key does not simply delete. */
    private function fillJournal(Journal $journal, User $user): Journal
    {
        $submission = Submission::factory()->for($journal)->create();
        $publication = $submission->currentPublication;
        $publication->update(['keywords' => ['en' => ['light', 'dark']], 'section_id' => $journal->sections()->first()->id]);
        $file = SubmissionFile::factory()->for($submission)->create(['genre_id' => $journal->genres()->first()->id, 'uploader_user_id' => $user->id]);
        Galley::factory()->for($publication)->create(['submission_file_id' => $file->id]);

        $round = ReviewRound::factory()->for($submission)->create(['publication_id' => $publication->id]);
        $form = ReviewForm::factory()->create(['assoc_id' => $journal->id]);
        $review = ReviewAssignment::factory()->create(['review_round_id' => $round->id, 'reviewer_id' => $user->id, 'review_form_id' => $form->id]);
        ReviewComment::factory()->create(['assoc_id' => $review->id]);

        $task = EditorialTask::factory()->withParticipant($user)->create(['assoc_id' => $submission->id, 'created_by' => $user->id]);
        Note::factory()->create(['assoc_type' => $task->getMorphClass(), 'assoc_id' => $task->id, 'user_id' => $user->id]);
        EventLogEntry::factory()->create(['assoc_id' => $submission->id, 'user_id' => $user->id]);
        EventLogEntry::factory()->create(['assoc_type' => $file->getMorphClass(), 'assoc_id' => $file->id, 'user_id' => $user->id]);
        EmailLogEntry::factory()->create(['assoc_id' => $submission->id, 'sender_id' => $user->id]);
        UserNotification::factory()->create(['assoc_type' => $task->getMorphClass(), 'assoc_id' => $task->id, 'context_id' => null, 'user_id' => $user->id]);

        $issue = Issue::factory()->published()->for($journal)->create();
        $journal->update(['current_issue_id' => $issue->id]);
        Category::factory()->for($journal)->create();
        Announcement::factory()->create(['assoc_id' => $journal->id]);
        OpenPayment::create(['payment_data' => new PaymentData(PaymentType::PurchaseSubscription, $journal->id, '1.00', 'EUR', $user->id)]);

        return $journal;
    }

    /** @return array<string, int> by table */
    private function rowCounts(): array
    {
        return collect(Schema::getTableListing(DB::connection()->getDriverName() === 'pgsql' ? 'public' : DB::getDatabaseName(), false))
            ->mapWithKeys(fn (string $table) => [$table => DB::table($table)->count()])
            ->all();
    }
}
