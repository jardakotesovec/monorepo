<?php

namespace Tests\Feature\ImportExport;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\ToolRunStatus;
use Pkp\Core\Mail\Accounts\AccountCreated;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Models\UserGroupMembership;
use Tests\ReadsAuditLog;

final class UsersXmlTest extends ToolTestCase
{
    use ReadsAuditLog;

    private const string SCHEMA = 'vendor/pkp/plugins/users-xml/schema/pkp-users.xsd';

    private const string BCRYPT = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    // Round trip

    public function test_users_move_to_another_installation(): void
    {
        $user = $this->fullUser();
        [$path, $run] = $this->export('users', 'users', [$user->id], ['confidential' => true], inConsole: true);
        $this->assertDone($run);
        $this->assertValid($path, self::SCHEMA);

        $before = $user->only(['email', 'url', 'phone', 'mailing_address', 'billing_address', 'country', 'gossip', 'auth_str', 'orcid', 'must_change_password', 'locales', 'interests']);
        $texts = array_map(fn (string $field) => $user->$field->all(), ['given_name', 'family_name', 'affiliation', 'biography', 'signature']);
        $user->delete();
        $other = $this->newJournal('chemistry');
        $run = $this->import('users', $path, $other, inConsole: true);
        $this->assertDone($run);
        $this->assertMessages([], $run);
        $this->assertSame(['Users' => 1], $run->outcome()->kinds());

        $copy = User::query()->where('username', 'lise')->with('termRows')->sole();
        $this->assertSame($before, $copy->only(array_keys($before)));
        $this->assertEquals($texts, array_map(fn (string $field) => $copy->$field->all(), ['given_name', 'family_name', 'affiliation', 'biography', 'signature']));
        $this->assertNotTrue($copy->is_orcid_verified);
        $this->assertSame(['2015-01-02 03:04:05', '2016-01-02 03:04:05', '2015-01-03 00:00:00'], [$copy->date_registered->toDateTimeString(), $copy->date_last_login->toDateTimeString(), $copy->date_validated->toDateTimeString()]);
        $this->assertSame(
            [['Reviewer', '2015-01-02', null, true], ['Section editor', '2016-01-01', '2017-01-01', false]],
            $copy->memberships()->with('userGroup')->orderBy('date_start')->get()->map(fn (UserGroupMembership $role) => [
                $role->userGroup->name->in('en'), $role->date_start->toDateString(), $role->date_end?->toDateString(), $role->masthead,
            ])->all(),
        );
        $this->assertTrue(Auth::attempt(['login' => 'lise', 'password' => 'secret-password']));
        Mail::assertNothingOutgoing();
    }

    public function test_managers_do_not_get_what_lets_people_into_accounts(): void
    {
        $user = $this->fullUser();
        $this->actingAs($this->manager);
        $tool = collect($this->getJson('/api/v2/journals/physics/tools')->assertOk()->json('data'))->firstWhere('name', 'users');
        $this->assertSame([], $tool['operations'][1]['options']);
        $this->postJson('/api/v2/journals/physics/tools/users/runs', ['operation' => 'users', 'ids' => [$user->id], 'options' => ['confidential' => true]])->assertUnprocessable();

        [$path, $run] = $this->export('users', 'users', options: ['confidential' => true]);
        $this->assertDone($run);
        $this->assertValid($path, self::SCHEMA);
        $xml = file_get_contents($path);
        $this->assertStringContainsString('lise@example.org', $xml);

        foreach ([$user->password, 'Rather slow', 'shib-1'] as $secret) {
            $this->assertStringNotContainsString($secret, $xml);
        }

        [$path] = $this->export('users', 'users', options: ['confidential' => true], as: $this->siteAdmin());
        $this->assertStringContainsString($user->password, file_get_contents($path));
    }

    public function test_managers_do_not_say_what_lets_people_into_accounts(): void
    {
        $file = $this->write($this->users($this->user('lise', $this->role('Author'), more: '<date_validated>2015-01-03 00:00:00</date_validated><auth_string>shib-1</auth_string>')));
        $this->assertDone($this->import('users', $file));

        $this->assertSame(['date_validated' => null, 'auth_str' => null], User::query()->where('username', 'lise')->sole()->only('date_validated', 'auth_str'));
    }

