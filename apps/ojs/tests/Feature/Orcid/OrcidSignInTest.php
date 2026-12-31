<?php

namespace Tests\Feature\Orcid;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Pkp\Core\Actions\Invitations\SendInvitation;
use Pkp\Core\Enums\InvitationType;
use Pkp\Core\Enums\Role;
use Pkp\Core\Jobs\RevokeOrcidAccess;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Orcid\OrcidGrant;
use Pkp\Core\Package;

/** Connecting the own iD, with an account or before there is one. */
final class OrcidSignInTest extends OrcidTestCase
{
    public function test_a_user_connects_the_own_account(): void
    {
        $user = $this->userWithRole(Role::Author, $this->journal);
        $this->actingAs($user);
        $url = $this->getJson("$this->url/me/profile")->assertOk()->json('data.orcidConnectUrl');
        $this->assertStringContainsString("/{$this->journal->path}/", $url);

        Http::fake([self::API.'oauth/token' => Http::response($this->tokenAnswer())]);
        $this->return($this->set($url), 'code=1')->assertRedirect("/{$this->journal->path}/user/profile");

        $this->assertSame('https://sandbox.orcid.org/'.self::ID, $user->fresh()->orcid);
        $this->assertStringNotContainsString(self::TOKEN, DB::table('user_settings')->where('user_id', $user->id)->pluck('setting_value')->implode(' '));
        $this->getJson("$this->url/me/profile")->assertJsonPath('data.isOrcidVerified', true)->assertDontSee(self::TOKEN);

        Queue::fake();
        $this->deleteJson("$this->url/me/profile/orcid")->assertNoContent();
        $this->assertNull($user->fresh()->orcid);
        Queue::assertPushed(RevokeOrcidAccess::class);
    }

    public function test_nobody_connects_the_id_of_somebody_else(): void
    {
        $this->actingAs($user = $this->userWithRole(Role::Author, $this->journal));
        $page = "/{$this->journal->path}/orcid/authorizeOrcid?targetOp=profile&code=1";
        Http::fake();

        // Without having set out from here, or with another state.
        $this->visitPage($page)->assertOk()->assertSee(__('orcid.authFailure'));
        $this->set("/{$this->journal->path}/orcid/connect?for=profile");
        $this->visitPage("$page&state=wrong")->assertSee(__('orcid.authFailure'));
        Http::assertNothingSent();
        $this->assertNull($user->fresh()->orcid);

        $this->visitPage("/{$this->journal->path}/orcid/connect?for=anything")->assertNotFound();
    }

    public function test_it_says_what_went_wrong_and_leads_back(): void
    {
        $this->actingAs($this->userWithRole(Role::Author, $this->journal));
        $connect = "/{$this->journal->path}/orcid/connect?for=profile&source=".urlencode("/{$this->journal->path}/user/profile?tab=public");

        $this->return($this->set($connect), 'error=access_denied')->assertRedirect("/{$this->journal->path}/user/profile?tab=public")->assertSessionHas('error');

        Http::fake([self::API.'oauth/token' => Http::response(['error' => 'invalid_client'], 401)]);
        $this->return($this->set($connect), 'code=1')->assertOk()->assertSee(__('orcid.invalidClient'))->assertSee('user/profile?tab=public');

        // Not to another website.
        $this->assertStringNotContainsString('evil', $this->return($this->set("/{$this->journal->path}/orcid/connect?for=profile&source=//evil.example"), 'error=access_denied')->headers->get('Location'));

        // The editorial interface shows what the server has to say.
        $this->withSession(['error' => 'You said no'])->get("/{$this->journal->path}/user/profile")->assertOk()->assertSee('You said no');

        $this->journal->update(['orcid_enabled' => false]);
        $this->visitPage($connect)->assertOk()->assertSee(__('orcid.notInUse'));
        $this->getJson("$this->url/me/profile")->assertJsonPath('data.orcidConnectUrl', null);
    }

    public function test_tokens_of_earlier_versions_are_encrypted_by_the_upgrade(): void
    {
        $user = User::factory()->create();
        DB::table('user_settings')->insert(['user_id' => $user->id, 'locale' => '', 'setting_name' => 'orcidAccessToken', 'setting_value' => self::TOKEN]);
        $migration = require Package::path('database/migrations/2026_02_06_000701_encrypt_orcid_tokens.php');

        // Twice does no harm.
        $migration->up();
        $migration->up();
        $this->assertSame(self::TOKEN, $user->fresh()->orcid_access_token);
        $this->assertDatabaseMissing('user_settings', ['setting_value' => self::TOKEN]);
    }

