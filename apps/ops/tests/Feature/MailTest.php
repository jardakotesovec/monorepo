<?php

namespace Tests\Feature;

use App\Extensions\Contracts\ScreeningRule;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Pkp\Core\Actions\Submissions\SendEditorialReminders;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Installation\DefaultText;
use Pkp\Core\Mail\Mailables;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Submission;
use Pkp\Core\Notifications\NotificationPreferences;
use Symfony\Component\Mime\Email;
use Tests\RefusesLongTitles;
use Tests\TestCase;

/** What a server writes to authors, and which texts its managers find. */
final class MailTest extends TestCase
{
    public function test_every_author_hears_that_the_first_version_is_online(): void
    {
        $this->addContributors();
        $this->as($this->editor)->postJson($this->toPublication('publish'))->assertOk();

        $this->assertEqualsCanonicalizing(['vexley@example.org', 'bryony@example.org'], $this->recipients());
        $mail = $this->sentMail('bryony@example.org')->sole();
        $this->assertSame('Preprint Posted Acknowledgement', $mail->getSubject());
        $this->assertStringContainsString("preprint/view/{$this->submission->id}\"", (string) $mail->getHtmlBody());
        $this->assertDoesNotMatchRegularExpression('/\{\$\w+\}/', (string) $mail->getHtmlBody());
    }

    public function test_a_later_version_has_a_text_of_its_own(): void
    {
        $this->addContributors();
        $this->as($this->editor)->postJson($this->toPublication('publish'))->assertOk();
        $version = $this->postJson($this->toPublication('versions'), ['isMinor' => false])->assertCreated()->json('data.id');
        $this->forgetMail();
        $this->postJson($this->to("publications/$version/publish"))->assertOk();

        $this->assertEqualsCanonicalizing(['vexley@example.org', 'bryony@example.org'], $this->recipients());
        $this->assertSame(['New Version Posted Acknowledgement'], $this->sentMail()->map(fn (Email $mail) => $mail->getSubject())->unique()->all());
    }

    public function test_a_server_can_leave_it_out(): void
    {
        $this->addContributors();
        $this->as($this->manager)->patchJson($this->url('settings/posting'), ['postedAcknowledgement' => false])->assertOk()
            ->assertJsonPath('data', ['authorsCanPost' => false, 'postedAcknowledgement' => false, 'screeningRules' => []]);
        $this->as($this->editor)->postJson($this->toPublication('publish'))->assertOk();

        // Who has an account can still follow what happens.
        $this->assertSame(['vexley@example.org'], $this->recipients());
        $this->assertSame('Preprint Posted', $this->sentMail()->sole()->getSubject());
    }

    public function test_authors_can_turn_it_off(): void
    {
        app(NotificationPreferences::class)->stopEmails($this->author, $this->server, NotificationType::PublicationPublished);
        $this->as($this->editor)->postJson($this->toPublication('publish'))->assertOk();

        $this->assertCount(0, $this->sentMail());
    }

    public function test_the_receipt_says_whether_a_moderator_comes_first(): void
    {
        $this->app->make(Extensions::class)->add(ScreeningRule::class, RefusesLongTitles::class);
        $this->submit('On moss');
        $this->assertStringContainsString('a moderator', (string) $this->sentMail('vexley@example.org')->sole()->getHtmlBody());

        $this->server->update(['authors_can_post' => true]);
        $this->submit('On moss');
        $this->assertStringContainsString('no moderation is required', (string) $this->sentMail('vexley@example.org')->sole()->getHtmlBody());

        $this->submit('On the many kinds of moss');
        $this->assertStringNotContainsString('no moderation is required', (string) $this->sentMail('vexley@example.org')->sole()->getHtmlBody());
    }

    public function test_moderators_are_reminded_of_what_nobody_touched_for_a_month(): void
    {
        $this->server->update(['enabled' => true]);
        $this->submission->update(['date_last_activity' => now()->subDays(40)]);
        app(SendEditorialReminders::class)->handle();

        $this->assertSame(['deskman@example.org'], $this->recipients());
        $this->assertStringContainsString('On moss', (string) $this->sentMail()->sole()->getHtmlBody());

        $this->as($this->editor)->postJson($this->toPublication('publish'))->assertOk();
        $this->submission->update(['date_last_activity' => now()->subDays(40)]);
        $this->forgetMail();
        app(SendEditorialReminders::class)->handle();
        $this->assertSame([], $this->recipients());
    }

    public function test_there_is_an_email_for_every_default_text(): void
    {
        $this->server->update(['authors_can_post' => true]);

        $this->assertEqualsCanonicalizing(array_keys(DefaultText::data('email_templates')), app(Mailables::class)->in($this->server)->keys()->all());
    }

    public function test_no_email_about_a_review_is_offered(): void
    {
        $offered = $this->as($this->manager)->getJson($this->url('emails'))->assertOk()->json('data');
        $this->assertNotEmpty($offered);
        $this->assertSame([], array_filter(array_column($offered, 'key'), fn (string $key) => Str::contains($key, ['REVIEW', 'COPYEDIT', 'PRODUCTION', 'ROUND'])));

        foreach ($offered as $mail) {
            $this->assertDoesNotMatchRegularExpression('/reviewer|copyedit|journal|\beditors?\b/i', "{$mail['name']} {$mail['description']}");
            $text = $this->getJson($this->url("emailTemplates/{$mail['key']}"))->assertOk();
            $this->assertDoesNotMatchRegularExpression('/reviewer|copyedit|journal|\beditors?\b/i', "{$text->json('data.subject.en')} {$text->json('data.body.en')}", $mail['key']);
        }
    }

    public function test_its_texts_and_descriptions_exist(): void
    {
        foreach (app(Mailables::class)->in($this->server) as $key => $class) {
            $type = MailType::of($class);
            $this->assertTrue(trans()->has($type->name), $key);
            $this->assertTrue(trans()->has($type->description), $key);
        }

        foreach (DefaultText::data('email_templates') as $key => $texts) {
            array_map(fn (string $text) => $this->assertTrue(trans()->has($text), "$key: $text"), $texts);
        }
    }

    /** One without an account, twice, one with the address of the author who has submitted, and one without any. */
    private function addContributors(): void
    {
        foreach (['bryony@example.org', 'Bryony@example.org', 'Vexley@example.org', null] as $email) {
            Contributor::factory()->create(['publication_id' => $this->submission->current_publication_id, 'email' => $email]);
        }
    }

    private function submit(string $title): void
    {
        $this->submission = Submission::findOrFail($this->as($this->author)->postJson($this->url('submissions'), [
            'locale' => 'en', 'title' => ['en' => $title], 'sectionId' => $this->server->sections()->firstOrFail()->id, 'submissionRequirements' => true, 'privacyConsent' => true,
        ])->assertCreated()->json('data.id'));
        $this->addGalley();
        $this->patchJson($this->toPublication(), ['abstract' => ['en' => '<p>Green.</p>'], 'licenseUrl' => 'https://creativecommons.org/licenses/by/4.0', 'relationStatus' => 'notPublished'])->assertOk();
        $this->forgetMail();
        $this->postJson($this->to('submit'))->assertOk();
    }

    private function forgetMail(): void
    {
        $transport = Mail::mailer('array')->getSymfonyTransport();
        $this->assertInstanceOf(ArrayTransport::class, $transport);
        $transport->flush();
    }

    /** @return list<string> */
    private function recipients(): array
    {
        return $this->sentMail()->map(fn (Email $mail) => Str::lower($mail->getTo()[0]->getAddress()))->all();
    }
}