    public function test_two_people_with_one_name_can_be_told_apart(): void
    {
        $user = $this->fullUser();

        $this->actingAs($this->manager)->getJson('/api/v2/journals/physics/tools/users/operations/users/choices?search=lise')->assertOk()
            ->assertJsonPath('data.0.id', $user->id)->assertJsonPath('data.0.note', "lise · $user->email");
    }

    public function test_only_people_of_the_journal_are_exported(): void
    {
        $elsewhere = $this->userWithRole(Role::Author, $this->newJournal('chemistry'));
        $future = User::factory()->create();
        $this->hold($future, 'Author', now()->addMonth());

        [$path, $run] = $this->export('users', 'users', [$elsewhere->id, $future->id]);
        $this->assertSame(['Users' => 1], $run->outcome()->kinds());
        $this->assertStringContainsString("<username>$future->username</username>", file_get_contents($path));
        $this->assertStringNotContainsString($elsewhere->username, file_get_contents($path));
    }

    public function test_the_number_of_queries_does_not_depend_on_the_number_of_users(): void
    {
        $this->fullUser();
        $this->export('users', 'users');
        $queries = 0;
        Event::listen(QueryExecuted::class, function () use (&$queries) {
            $queries++;
        });
        $this->export('users', 'users');
        $before = $queries;
        User::factory()->count(5)->create()->each(fn (User $user) => $this->hold($user, 'Author', now()->subDay()));
        $queries = 0;
        $this->export('users', 'users');

        $this->assertSame($before, $queries);
    }

    // Accounts

    public function test_an_account_that_exists_only_gets_the_roles(): void
    {
        $user = User::factory()->create(['username' => 'Ada', 'email' => 'Ada@example.org', 'given_name' => ['en' => 'Ada']]);
        $hash = $user->password;
        $xml = $this->write($this->users($this->user('ada', $this->role('Author', '2020-01-01'), givenname: 'Other', password: '<password><value>x</value></password>')));

        $run = $this->import('users', $xml);
        $this->assertDone($run);
        $this->assertMessages([], $run);
        $this->assertSame([__('plugins.importexport.users.import.existing') => 1], $run->outcome()->kinds());
        $user = User::findOrFail($user->id);
        $this->assertSame([$hash, 'Ada'], [$user->password, $user->given_name->in('en')]);
        $this->assertSame(1, $user->memberships()->count());

        $again = $this->import('users', $xml);
        $this->assertMessages([], $again);
        $this->assertSame(1, $user->memberships()->count());
        Mail::assertNothingOutgoing();
    }

    public function test_users_that_cannot_be_imported_do_not_keep_the_others_away(): void
    {
        User::factory()->create(['username' => 'taken', 'email' => 'taken@example.org']);
        $role = $this->role('Author');
        $run = $this->import('users', $this->write($this->users(
            $this->user('taken', $role, email: 'new@example.org'),
            $this->user('new', $role, email: 'taken@example.org'),
            $this->user('short', $role, password: '<password><value>abc</value></password>'),
            $this->user('nameless', $role, givenname: ''),
            $this->user('two words', $role, email: 'two@example.org'),
            $this->user('nomail', $role, email: 'nomail'),
            $this->user('good', $role, password: '<password must_change="true"><value>open-sesame</value></password>', more: '<country>Austria</country><date_registered>0000-00-00 00:00:00</date_registered>'),
        )));

        $this->assertSame(ToolRunStatus::Done, $run->status);
        $this->assertMessages([
            __('plugins.importexport.user.error.usernameEmailMismatch', ['username' => 'taken', 'email' => 'new@example.org']),
            __('plugins.importexport.user.error.usernameEmailMismatch', ['username' => 'new', 'email' => 'taken@example.org']),
            __('plugins.importexport.user.error.plainPasswordNotValid', ['username' => 'short']),
            __('plugins.importexport.users.import.error.incomplete'),
            __('plugins.importexport.users.import.error.invalid', ['value' => 'two words']),
            __('plugins.importexport.users.import.error.invalid', ['value' => 'nomail']),
            __('plugins.importexport.users.import.warning.invalidValue', ['value' => 'Austria']),
            __('plugins.importexport.users.import.warning.invalidValue', ['value' => '0000-00-00 00:00:00']),
        ], $run);
        $this->assertSame('short, line 4', $run->outcome()->messages()[2]['place']);
        $this->assertSame(['good'], User::query()->whereIn('username', ['new', 'short', 'nameless', 'two words', 'nomail', 'good'])->pluck('username')->all());
        $good = User::query()->where('username', 'good')->sole();
        $this->assertTrue($good->must_change_password);
        $this->assertTrue($good->date_registered->isToday());
        $this->assertTrue(Auth::attempt(['login' => 'good', 'password' => 'open-sesame']));
    }

