<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\Role;
use Pkp\Core\Jobs\SendBulkEmail;
use Pkp\Core\Mail\News\MessageToUser;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\NotificationOptOut;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Notifications\NotificationPreferences;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class BulkEmailApiTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;

    private string $url;

    private UserGroup $readers;

    private User $reader;

    protected function setUp(): void
    {
        parent::setUp();
        $site = $this->createSite();
        $this->journal = Journal::factory()->create(['contact_name' => 'Contact', 'contact_email' => 'contact@example.org']);
        $site->update(['enable_bulk_emails' => [$this->journal->id]]);
        $this->url = "/api/v2/journals/{$this->journal->path}/bulkEmails";
        $this->reader = User::factory()->create();
        $this->readers = $this->giveRole($this->reader, Role::Reader, $this->journal);
    }

    public function test_everybody_with_the_role_gets_a_message(): void
    {
        Mail::fake();
        $manager = $this->actAs(Role::Manager);
        $authors = $this->giveRole($this->reader, Role::Author, $this->journal); // the same person once more
        $this->member(['disabled' => true]);
        $this->member([], ['date_end' => now()->subDay()]);

        $groups = ['userGroupIds' => [$this->readers->id, $authors->id]];
        $this->getJson("$this->url/recipients?".http_build_query($groups))->assertOk()->assertExactJson(['data' => ['count' => 1]]);
        $this->postJson($this->url, [...$groups, 'subject' => 'News', 'body' => '<p>Dear {$recipientName}</p>', 'copyToSender' => true])
            ->assertStatus(202)->assertExactJson(['data' => ['count' => 2]]);

        Mail::assertQueuedCount(2);
        Mail::assertQueued(MessageToUser::class, fn (MessageToUser $mail) => $mail->hasTo($this->reader->email)
            && str_contains($mail->render(), 'Dear '.e($this->reader->name()))
            && str_contains($mail->render(), 'unsubscribe')
            && $mail->hasFrom('contact@example.org'));
        Mail::assertQueued(MessageToUser::class, fn (MessageToUser $mail) => $mail->hasTo($manager->email));
    }

    public function test_who_has_unsubscribed_gets_none(): void
    {
        Mail::fake();
        $this->actAs(Role::Manager);
        app(NotificationPreferences::class)->stopEmails($this->reader, $this->journal, NotificationType::MessageFromContext);

        $this->postJson($this->url, $this->message())->assertUnprocessable();
        $this->member();
        $this->postJson($this->url, $this->message())->assertStatus(202)->assertJsonPath('data.count', 1);

        Mail::assertQueuedCount(1);
        Mail::assertNotQueued(MessageToUser::class, fn (MessageToUser $mail) => $mail->hasTo($this->reader->email));
    }

    public function test_a_sender_with_the_role_gets_one_email_only(): void
    {
        Mail::fake();
        $manager = $this->actAs(Role::Manager);
        $this->giveRole($manager, Role::Reader, $this->journal);
        $groups = ['userGroupIds' => [$this->readers->id], 'copyToSender' => 1];

        $this->getJson("$this->url/recipients?".http_build_query($groups))->assertOk()->assertJsonPath('data.count', 2);
        $this->postJson($this->url, [...$this->message(), 'copyToSender' => true])->assertStatus(202)->assertJsonPath('data.count', 2);
        Mail::assertQueuedCount(2);
    }

    public function test_who_loses_the_role_before_the_email_leaves_gets_none(): void
    {
        Mail::fake();
        $job = new SendBulkEmail($this->journal, [$this->readers->id], [$this->reader->id], 'News', '<p>Text</p>');
        $this->reader->memberships()->update(['date_end' => now()->subMinute()]);
        app()->call($job->handle(...));
        Mail::assertNothingQueued();
    }

    public function test_who_did_not_agree_to_news_still_gets_messages(): void
    {
        NotificationOptOut::fromNews($this->reader, [$this->journal]);
        $this->actAs(Role::Manager);

        $this->getJson("$this->url/recipients?userGroupIds[]={$this->readers->id}")->assertOk()->assertJsonPath('data.count', 1);
    }

    public function test_many_recipients_are_split_into_jobs(): void
    {
        Queue::fake();
        $this->actAs(Role::Manager);
        User::factory()->count(60)->create()->each(fn (User $user) => $user->memberships()->create(['user_group_id' => $this->readers->id, 'date_start' => now()]));

        DB::enableQueryLog();
        $this->postJson($this->url, $this->message())->assertStatus(202)->assertJsonPath('data.count', 61);

        Queue::assertPushedTimes(SendBulkEmail::class, 2);
        $this->assertLessThanOrEqual(12, count(DB::getQueryLog()));
    }

    public function test_input_is_validated(): void
    {
        $this->actAs(Role::Manager);
        $foreign = UserGroup::factory()->create();
        $empty = UserGroup::factory()->create(['context_id' => $this->journal->id]);

        $this->postJson($this->url, [])->assertUnprocessable()->assertJsonValidationErrors(['userGroupIds', 'subject', 'body']);
        $this->postJson($this->url, [...$this->message(), 'userGroupIds' => [$foreign->id]])->assertUnprocessable()->assertJsonValidationErrors(['userGroupIds.0']);
        $this->postJson($this->url, [...$this->message(), 'userGroupIds' => [$empty->id]])->assertUnprocessable()->assertJsonValidationErrors(['userGroupIds']);

        $this->journal->update(['disable_bulk_email_user_groups' => [$this->readers->id]]);
        $this->postJson($this->url, $this->message())->assertUnprocessable()
            ->assertJsonPath('errors', ['userGroupIds.0' => [__('api.emails.403.notAllowedUserGroup')]]);

        $groups = collect($this->getJson("/api/v2/journals/{$this->journal->path}/userGroups")->assertOk()->json('data'));
        $this->assertFalse($groups->firstWhere('id', $this->readers->id)['receivesBulkEmail']);
        $this->assertTrue($groups->firstWhere('id', $empty->id)['receivesBulkEmail']);
    }

    public function test_permissions(): void
    {
        $this->postJson($this->url, $this->message())->assertUnauthorized();

        $this->actAs(Role::SectionEditor);
        $this->postJson($this->url, $this->message())->assertForbidden();

        $this->actAs(Role::Manager);
        $this->createSite()->update(['enable_bulk_emails' => []]);
        app()->forgetScopedInstances();
        $this->postJson($this->url, $this->message())->assertForbidden();
        $this->getJson("$this->url/recipients?userGroupIds[]={$this->readers->id}")->assertForbidden();
    }

    private function actAs(Role $role): User
    {
        return tap($this->userWithRole($role, $this->journal), fn (User $user) => Sanctum::actingAs($user));
    }

    /**
     * @param  array<string, mixed>  $user
     * @param  array<string, mixed>  $membership
     */
    private function member(array $user = [], array $membership = []): void
    {
        User::factory()->create($user)->memberships()->create(['user_group_id' => $this->readers->id, 'date_start' => now()->subWeek(), ...$membership]);
    }

    /** @return array<string, mixed> */
    private function message(): array
    {
        return ['userGroupIds' => [$this->readers->id], 'subject' => 'News', 'body' => '<p>Text</p>'];
    }
}
