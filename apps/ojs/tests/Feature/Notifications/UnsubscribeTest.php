<?php

namespace Tests\Feature\Notifications;

use App\Enums\JournalNotification;
use Pkp\Core\Enums\NotificationDelivery;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserNotification;
use Pkp\Core\Notifications\NotificationKind;
use Pkp\Core\Notifications\NotificationPreferences;
use Pkp\Core\Notifications\UnsubscribeLink;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class UnsubscribeTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->journal = Journal::factory()->create(['name' => ['en' => 'Journal of Tests'], 'supported_locales' => ['en', 'fr_CA']]);
        $this->user = User::factory()->create();
    }

    public function test_the_link_leads_to_a_page_that_turns_off_emails(): void
    {
        app()->setLocale('fr_CA');
        $url = UnsubscribeLink::to($this->user, NotificationType::NewTask, $this->journal);

        $this->get($url)->assertOk()->assertSee($this->user->email)->assertSee('Journal of Tests')->assertSee('name="types[]"', false);
        $this->assertSame(NotificationDelivery::AppAndEmail, $this->delivery(NotificationType::NewTask));

        $this->post($url, ['types' => [NotificationType::NewTask->value, JournalNotification::IssuePublished->value]])->assertOk();

        $this->assertSame(NotificationDelivery::App, $this->delivery(NotificationType::NewTask));
        $this->assertSame(NotificationDelivery::None, $this->delivery(JournalNotification::IssuePublished));
        $this->assertSame(NotificationDelivery::Email, $this->delivery(NotificationType::NewAnnouncement));
    }

    public function test_it_does_not_offer_a_report_that_the_journal_does_not_send(): void
    {
        $url = UnsubscribeLink::to($this->user, NotificationType::NewTask, $this->journal);
        $report = 'Statistics report summary.';
        $this->get($url)->assertOk()->assertSee($report);

        $this->journal->update(['editorial_stats_email' => false]);
        $this->get($url)->assertOk()->assertDontSee($report);
        $this->post($url, ['types' => [NotificationType::EditorialReport->value]])->assertOk();
    }

    public function test_the_link_works_in_another_language(): void
    {
        $url = UnsubscribeLink::to($this->user, NotificationType::NewTask, $this->journal);

        $this->get(str_replace("/{$this->journal->path}/en/", "/{$this->journal->path}/fr_CA/", $url))->assertOk();
    }

    public function test_a_mail_program_turns_it_off_with_one_request(): void
    {
        $url = UnsubscribeLink::to($this->user, NotificationType::NewAnnouncement, $this->journal);

        $this->post($url, ['List-Unsubscribe' => 'One-Click'])->assertOk();
        $this->post($url, ['List-Unsubscribe' => 'One-Click'])->assertOk();

        $this->assertSame(NotificationDelivery::None, $this->delivery(NotificationType::NewAnnouncement));
        $this->assertSame(1, $this->user->notificationOptOuts()->count());
    }

    public function test_invalid_input_changes_nothing(): void
    {
        $url = UnsubscribeLink::to($this->user, NotificationType::NewTask, $this->journal);

        $this->from($url)->post($url)->assertRedirect($url)->assertSessionHasErrors('types');
        $this->from($url)->post($url, ['types' => [1]])->assertSessionHasErrors('types.0');
        $this->assertSame(0, $this->user->notificationOptOuts()->count());
    }

    public function test_a_wrong_token_or_one_of_another_journal_is_refused(): void
    {
        $page = strtok(UnsubscribeLink::to($this->user, NotificationType::NewTask, $this->journal), '?');
        $other = UnsubscribeLink::to($this->user, NotificationType::NewTask, Journal::factory()->create());

        $this->get($page)->assertNotFound();
        $this->get("$page?token=abc")->assertNotFound();
        $this->get("$page?token[]=abc")->assertNotFound();
        $this->post($page.'?'.parse_url($other, PHP_URL_QUERY), ['List-Unsubscribe' => 'One-Click'])->assertNotFound();
        $this->assertSame(0, $this->user->notificationOptOuts()->count());
    }

    public function test_links_in_old_emails_still_work(): void
    {
        config(['pkp.legacy_secret' => 'secret']);
        $notification = UserNotification::factory()->create([
            'user_id' => $this->user->id, 'context_id' => $this->journal->id, 'type' => NotificationType::NewTask,
        ]);
        $page = strtok(UnsubscribeLink::to($this->user, NotificationType::NewTask, $this->journal), '?');
        $old = str_replace('/unsubscribe', '/notification/unsubscribe', $page)."?id=$notification->id&validate=";

        $new = $this->get($old.$this->token("unsubscribe-{$this->journal->id}-{$this->user->id}-$notification->id"))->assertRedirect()->headers->get('Location');
        $this->get($new)->assertOk()->assertSee($this->user->email);

        $this->get($old.$this->token('unsubscribe-1-1-1'))->assertNotFound();
        $this->get($old)->assertNotFound();
    }

    private function delivery(NotificationKind $type): NotificationDelivery
    {
        return app(NotificationPreferences::class)->of($this->user, $this->journal)[$type->value];
    }

    private function token(string $content): string
    {
        $encode = fn (string $part) => rtrim(strtr(base64_encode($part), '+/', '-_'), '=');
        $signed = $encode('{"typ":"JWT","alg":"HS256"}').'.'.$encode(json_encode([$content]));

        return $signed.'.'.$encode(hash_hmac('sha256', $signed, 'secret', true));
    }
}