    public function test_passwords_that_cannot_be_used(): void
    {
        $role = $this->role('Author');
        $encrypted = fn (string $hash, string $more = '') => "<password $more encryption=\"sha1\"><value>$hash</value></password>";
        $xml = $this->write($this->users(
            $this->user('bcrypt', $role, password: $encrypted(self::BCRYPT)),
            $this->user('md5', $role, password: $encrypted(md5('md5password'))),
            $this->user('argon', $role, password: $encrypted('$argon2id$v=19$m=65536,t=4,p=1$c29tZXNhbHQ$RdescudvJCsgt3ub+b7dWRWJTmaaJObG')),
            $this->user('slow', $role, password: $encrypted('$2y$31$'.str_repeat('a', 53))),
            $this->user('empty', $role, password: $encrypted('')),
            $this->user('off', $role, password: $encrypted('', 'is_disabled="true"'), more: '<disabled_reason>Left</disabled_reason>'),
        ));
        $this->collectAuditLog();
        $run = $this->import('users', $xml);

        $this->assertDone($run);
        $this->assertMessages([__('plugins.importexport.users.import.warning.passwordLink', ['count' => 3])], $run);
        $this->assertTrue(Auth::attempt(['login' => 'bcrypt', 'password' => 'password']));
        $this->assertTrue(Auth::attempt(['login' => 'md5', 'password' => 'password']));
        $this->assertStringStartsWith('$2y$', User::query()->where('username', 'md5')->sole()->password);
        Mail::assertQueuedCount(3);
        Mail::assertQueued(AccountCreated::class, fn (AccountCreated $mail) => $mail->hasTo('slow@example.org'));
        $this->assertTrue(User::query()->where('username', 'off')->sole()->disabled);
        $this->assertAudited(AuditEvent::UserCreated, ['userId' => $this->manager->id, 'targetUserId' => User::query()->where('username', 'off')->value('user_id')]);
    }

    public function test_a_command_without_a_user_sends_no_email(): void
    {
        $path = $this->write($this->users($this->user('empty', $this->role('Author'), password: '')));
        $this->artisan('ojs:import', ['tool' => 'users', 'context' => 'physics', 'file' => $path])
            ->expectsOutputToContain(__('plugins.importexport.users.import.warning.noPassword', ['count' => 1]))
            ->assertSuccessful();
        Mail::assertNothingOutgoing();
        $this->assertSame(1, User::query()->where('username', 'empty')->count());
    }

    // Roles

    /** @param list<string> $expected */
    #[DataProvider('periods')]
    public function test_the_time_of_a_role(string $from, string $until, ?string $error, array $expected = []): void
    {
        $this->travelTo('2026-05-06 07:08:09');
        $this->manager->memberships()->update(['date_start' => null]);
        $path = $this->write($this->users($this->user('ada', $this->role('Author', $from, $until))));
        $run = $this->import('users', $path);

        $this->assertDone($run);
        $this->assertMessages($error === null ? [] : [__("plugins.importexport.user.error.$error", ['userGroup' => 'Author', 'username' => 'ada', 'date' => $from])], $run);
        $held = fn () => User::query()->where('username', 'ada')->sole()->memberships->map(fn (UserGroupMembership $role) => "$role->date_start/$role->date_end")->all();
        $this->assertSame($expected, $held());

        // Another day it is the same.
        $this->travelTo('2026-05-08');
        $this->import('users', $path);
        $this->assertSame($expected, $held());
    }

