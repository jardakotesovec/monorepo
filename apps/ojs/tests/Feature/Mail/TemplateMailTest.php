<?php

namespace Tests\Feature\Mail;

use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\TestWith;
use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\InvitationType;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\Role;
use Pkp\Core\Events\MailComposing;
use Pkp\Core\Installation\EmailTexts;
use Pkp\Core\Mail\Accounts\ConfirmEmailForContext;
use Pkp\Core\Mail\News\MessageToUser;
use Pkp\Core\Mail\Reviews\MessageToReviewer;
use Pkp\Core\Mail\Reviews\ReviewReminder;
use Pkp\Core\Mail\Reviews\ReviewRequest;
use Pkp\Core\Mail\Submissions\SubmissionAcknowledgement;
use Pkp\Core\Mail\Submissions\SubmissionNeedsEditor;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\DefaultEmailTemplate;
use Pkp\Core\Models\EmailLogEntry;
use Pkp\Core\Models\EmailTemplate;
use Pkp\Core\Models\Invitation;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Notifications\Notifier;
use Pkp\Core\Notifications\UnsubscribeLink;
use RuntimeException;
use Symfony\Component\Mime\Email;
use Tests\ReadsSentMail;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class TemplateMailTest extends TestCase
{
    use ReadsSentMail, RefreshDatabase;

    private Journal $journal;

    private Submission $submission;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->journal = Journal::factory()->create([
            'name' => ['en' => 'Physics & Co', 'fr_CA' => 'Physique'],
            'contact_name' => 'Contact',
            'contact_email' => 'contact@example.org',
        ]);
        $this->submission = Submission::factory()->create(['context_id' => $this->journal->id]);
        $this->submission->loadMissing('currentPublication')->currentPublication->update(['title' => ['en' => 'On <i>E. coli</i>', 'fr_CA' => 'Sur <i>E. coli</i>']]);
        Contributor::factory()->create(['publication_id' => $this->submission->current_publication_id, 'given_name' => ['en' => 'Ana'], 'family_name' => ['en' => 'Silva']]);
    }

    public function test_values_are_escaped_and_not_filled_again(): void
    {
        $user = User::factory()->create(['given_name' => ['en' => '<b>Eve</b>'], 'family_name' => ['en' => '{$contextName}'], 'locales' => ['en']]);

        $email = $this->send($user, new SubmissionAcknowledgement($this->submission)->written(
            '<P&D> {$contextName}: {$submissionTitle} {$recipientName}',
            '<p>{$recipientName} {$submissionTitle} {$contextName} {$unknown}</p>',
        ));

        $this->assertStringContainsString('<p>&lt;b&gt;Eve&lt;/b&gt; {$contextName} On <i>E. coli</i> Physics &amp; Co {$unknown}</p>', $email->getHtmlBody());
        $this->assertSame('<P&D> Physics & Co: On E. coli <b>Eve</b> {$contextName}', $email->getSubject());
    }

    public function test_the_text_of_the_journal_is_sent_in_the_language_of_the_recipient(): void
    {
        $this->template('SUBMISSION_ACK', ['en' => 'Received', 'fr_CA' => 'Reçu'], ['en' => 'We have {$submissionTitle}', 'fr_CA' => 'Nous avons {$submissionTitle}']);

        $french = $this->send($this->reader(['fr_CA', 'en']), new SubmissionAcknowledgement($this->submission));
        $this->assertSame('Reçu', $french->getSubject());
        $this->assertStringContainsString('Nous avons Sur <i>E. coli</i>', $french->getHtmlBody());
        $this->assertStringContainsString('<html lang="fr-CA">', $french->getHtmlBody());

        // A language that the journal does not use.
        $this->assertSame('Received', $this->send($this->reader(['de']), new SubmissionAcknowledgement($this->submission))->getSubject());
        $this->assertSame('Received', $this->send($this->reader([]), new SubmissionAcknowledgement($this->submission))->getSubject());
    }

    public function test_a_language_without_a_body_is_not_mixed_with_another(): void
    {
        $this->template('SUBMISSION_ACK', ['en' => 'Received', 'fr_CA' => 'Reçu'], ['en' => 'We have it']);
        app(EmailTexts::class)->install(['en']);

        $this->assertSame('Received', $this->send($this->reader(['fr_CA']), new SubmissionAcknowledgement($this->submission))->getSubject());
    }

    public function test_an_email_of_which_only_the_name_is_installed_has_the_text_of_the_application(): void
    {
        DefaultEmailTemplate::query()->create(['email_key' => 'SUBMISSION_ACK', 'locale' => 'cy', 'name' => 'Diolch', 'subject' => '', 'body' => '']);

        $this->assertStringContainsString('Physics & Co', $this->send($this->reader(['en']), new SubmissionAcknowledgement($this->submission))->getSubject());
    }

    public function test_an_email_comes_from_the_person_who_sends_it_or_from_the_journal(): void
    {
        $editor = $this->userWithRole(Role::SectionEditor, $this->journal);
        $editor->update(['signature' => ['en' => '<p>Dr. Editor</p>']]);

        $byEditor = $this->send($this->reader(), new MessageToUser($this->journal)->sentBy($editor)->written('Hello', '{$senderName} {$signature}'));
        $this->assertSame($editor->email, $byEditor->getFrom()[0]->getAddress());
        $this->assertStringContainsString(e($editor->name()).' <p>Dr. Editor</p>', $byEditor->getHtmlBody());

        $bySystem = $this->send($this->reader(), new MessageToUser($this->journal)->written('Hello', '{$senderName} {$signature}'));
        $this->assertSame('contact@example.org', $bySystem->getFrom()[0]->getAddress());
        $this->assertStringContainsString('Contact <p>Contact</p>', $bySystem->getHtmlBody());
    }

    public function test_who_confirms_an_address_can_ask_the_support(): void
    {
        $sender = fn () => $this->send($this->reader(), new ConfirmEmailForContext($this->journal, 'https://example.org/key'))->getFrom()[0]->getAddress();

        $this->journal->update(['support_name' => 'Support', 'support_email' => 'support@example.org']);
        $this->assertSame('support@example.org', $sender());
        $this->journal->update(['support_name' => null, 'support_email' => null]);
        $this->assertSame('contact@example.org', $sender());
    }

    public function test_an_email_about_a_submission_is_logged(): void
    {
        $editor = $this->userWithRole(Role::SectionEditor, $this->journal);
        $review = $this->review();

        $mail = new ReviewReminder($review)->sentBy($editor)->written('Please', '<p>{$submissionTitle}</p>');
        Mail::to($review->reviewer)->cc('copy@example.org')->send($mail);

        $entry = EmailLogEntry::query()->with('recipientUsers')->sole();
        $this->assertSame($this->submission->id, $entry->assoc_id);
        $this->assertSame($this->submission->getMorphClass(), $entry->assoc_type);
        $this->assertSame(EmailLogEvent::ReviewerReminded, $entry->event_type);
        $this->assertSame($editor->id, $entry->sender_id);
        $this->assertSame("\"{$editor->name()}\" <$editor->email>", $entry->from_address);
        $this->assertSame("\"{$review->reviewer->name()}\" <{$review->reviewer->email}>", $entry->recipients);
        $this->assertSame('copy@example.org', $entry->cc_recipients);
        $this->assertSame('<p>On <i>E. coli</i></p>', $entry->body);
        $this->assertSame([$review->reviewer_id], $entry->recipientUsers->modelKeys());
        $this->assertNull($entry->date_failed);

        $this->send($this->reader(), new MessageToUser($this->journal)->written('Hello', 'Not about a submission'));
        $this->assertSame(1, EmailLogEntry::query()->count());
    }

    public function test_links_that_sign_in_are_sent_but_not_logged(): void
    {
        $this->journal->update(['reviewer_access_keys_enabled' => true]);
        $review = $this->review();

        $mail = new ReviewRequest($review)->written('Please', '<a href="{$reviewAssignmentUrl}">Review</a>');
        $this->assertArrayNotHasKey('reviewAssignmentUrl', $mail->preview('en'));
        $this->assertSame(0, Invitation::query()->count());

        $email = $this->send($review->reviewer, $mail);

        $this->assertStringNotContainsString('{$reviewAssignmentUrl}', $email->getHtmlBody());
        $this->assertSame('<a href="{$reviewAssignmentUrl}">Review</a>', EmailLogEntry::query()->sole()->body);
        $this->assertSame(InvitationType::ReviewerAccess, Invitation::query()->sole()->type);
    }

    #[TestWith(['<img src="https://example.net/?{$reviewAssignmentUrl}">'])]
    #[TestWith(['<img alt=">" src="https://example.net/?{$reviewAssignmentUrl}'])]
    #[TestWith(['<style>p { background: url(https://example.net/{$reviewAssignmentUrl}) }</style>'])]
    #[TestWith(['<a href="https://example.net/{$journalName}/{$reviewAssignmentUrl}">Review</a>'])]
    public function test_links_that_sign_in_do_not_get_to_whoever_wrote_the_text(string $body): void
    {
        $this->journal->update(['reviewer_access_keys_enabled' => true]);
        $review = $this->review();
        $email = $this->send($review->reviewer, new ReviewRequest($review)->written('Please {$reviewAssignmentUrl}', $body));

        $this->assertStringContainsString('{$reviewAssignmentUrl}', $email->getHtmlBody());
        $this->assertSame('Please {$reviewAssignmentUrl}', $email->getSubject());
        $this->assertSame(0, Invitation::query()->count());
    }

    public function test_reviewers_of_a_double_anonymous_review_do_not_learn_the_authors(): void
    {
        $anonymous = $this->review();
        $open = $this->review(ReviewMethod::Open);
        $text = fn (ReviewAssignment $review) => new MessageToReviewer($review)->written('Hello', '[{$authors}|{$authorsShort}]');

        $this->assertStringContainsString('[|]', $this->send($anonymous->reviewer, $text($anonymous))->getHtmlBody());
        $this->assertStringContainsString('[Ana Silva|Silva]', $this->send($open->reviewer, $text($open))->getHtmlBody());
    }

    public function test_the_footer_to_unsubscribe_needs_a_link(): void
    {
        $manager = $this->userWithRole(Role::Manager, $this->journal);
        $link = UnsubscribeLink::to($manager, NotificationType::EditorAssignmentRequired, $this->journal);

        $with = $this->send($manager, new SubmissionNeedsEditor($this->submission)->unsubscribeAt($link));
        $this->assertStringContainsString(e($link), $with->getHtmlBody());
        $this->assertSame("<$link>", $with->getHeaders()->get('List-Unsubscribe')->getBodyAsString());
        $this->assertStringNotContainsString('nsubscribe', EmailLogEntry::query()->sole()->body);

        $without = $this->send($manager, new SubmissionNeedsEditor($this->submission));
        $this->assertStringNotContainsString('unsubscribe', $without->getHtmlBody());
        $this->assertFalse($without->getHeaders()->has('List-Unsubscribe'));
    }

    public function test_the_link_to_unsubscribe_is_in_the_language_of_the_email(): void
    {
        $this->journal->update(['supported_locales' => ['en', 'fr_CA']]);
        $manager = $this->userWithRole(Role::Manager, $this->journal);
        $manager->update(['locales' => ['en']]);
        app()->setLocale('fr_CA');

        app(Notifier::class)->send(NotificationType::EditorAssignmentRequired, $this->journal, [$manager], $this->submission,
            mail: fn () => new SubmissionNeedsEditor($this->submission));

        $email = $this->sentMail($manager->email)->sole();
        $this->assertStringContainsString('/en/unsubscribe?token=', $email->getHeaders()->get('List-Unsubscribe')->getBodyAsString());
        $this->assertStringContainsString('/en/unsubscribe?token=', $email->getHtmlBody());
        $this->assertStringNotContainsString('/fr_CA/', $email->getHtmlBody());
    }

    public function test_an_email_is_written_when_it_is_dispatched(): void
    {
        config(['queue.default' => 'database']);
        $review = $this->review();
        $review->loadMissing('reviewer');

        Mail::to($review->reviewer)->send(new MessageToReviewer($review)->written('Hello', '{$reviewerName} {$submissionTitle}'));

        $payload = DB::table('jobs')->value('payload');
        $this->assertStringNotContainsString('coli', $payload);
        $this->assertSame(MessageToReviewer::class, json_decode($payload)->displayName);

        $review->delete();
        Publication::query()->sole()->update(['title' => ['en' => 'Changed']]);
        $this->artisan('queue:work', ['--once' => true, 'connection' => 'database']);

        $this->assertStringContainsString('On <i>E. coli</i>', $this->sentMail()->last()->getHtmlBody());
        $this->assertSame(1, EmailLogEntry::query()->count());
    }

    public function test_a_waiting_email_leaves_in_the_way_that_is_configured_then(): void
    {
        config(['queue.default' => 'database', 'mail.default' => 'log']);
        Mail::to('ana@example.org')->send(new MessageToUser($this->journal)->written('One', 'Text'));
        Mail::mailer('array')->to('ana@example.org')->send(new MessageToUser($this->journal)->written('Two', 'Text'));

        config(['mail.default' => 'array']);
        $this->artisan('queue:work', ['--once' => true, 'connection' => 'database']);
        // Unless the sender has chosen one.
        config(['mail.default' => 'log']);
        $this->artisan('queue:work', ['--once' => true, 'connection' => 'database']);

        $this->assertSame(['One', 'Two'], $this->sentMail('ana@example.org')->map->getSubject()->all());
    }

    public function test_an_email_that_cannot_be_sent_is_in_the_log(): void
    {
        $mail = new SubmissionAcknowledgement($this->submission)->to($this->reader());
        $mail->render();
        $mail->failed(new RuntimeException('Connection refused'));

        $this->assertNotNull(EmailLogEntry::query()->sole()->date_failed);
    }

    public function test_plugins_can_add_values_and_stop_emails(): void
    {
        Event::listen(fn (MailComposing $event) => $event->values->set('conference', 'ICTP <2030>'));
        $mail = fn () => new MessageToUser($this->journal)->written('Hello', '{$conference}');

        $this->assertStringContainsString('ICTP &lt;2030&gt;', $this->send($this->reader(), $mail())->getHtmlBody());

        Event::listen(fn (MessageSending $event) => false);
        Mail::to($this->reader())->send($mail());
        $this->assertCount(1, $this->sentMail());
    }

    public function test_the_envelope_sender_and_dmarc(): void
    {
        $this->journal->update(['envelope_sender' => 'journal-bounces@example.org']);
        $editor = $this->reader();
        $this->assertNull($this->emailFrom($editor)->getSender());

        config(['pkp.mail.envelope_sender' => 'bounces@example.org']);
        $this->assertSame('bounces@example.org', $this->emailFrom($editor)->getSender()?->getAddress());

        config(['pkp.mail.context_envelope_sender' => true]);
        $this->assertSame('journal-bounces@example.org', $this->emailFrom($editor)->getSender()?->getAddress());

        config(['pkp.mail.context_envelope_sender' => false, 'pkp.mail.from_envelope_sender' => true]);
        $email = $this->emailFrom($editor);
        $this->assertSame('bounces@example.org', $email->getFrom()[0]->getAddress());
        $this->assertStringStartsWith("{$editor->name()} via", $email->getFrom()[0]->getName());
        $this->assertSame($editor->email, $email->getReplyTo()[0]->getAddress());
    }

    /** @phpstan-impure */
    private function emailFrom(User $sender): Email
    {
        return $this->send($this->reader(), new MessageToUser($this->journal)->sentBy($sender)->written('Hello', 'Text'));
    }

    /** @param list<string> $locales */
    private function reader(array $locales = ['en']): User
    {
        return User::factory()->create(['locales' => $locales]);
    }

    /**
     * @param  array<string, string>  $subject
     * @param  array<string, string>  $body
     */
    private function template(string $key, array $subject, array $body): void
    {
        EmailTemplate::factory()->create(['context_id' => $this->journal->id, 'email_key' => $key, 'alternate_to' => null, 'subject' => $subject, 'body' => $body]);
    }

    private function review(ReviewMethod $method = ReviewMethod::DoubleAnonymous): ReviewAssignment
    {
        $round = $this->submission->reviewRounds()->first() ?? ReviewRound::factory()->create(['submission_id' => $this->submission->id]);

        return ReviewAssignment::factory()->create(['review_round_id' => $round->id, 'review_method' => $method])->fresh('reviewer');
    }

    private function send(User $to, Mailable $mail): Email
    {
        Mail::to($to)->send($mail);

        return $this->sentMail()->last();
    }
}
