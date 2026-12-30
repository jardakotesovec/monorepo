<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Middleware\SetLocale;
use Pkp\Core\Models\Context as Journal;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class UrlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        Route::middleware('web')->get('{context}/example/{id}', fn (Journal $journal, string $id) => [
            'journal' => $journal->path, 'id' => $id, 'locale' => app()->getLocale(), 'next' => route('example', [$journal, 'next']),
        ])->name('example');
        Route::getRoutes()->refreshNameLookups();
    }

    public function test_the_language_is_part_of_the_address_in_a_journal_with_several(): void
    {
        Journal::factory()->create(['path' => 'two', 'supported_locales' => ['en', 'fr_CA']]);

        $this->get('http://localhost/two/fr_CA/example/5')->assertOk()->assertHeader('Content-Language', 'fr-CA')->assertJson([
            'journal' => 'two', 'id' => '5', 'locale' => 'fr_CA', 'next' => 'http://localhost/two/fr_CA/example/next',
        ]);
    }

    public function test_an_address_without_a_language_leads_to_the_best_one(): void
    {
        Journal::factory()->create(['path' => 'two', 'supported_locales' => ['en', 'fr_CA']]);

        $this->get('http://localhost/two/example/5?a=1', ['Accept-Language' => 'fr'])->assertRedirect('http://localhost/two/fr_CA/example/5?a=1');
        // One that the journal does not offer leads to the one that was chosen before.
        $this->withUnencryptedCookie(SetLocale::COOKIE, 'fr_CA')->get('http://localhost/two/de/example/5', ['Accept-Language' => 'de'])->assertRedirect('http://localhost/two/fr_CA/example/5');
    }

    public function test_the_language_is_remembered_until_another_is_chosen(): void
    {
        Journal::factory()->create(['path' => 'two', 'supported_locales' => ['en', 'fr_CA']]);
        Journal::factory()->create(['path' => 'three', 'supported_locales' => ['en', 'de']]);
        Journal::factory()->create(['path' => 'one', 'supported_locales' => ['en']]);

        // Without a session, as on a later visit or after signing out.
        $french = $this->get('http://localhost/two/fr_CA/example/5')->assertPlainCookie(SetLocale::COOKIE, 'fr_CA');
        $this->assertGreaterThan(now()->addMonth()->getTimestamp(), $french->getCookie(SetLocale::COOKIE, false)->getExpiresTime());

        $this->withUnencryptedCookie(SetLocale::COOKIE, 'fr_CA');
        $this->get('http://localhost/two/example/5')->assertRedirect('http://localhost/two/fr_CA/example/5');

        // Journals that are not in French do not change it, and there the browser decides.
        $this->get('http://localhost/one/example/5')->assertOk()->assertCookieMissing(SetLocale::COOKIE);
        $this->get('http://localhost/three/example/5', ['Accept-Language' => 'de-AT'])->assertRedirect('http://localhost/three/de/example/5')
            ->assertCookieMissing(SetLocale::COOKIE);

        // Also where a language in the address is superfluous, it is chosen.
        $this->get('http://localhost/one/en/example/5')->assertRedirect('http://localhost/one/example/5')->assertPlainCookie(SetLocale::COOKIE, 'en');
    }

    public function test_a_journal_in_one_language_does_not_show_it(): void
    {
        Journal::factory()->create(['path' => 'one', 'supported_locales' => ['en']]);

        $this->get('http://localhost/one/example/5')->assertOk()->assertJson(['next' => 'http://localhost/one/example/next']);
        $this->get('http://localhost/one/en/example/5')->assertRedirect('http://localhost/one/example/5');
    }

    public function test_old_addresses_with_index_php_lead_to_the_new_ones(): void
    {
        $this->call('GET', '/index.php/one/example/5?x=1', server: ['SCRIPT_NAME' => '/index.php', 'SCRIPT_FILENAME' => '/index.php'])
            ->assertStatus(301)->assertRedirect('http://localhost/one/example/5?x=1');
    }

    public function test_a_journal_can_have_its_own_address(): void
    {
        Journal::factory()->create(['path' => 'own', 'supported_locales' => ['en']]);
        $this->get('/own/example/5')->assertOk();
        // Without clearing the cache.
        config(['pkp.journal_urls' => ['own' => 'https://Own.example.org']]);

        $this->get('https://own.example.org/example/5')->assertOk()
            ->assertJson(['journal' => 'own', 'next' => 'https://Own.example.org/example/next']);
    }
}