    /** @return array<string, array{0: string, 1: string, 2: string|null, 3?: list<string>}> */
    public static function periods(): array
    {
        return [
            'digits' => ['2024-1-5', '', null, ['2024-01-05 00:00:00/']],
            'day first' => ['5.1.2024', '2025-01-05', null, ['2024-01-05 00:00:00/2025-01-05 00:00:00']],
            'a week' => ['2024-W01-5', '', null, ['2024-01-05 00:00:00/']],
            'with a time' => ['2024-01-05T09:30:00', '', null, ['2024-01-05 09:30:00/']],
            'in words' => ['Friday, January 5, 2024', '', null, ['2024-01-05 00:00:00/']],
            'mail' => ['Fri, 05 Jan 2024 09:30:00 +0000', '', null, ['2024-01-05 09:30:00/']],
            'later' => ['2030-01-01', '', null, ['2030-01-01 00:00:00/']],
            'none' => ['', '', null, ['2026-05-06 07:08:09/']],
            'only an end to come' => ['', '2027-01-01', null, ['2026-05-06 07:08:09/2027-01-01 00:00:00']],
            'only an end that is over' => ['', '2020-01-01', null, ['/2020-01-01 00:00:00']],
            'no date' => ['soon', '', 'invalidRoleDate'],
            'relative' => ['tomorrow', '', 'invalidRoleDate'],
            'not in the calendar' => ['2027-02-30', '', 'invalidRoleDate'],
            'zeros' => ['0000-00-00 00:00:00', '', 'invalidRoleDate'],
            'a number' => ['1704447000', '', 'invalidRoleDate'],
            'the wrong day of the week' => ['Mon, 05 Jan 2024 09:30:00 +0000', '', 'invalidRoleDate'],
            'the same moment' => ['2027-01-01', '2027-01-01 00:00:00', 'invalidRolePeriod'],
            'the wrong way round' => ['2027-01-01', '2026-01-01', 'invalidRolePeriod'],
        ];
    }

    public function test_a_role_at_another_time(): void
    {
        $user = User::factory()->create(['username' => 'ada', 'email' => 'ada@example.org']);
        $this->hold($user, 'Author', '2020-01-01');
        $run = $this->import('users', $this->write($this->users($this->user('ada', $this->role('Author', '2021-01-01').$this->role('Author', '2018-01-01', '2019-01-01').$this->role('Reviewer', masthead: 'false')))));

        $this->assertMessages([__('plugins.importexport.user.error.roleOverlap', ['userGroup' => 'Author', 'username' => 'ada'])], $run);
        $this->assertSame(3, $user->memberships()->count());
        $this->assertTrue($user->memberships()->whereRelation('userGroup', 'role_id', Role::Reviewer)->sole()->masthead);
    }

    public function test_managers_give_no_roles_to_a_site_administrator(): void
    {
        $admin = $this->siteAdmin();
        $path = $this->write($this->users($this->user($admin->username, $this->role('Journal manager'), email: $admin->email)));

        $this->assertMessages([__('plugins.importexport.users.import.error.notAllowed', ['userGroup' => 'Journal manager', 'username' => $admin->username])], $this->import('users', $path));
        $this->assertSame(0, $admin->memberships()->whereRelation('userGroup', 'context_id', $this->journal->id)->count());
    }

    // Files

