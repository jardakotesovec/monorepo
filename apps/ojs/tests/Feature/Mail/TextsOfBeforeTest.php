<?php

namespace Tests\Feature\Mail;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\EmailTemplate;
use Pkp\Core\Package;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class TextsOfBeforeTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_texts_of_a_journal_follow_it(): void
    {
        $link = fn (string $address, string $text) => "<br>—<p>Sent by <a href=\"$address\">$text</a>.</p>";
        $signatures = [
            'physics' => [$link('http://old.example.org/index.php/physics', 'Physics &amp; Letters'), $link('{$contextUrl}', '{$contextName}')],
            'own' => [$link('https://old.example.org/index.php/own', 'our home page'), $link('https://old.example.org/index.php/own', 'our home page')],
            'other' => [$link('https://example.org/library', 'Physics & Letters'), $link('https://example.org/library', 'Physics & Letters')],
        ];

        foreach ($signatures as $path => [$before]) {
            Journal::factory()->create(['path' => $path, 'name' => ['en' => 'Physics & Letters'], 'email_signature' => $before]);
        }

        $template = EmailTemplate::factory()->create(['email_key' => 'REVIEW_REQUEST', 'subject' => ['en' => 'Please', 'fr_CA' => '']]);

        $migration = require Package::path('database/migrations/2026_02_08_000401_let_emails_follow_the_journal.php');
        $migration->up();
        $migration->up();

        foreach ($signatures as $path => [, $after]) {
            $this->assertSame($after, Journal::query()->where('path', $path)->sole()->email_signature, $path);
        }

        $this->assertSame(['en'], DB::table('email_templates_settings')->where(['email_id' => $template->id, 'setting_name' => 'subject'])->pluck('locale')->all());
    }
}
