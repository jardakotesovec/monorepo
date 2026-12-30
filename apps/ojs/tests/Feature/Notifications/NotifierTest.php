<?php

namespace Tests\Feature\Notifications;

use App\Enums\JournalNotification;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Pkp\Core\Enums\NotificationChannel;
use Pkp\Core\Enums\NotificationDelivery;
use Pkp\Core\Enums\NotificationLevel;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Mail\News\MessageToUser;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\NotificationOptOut;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserNotification;
use Pkp\Core\Notifications\NotificationPreferences;
use Pkp\Core\Notifications\Notifier;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class NotifierTest extends TestCase
{
    use RefreshDatabase;

    private Submission $submission;

    private Journal $journal;

    private Notifier $notifier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->submission = Submission::factory()->create();
        $this->journal = $this->submission->context;
        $this->notifier = app(Notifier::class);
        Mail::fake();
    }

    public function test_users_are_told_in_the_application_and_by_email_as_they_want(): void
    {
        [$both, $noEmail, $nothing, $disabled, $otherJournal] = User::factory()->count(5)->create();
        $disabled->update(['disabled' => true]);
        $this->optOut($noEmail, NotificationChannel::Email);
        $this->optOut($nothing, NotificationChannel::Any);
        $this->optOut($otherJournal, NotificationChannel::Any, Journal::factory()->create());

        $this->send(NotificationType::NewTask, [$both, $noEmail, $nothing, $disabled, $otherJournal, $both]);

        $this->assertEqualsCanonicalizing([$both->id, $noEmail->id, $otherJournal->id], UserNotification::pluck('user_id')->all());
        $notification = $both->notifications()->sole();
        $this->assertSame([NotificationType::NewTask, NotificationLevel::Task, $this->journal->id], [$notification->type, $notification->level, $notification->context_id]);
        $this->assertTrue($notification->owner->is($this->submission));
        $this->assertMailedTo($both, $otherJournal);
    }

    public function test_a_type_that_is_only_sent_by_email_leaves_nothing_in_the_application(): void
    {
        [$wants, $optedOut] = User::factory()->count(2)->create();
        $this->optOut($optedOut, NotificationChannel::Any, type: NotificationType::NewAnnouncement);

        $this->send(NotificationType::NewAnnouncement, [$wants, $optedOut]);

        $this->assertDatabaseEmpty('notifications');
        $this->assertMailedTo($wants);
    }

    public function test_an_email_is_in_the_language_of_the_reader_and_can_be_turned_off(): void
    {
        $user = User::factory()->create(['locales' => ['fr_CA']]);

        $this->notifier->send(NotificationType::MessageFromContext, $this->journal, [$user],
            mail: fn () => new MessageToUser($this->journal)->written('News', '<p>Hello</p>'));

        Mail::assertQueued(MessageToUser::class, fn (MessageToUser $mail) => $mail->locale === 'fr_CA'
            && $mail->hasTo($user->email, $user->name())
            && str_contains($mail->headers()->text['List-Unsubscribe'], '/unsubscribe?token='));
    }

    public function test_a_type_without_a_choice_is_always_sent(): void
    {
        $this->optOut($user = User::factory()->create(), NotificationChannel::Any, type: NotificationType::ReviewAssignment);

        $this->send(NotificationType::ReviewAssignment, [$user]);

        $this->assertSame(1, $user->notifications()->count());
    }

    public function test_a_new_notification_about_the_same_thing_replaces_the_old_one(): void
    {
        $user = User::factory()->create();
        $this->send(NotificationType::TaskActivity, [$user]);
        $user->notifications()->update(['date_read' => now()]);

        $this->send(NotificationType::TaskActivity, [$user]);

        $this->assertNull($user->notifications()->sole()->date_read);
    }

    public function test_notifications_that_are_done_with_are_removed(): void
    {
        [$one, $two] = User::factory()->count(2)->create();
        $this->send(NotificationType::NewTask, [$one, $two]);
        $this->send(NotificationType::TaskActivity, [$one, $two]);

        $this->notifier->clear($this->submission, NotificationType::NewTask, $one);
        $this->assertSame(NotificationType::TaskActivity, $one->notifications()->sole()->type);
        $this->assertSame(2, $two->notifications()->count());

        $this->notifier->clear($this->submission);
        $this->assertDatabaseEmpty('notifications');
    }

    public function test_the_number_of_queries_does_not_depend_on_the_number_of_users(): void
    {
        $users = User::factory()->count(20)->create();
        DB::enableQueryLog();

        $this->notifier->send(NotificationType::NewTask, $this->journal, $users, $this->submission);

        $this->assertSame(20, UserNotification::count());
        $this->assertLessThanOrEqual(5, count(DB::getQueryLog()));
    }

    public function test_preferences_are_stored_per_journal(): void
    {
        $preferences = app(NotificationPreferences::class);
        $user = User::factory()->create();

        foreach (NotificationDelivery::choicesFor(NotificationType::NewTask) as $delivery) {
            $preferences->set($user, $this->journal, NotificationType::NewTask, $delivery);
            $this->assertSame($delivery, $preferences->of($user, $this->journal)[NotificationType::NewTask->value]);
        }

        $preferences->set($user, $this->journal, JournalNotification::IssuePublished, NotificationDelivery::None);
        $this->assertSame(NotificationDelivery::None, $preferences->of($user, $this->journal)[JournalNotification::IssuePublished->value]);
        $this->assertSame(NotificationDelivery::Email, $preferences->of($user, Journal::factory()->create())[JournalNotification::IssuePublished->value]);
    }

    public function test_every_type_has_a_text(): void
    {
        foreach (NotificationType::cases() as $type) {
            $this->assertNotSame($type->message(), __($type->message()), $type->name);
        }
    }

    /** @param list<User> $users */
    private function send(NotificationType $type, array $users): void
    {
        $this->notifier->send($type, $this->journal, $users, $this->submission, mail: fn (User $user) => new class extends Mailable {});
    }

    private function optOut(User $user, NotificationChannel $channel, ?Journal $journal = null, NotificationType $type = NotificationType::NewTask): void
    {
        NotificationOptOut::factory()->create([
            'user_id' => $user->id, 'context_id' => ($journal ?? $this->journal)->id, 'setting_name' => $channel, 'setting_value' => $type,
        ]);
    }

    private function assertMailedTo(User ...$users): void
    {
        Mail::assertQueuedCount(count($users));

        foreach ($users as $user) {
            $this->assertCount(1, Mail::queued(Mailable::class, fn (Mailable $mail) => $mail->hasTo($user->email)), $user->email);
        }
    }
}