    public function test_a_file_of_3_3(): void
    {
        $run = $this->import('users', base_path('tests/fixtures/import-export/users-3.3.xml'));
        $this->assertDone($run);
        $this->assertMessages([__('plugins.importexport.users.import.warning.unknownRole', ['role' => 'Moss journalist'])], $run);
        $this->assertEquals(['Users' => 1, 'Roles' => 1], $run->outcome()->kinds());

        $user = User::query()->where('username', 'zoe')->sole();
        $this->assertEquals([['en' => 'Zoé', 'fr_CA' => 'Zoé'], ['en' => 'Lafleur', 'fr_CA' => 'Lafleur'], ['en' => 'Université', 'fr_CA' => 'Université']], [$user->given_name->all(), $user->family_name->all(), $user->affiliation->all()]);
        $this->assertSame(['https://orcid.org/0000-0002-1825-0097', ['moss', 'fern'], false], [$user->orcid, $user->interests, $user->inline_help]);
        $this->assertTrue(Auth::attempt(['login' => 'zoe', 'password' => 'open-sesame']));

        $illustrators = UserGroup::query()->where('context_id', $this->journal->id)->with('stages')->get()->firstWhere(fn (UserGroup $group) => $group->name->in('en') === 'Moss illustrator');
        $this->assertSame([Role::Assistant, false, [4, 5]], [$illustrators->role_id, $illustrators->permit_settings, $illustrators->stages->pluck('stage_id.value')->sort()->values()->all()]);
        $this->assertEqualsCanonicalizing(['Reviewer', 'Moss illustrator'], $user->memberships()->with('userGroup')->get()->map(fn (UserGroupMembership $role) => $role->userGroup->name->in('en'))->all());
    }

    public function test_the_sample_of_the_old_plugin(): void
    {
        $run = $this->import('users', base_path('tests/fixtures/import-export/users-sample.xml'));
        $this->assertDone($run);
        $this->assertGreaterThan(0, $run->outcome()->kinds()['Users'] ?? 0);
    }

    public function test_a_file_without_users(): void
    {
        $run = $this->import('users', $this->write($this->users()));
        $this->assertSame(ToolRunStatus::Failed, $run->status);
        $this->assertMessages([__('plugins.importexport.users.import.error.empty')], $run);
    }

    // Data

    private function users(string ...$users): string
    {
        return '<PKPUsers xmlns="http://pkp.sfu.ca"><user_groups/><users>'."\n".implode("\n", $users).'</users></PKPUsers>';
    }

    private function user(string $username, string $roles, ?string $email = null, string $givenname = 'Somebody', string $password = '<password><value>long-enough</value></password>', string $more = ''): string
    {
        $email ??= "$username@example.org";

        return "<user><givenname>$givenname</givenname><email>$email</email><username>$username</username>$password$more$roles</user>";
    }

    private function role(string $name, string $from = '', string $until = '', string $masthead = 'true'): string
    {
        return "<user_user_group><user_group_ref>$name</user_group_ref><date_start>$from</date_start><date_end>$until</date_end><masthead>$masthead</masthead></user_user_group>";
    }

    private function hold(User $user, string $role, mixed $from, mixed $until = null, bool $masthead = true): void
    {
        $group = $this->journal->userGroups()->get()->first(fn (UserGroup $group) => $group->name->in('en') === $role);
        $user->memberships()->create(['user_group_id' => $group->id, 'date_start' => $from, 'date_end' => $until, 'masthead' => $masthead]);
    }

    private function siteAdmin(): User
    {
        return $this->userWithRole(Role::SiteAdmin, null);
    }

    private function fullUser(): User
    {
        $user = User::factory()->create([
            'username' => 'lise', 'email' => 'lise@example.org', 'given_name' => ['en' => 'Lise', 'fr_CA' => 'Élise'], 'family_name' => ['en' => 'Meitner & co'],
            'affiliation' => ['en' => 'Vienna'], 'biography' => ['en' => '<p>Physicist</p>'], 'signature' => ['en' => '<p>L. M.</p>'],
            'url' => 'https://example.org/lise', 'phone' => '123', 'mailing_address' => "Street 1\nVienna", 'billing_address' => 'Street 2', 'country' => 'AT',
            'orcid' => 'https://orcid.org/0000-0002-1825-0097', 'is_orcid_verified' => true, 'gossip' => 'Rather slow', 'auth_str' => 'shib-1',
            'date_registered' => '2015-01-02 03:04:05', 'date_last_login' => '2016-01-02 03:04:05', 'date_validated' => '2015-01-03', 'must_change_password' => true,
            'locales' => ['en'], 'interests' => ['atoms', 'nuclei'],
        ]);
        $this->hold($user, 'Reviewer', '2015-01-02', masthead: false);
        $this->hold($user, 'Section editor', '2016-01-01', '2017-01-01', masthead: false);

        return $user->refresh();
    }
}