    public function test_somebody_registers_with_an_id(): void
    {
        UserGroup::factory()->create(['context_id' => $this->journal->id, 'role_id' => Role::Reader, 'permit_self_registration' => true]);
        $form = "/{$this->journal->path}/user/register";
        $this->visitPage($form)->assertOk()->assertSee(__('orcid.connect'));

        Http::fake([
            self::API.'oauth/token' => Http::response($this->tokenAnswer()),
            self::API.'v3.0/'.self::ID.'/person' => Http::response(['name' => ['given-names' => ['value' => 'Ana'], 'family-name' => ['value' => 'Silva <b>']], 'emails' => ['email' => [['email' => 'ana@example.org']]]]),
            self::API.'v3.0/'.self::ID.'/employments' => Http::response(['affiliation-group' => [['summaries' => [['employment-summary' => ['organization' => ['name' => 'Univerzita Brno']]]]]]]),
        ]);
        $this->return($this->set("/{$this->journal->path}/orcid/connect?for=register&source=".urlencode($form)), 'code=1')->assertRedirect($form);
        $this->visitPage($form)->assertOk()->assertSee(self::ID)->assertSee('value="Ana"', false)->assertSee('Univerzita Brno')->assertSee('ana@example.org')
            ->assertDontSee('<b>', false)->assertDontSee(self::TOKEN);

        $this->post($form, [
            'givenName' => 'Ana', 'familyName' => 'Silva', 'affiliation' => 'Univerzita Brno', 'country' => 'CZ', 'username' => 'ana', 'email' => 'ana@example.org',
            'password' => 'long-enough-1', 'password_confirmation' => 'long-enough-1',
        ])->assertSessionHasNoErrors();
        $user = User::findByEmail('ana@example.org');
        $this->assertTrue($user->hasVerifiedOrcid());
        $this->assertSame(self::TOKEN, $user->orcid_access_token);
    }

    public function test_an_invitation_gives_an_id_only_to_the_owner_of_an_account(): void
    {
        $offered = UserGroup::factory()->create(['context_id' => $this->journal->id, 'role_id' => Role::SectionEditor]);
        $manager = $this->userWithRole(Role::Manager, $this->journal);
        $grant = new OrcidGrant('https://sandbox.orcid.org/'.self::ID, self::TOKEN, null, '/activities/update', now()->addYear()->toImmutable());
        $accept = function (User $user, ?User $visitor) use ($offered, $manager, $grant): User {
            // Each in a browser of their own.
            $this->flushSession();
            $visitor ? $this->actingAs($visitor, 'web') : auth('web')->logout();
            $link = app(SendInvitation::class)->handle(InvitationType::UserRoles, $this->journal, $user, $manager, ['userGroupsToAdd' => [['userGroupId' => $offered->id]]])->accept();
            $page = $this->get($link)->assertOk();
            $visitor && ! $user->hasVerifiedOrcid() ? $page->assertSee(__('orcid.connect')) : $page->assertDontSee(__('orcid.connect'));
            $user->orcid === null ? $page->assertDontSee(__('user.orcid').':') : $page->assertSee($user->orcid);
            $user->orcid === null || $user->hasVerifiedOrcid() ? $page->assertDontSee(__('orcid.unauthenticated')) : $page->assertSee(__('orcid.unauthenticated'));
            $this->withSession(['orcid.waiting' => Crypt::encrypt(['grant' => $grant, 'profile' => [], 'until' => now()->addHour()])])->post($link)->assertOk();
            $this->assertTrue($user->memberships()->where('user_group_id', $offered->id)->exists());

            return $user->fresh();
        };
        $other = 'https://sandbox.orcid.org/0000-0001-5109-3700';

        $this->assertNull($accept(User::factory()->create(), null)->orcid);
        $this->assertSame($other, $accept(User::factory()->create([...self::access(), 'orcid' => $other]), null)->orcid);
        $this->assertSame($other, $accept(User::factory()->create(['orcid' => $other]), null)->orcid);
        $user = User::factory()->create([...self::access(), 'orcid' => $other]);
        $this->assertSame($other, $accept($user, $user)->orcid);
        $user = User::factory()->create();
        $this->assertTrue($accept($user, $user)->hasVerifiedOrcid());
    }

    /** @return string the state with which ORCID sends the person back */
    private function set(string $url): string
    {
        $location = $this->visitPage($url)->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith('https://sandbox.orcid.org/oauth/authorize?', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        parse_str((string) parse_url($query['redirect_uri'], PHP_URL_QUERY), $back);

        return $back['state'];
    }

    private function return(string $state, string $answer): TestResponse
    {
        return $this->visitPage("/{$this->journal->path}/orcid/authorizeOrcid?state=$state&$answer");
    }

    /** A page may first lead to itself with the language in the address. */
    private function visitPage(string $url): TestResponse
    {
        $response = $this->get($url);
        $location = (string) $response->headers->get('Location');

        return $response->isRedirect() && preg_match("~/{$this->journal->path}/en/(orcid|user/register)~", $location) && ! str_contains($location, 'orcid.org') ? $this->get($location) : $response;
    }
}
