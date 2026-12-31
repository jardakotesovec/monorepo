<?php

namespace Tests\Feature\Api;

use Pkp\Core\Enums\MetadataRequirement;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context as Journal;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class MeApiTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->journal = Journal::factory()->create(['path' => 'here']);
    }

    public function test_roles_and_permissions_are_those_of_this_journal(): void
    {
        $elsewhere = Journal::factory()->create(['path' => 'elsewhere']);
        Journal::factory()->create(['path' => 'unrelated']);
        $user = $this->userWithRole(Role::Author, $this->journal);
        $this->giveRole($user, Role::Manager, $elsewhere);

        $here = $this->actingAs($user)->getJson('/api/v2/journals/here/me')->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.roles', ['author'])
            ->assertJsonPath('data.isSiteAdmin', false)
            ->assertJsonPath('data.impersonator', null)
            ->assertJsonPath('data.initials', $user->initials())
            ->assertJsonPath('data.context.path', 'here');

        $this->assertNotContains('manageSettings', $here->json('data.permissions'));
        $this->assertEqualsCanonicalizing(['here', 'elsewhere'], $here->json('data.contexts.*.path'));
    }

    public function test_a_site_administrator_can_switch_to_every_journal(): void
    {
        Journal::factory()->create(['path' => 'other', 'enabled' => false]);
        $response = $this->actingAs($this->userWithRole(Role::SiteAdmin, null))->getJson('/api/v2/journals/here/me')
            ->assertOk()->assertJsonPath('data.isSiteAdmin', true);

        $this->assertSame(['here' => true, 'other' => false], array_column($response->json('data.contexts'), 'isEnabled', 'path'));
        $this->assertContains('manageSettings', $response->json('data.permissions'));
    }

    public function test_the_administration_belongs_to_no_journal(): void
    {
        $this->getJson('/api/v2/site/me')->assertUnauthorized();

        $this->actingAs($this->userWithRole(Role::SiteAdmin, null), 'web')->getJson('/api/v2/site/me')->assertOk()
            ->assertJsonPath('data.isSiteAdmin', true)
            ->assertJsonPath('data.mustConfirmPassword', true)
            ->assertJsonPath('data.context', null)
            ->assertJsonPath('data.contexts.0.path', 'here')
            ->assertJsonPath('data.site.primaryLocale', 'en')
            ->assertJsonPath('data.site.formLocales.0.code', 'en')
            ->assertJsonPath('data.site.dateFormatShort', config('pkp.date_formats.date_short'));

        $this->withSession(['auth.password_confirmed_at' => time()])->withHeader('Origin', config('app.url'))
            ->getJson('/api/v2/site/me')->assertJsonPath('data.mustConfirmPassword', false);
        $this->getJson('/api/v2/site/me/notifications/unreadCount')->assertOk()->assertJsonPath('data.unread', 0);
    }

    public function test_secrets_are_not_shown_and_visitors_are_refused(): void
    {
        $this->getJson('/api/v2/journals/here/me')->assertUnauthorized();

        $user = $this->userWithRole(Role::Author, $this->journal);
        $user->update(['api_key' => 'a-secret-key']);
        $body = $this->actingAs($user)->getJson('/api/v2/journals/here/me')->assertOk()->getContent();

        $this->assertStringNotContainsString('a-secret-key', $body);
        $this->assertStringNotContainsString($user->password, $body);
    }

    public function test_the_number_of_queries_does_not_grow_with_the_journals(): void
    {
        $admin = $this->userWithRole(Role::SiteAdmin, null);
        $count = function () use ($admin) {
            $this->app->forgetScopedInstances();

            return count($this->queriesOf(fn () => $this->actingAs($admin->fresh())->getJson('/api/v2/journals/here/me')->assertOk()));
        };

        $count(); // fills the caches
        $few = $count();
        Journal::factory()->count(5)->create();
        $count();

        $this->assertSame($few, $count());
    }

    public function test_it_says_what_the_journal_uses(): void
    {
        $this->journal->update(['enable_announcements' => true, 'enable_dois' => true, 'enabled_doi_types' => [], 'disable_submissions' => true,
            'citations' => MetadataRequirement::Off, 'data_availability' => MetadataRequirement::Required, 'publication_fee' => 10]);

        $this->actingAs($this->userWithRole(Role::Author, $this->journal))->getJson('/api/v2/journals/here/me')->assertOk()
            ->assertJsonPath('data.context.dateFormatShort', config('pkp.date_formats.date_short'))
            ->assertJsonPath('data.context.features', [
                'submissions' => false,
                'announcements' => true,
                'comments' => false,
                'bulkEmails' => false,
                'enrollmentMasthead' => true,
                'enrollmentMastheadReviewers' => false,
                // There is no fee without payments.
                'citations' => false,
                'structuredCitations' => false,
                'citationLookup' => false,
                'dataCitations' => false,
                'dataAvailability' => true,
                'funders' => true,
                'fundingStatement' => false,
                'reviewerSuggestions' => false,
                'orcid' => false,
                'dois' => false,
                'identifiers' => false,
                'institutions' => false,
                'anonymityGuidelines' => false,
                'payments' => false,
                'publicationFee' => false,
            ]);
    }
}
