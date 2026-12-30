<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Pkp\Core\Enums\Role;
use Pkp\Core\Jobs\DeleteContextJob;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Routing\ContextDirectory;
use Tests\ActsAsSiteAdmin;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class JournalApiTest extends TestCase
{
    use ActsAsSiteAdmin, RefreshDatabase;

    private const array NEW_JOURNAL = [
        'path' => 'physics',
        'name' => ['en' => 'Physics Letters'],
        'acronym' => ['en' => 'PL'],
        'contactName' => 'Ada',
        'contactEmail' => 'ada@example.org',
        'country' => 'CA',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_an_administrator_creates_a_journal(): void
    {
        $admin = $this->actAsSiteAdmin();

        $this->postJson('/api/v2/journals', self::NEW_JOURNAL)->assertCreated()
            ->assertJsonPath('data.path', 'physics')
            ->assertJsonPath('data.name.en', 'Physics Letters')
            ->assertJsonPath('data.isEnabled', true)
            ->assertJsonPath('data.formLocales', ['en'])
            ->assertJsonPath('data.can.delete', true);

        $journal = Journal::query()->where('path', 'physics')->sole();
        $this->assertTrue($admin->fresh()->can('manageSettings', $journal));
    }

    public function test_a_journal_can_have_another_main_language_than_the_site(): void
    {
        $this->actAsSiteAdmin();

        $this->postJson('/api/v2/journals', [
            ...self::NEW_JOURNAL,
            'name' => ['fr_CA' => 'Lettres'], 'acronym' => ['fr_CA' => 'L'],
            'primaryLocale' => 'fr_CA', 'locales' => ['fr_CA'],
        ])->assertCreated()->assertJsonPath('data.locales', ['fr_CA'])->assertJsonPath('data.defaultSubmissionLocale', 'fr_CA');

        $this->assertSame('Articles', Journal::query()->sole()->sections->sole()->title->in('fr_CA'));
    }

    public function test_invalid_input_is_refused(): void
    {
        $this->actAsSiteAdmin();
        Journal::factory()->create(['path' => 'taken']);

        $this->postJson('/api/v2/journals', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['path', 'name', 'name.en', 'acronym', 'contactName', 'contactEmail', 'country']);

        foreach (['taken', 'index', 'api', 'build', 'vendor', '0', 'a b', '-a', 'a--b', str_repeat('a', 33), "abc\n."] as $path) {
            $this->postJson('/api/v2/journals', [...self::NEW_JOURNAL, 'path' => $path])->assertUnprocessable()->assertJsonValidationErrors('path');
        }

        $this->postJson('/api/v2/journals', [...self::NEW_JOURNAL, 'primaryLocale' => 'fr_CA', 'locales' => ['en']])
            ->assertUnprocessable()->assertJsonValidationErrors('primaryLocale');
        $this->postJson('/api/v2/journals', [...self::NEW_JOURNAL, 'locales' => ['de']])
            ->assertUnprocessable()->assertJsonValidationErrors('locales.0');
    }

    public function test_an_administrator_changes_a_journal(): void
    {
        $this->actAsSiteAdmin();
        $journal = Journal::factory()->create(['path' => 'old', 'name' => ['en' => 'Old', 'fr_CA' => 'Ancien']]);

        $this->patchJson('/api/v2/journals/old', ['path' => 'new', 'name' => ['en' => 'New'], 'isEnabled' => false])->assertOk()
            ->assertJson(['data' => ['name' => ['en' => 'New', 'fr_CA' => 'Ancien']]])
            ->assertJsonPath('data.isEnabled', false);
        $this->patchJson('/api/v2/journals/new', ['name' => ['en' => null]])->assertUnprocessable()->assertJsonValidationErrors('name.en');

        $this->assertSame('new', $journal->fresh()->path);
        $this->assertNull(app(ContextDirectory::class)->locales('old'));
    }

    public function test_deleting_takes_the_journal_offline_and_goes_on_in_the_background(): void
    {
        Queue::fake();
        $this->actAsSiteAdmin();
        $journal = Journal::factory()->create(['path' => 'gone']);

        $this->deleteJson('/api/v2/journals/gone')->assertStatus(202)->assertJsonPath('data.isBeingDeleted', true)->assertJsonPath('data.isEnabled', false);
        $this->deleteJson('/api/v2/journals/gone')->assertConflict()->assertJsonPath('code', 'context_is_being_deleted');
        $this->patchJson('/api/v2/journals/gone', ['isEnabled' => true])->assertConflict();

        Queue::assertPushed(DeleteContextJob::class, 1);
        app()->call([Queue::pushed(DeleteContextJob::class)->first(), 'handle']);
        $this->assertModelMissing($journal);
        $this->assertNull(app(ContextDirectory::class)->locales('gone'));
    }

    public function test_journals_have_an_order(): void
    {
        $this->actAsSiteAdmin();
        [$a, $b, $c] = array_map(fn (string $path) => Journal::factory()->create(['path' => $path, 'seq' => 1])->id, ['a', 'b', 'c']);

        $this->putJson('/api/v2/journals/order', ['contextIds' => [$c, $a]])->assertNoContent();

        $this->getJson('/api/v2/journals')->assertOk()->assertJsonPath('data.*.id', [$c, $a, $b]);
        $this->putJson('/api/v2/journals/order', ['contextIds' => [999999]])->assertConflict()->assertJsonPath('code', 'list_changed');
    }

    public function test_the_list_can_be_searched(): void
    {
        $this->actAsSiteAdmin();
        Journal::factory()->create(['path' => 'phys', 'name' => ['en' => 'Letters of Physics'], 'enabled' => false]);
        Journal::factory()->create(['path' => 'chem', 'name' => ['en' => 'Letters of Chemistry']]);

        $this->getJson('/api/v2/journals?search=letters%20physics')->assertJsonPath('data.*.path', ['phys']);
        $this->getJson('/api/v2/journals?search=chem')->assertJsonPath('data.*.path', ['chem']);
        $this->getJson('/api/v2/journals?isEnabled=false')->assertJsonPath('data.*.path', ['phys']);
        $this->getJson('/api/v2/journals?search=%25')->assertJsonCount(0, 'data');
    }

    public function test_others_see_the_journals_they_work_for(): void
    {
        $journal = Journal::factory()->create(['path' => 'mine']);
        Journal::factory()->create(['path' => 'foreign']);
        Sanctum::actingAs($this->userWithRole(Role::Reviewer, $journal));

        $this->getJson('/api/v2/journals')->assertOk()->assertJsonPath('data.*.path', ['mine'])
            ->assertJsonPath('data.0.can', ['update' => false, 'delete' => false, 'manageSettings' => false]);
    }

    public function test_a_longer_list_needs_no_more_queries(): void
    {
        $this->actAsSiteAdmin();
        $count = fn () => count($this->queriesOf(fn () => $this->getJson('/api/v2/journals')->assertOk()));
        Journal::factory()->count(2)->create();
        $count();
        $few = $count();
        Journal::factory()->count(8)->create();

        $this->assertSame($few, $count());
    }

    public function test_managers_may_not_create_or_delete_journals(): void
    {
        $journal = Journal::factory()->create(['path' => 'mine']);
        $this->actingAs($this->userWithRole(Role::Manager, $journal), 'web')
            ->withSession(['auth.password_confirmed_at' => time()])->withHeader('Origin', config('app.url'));

        $this->postJson('/api/v2/journals', self::NEW_JOURNAL)->assertForbidden();
        $this->patchJson('/api/v2/journals/mine', ['isEnabled' => false])->assertForbidden();
        $this->deleteJson('/api/v2/journals/mine')->assertForbidden();
        $this->putJson('/api/v2/journals/order', ['contextIds' => [$journal->id]])->assertForbidden();
        $this->getJson('/api/v2/journals/mine')->assertOk();
    }

    public function test_an_administrator_needs_a_browser_and_the_password(): void
    {
        $admin = $this->userWithRole(Role::SiteAdmin, null);
        Sanctum::actingAs($admin);
        $this->postJson('/api/v2/journals', self::NEW_JOURNAL)->assertForbidden();

        $this->actingAs($admin, 'web')->withHeader('Origin', config('app.url'));
        $this->postJson('/api/v2/journals', self::NEW_JOURNAL)->assertStatus(423);

        config(['auth.password_timeout' => 0]);
        $this->postJson('/api/v2/journals', self::NEW_JOURNAL)->assertCreated();
    }
}
