<?php

namespace Pkp\Core\Tests\Upgrade;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Pkp\Core\Models\User;
use Pkp\Core\Testing\BeginsWithVersion3;
use Pkp\Core\Testing\CompareSchema;
use Pkp\Core\Testing\TestCase;
use Pkp\Core\Upgrade\CharacterSet;

final class ConvertToUtf8mb4Test extends TestCase
{
    use BeginsWithVersion3;

    /** Texts and their indexes, a default, a comment, a value in JSON, columns that cannot be null, and a table without a text. */
    private const array TABLES = ['invitations', 'review_assignment_settings', 'submissions_fulltext', 'user_comments', 'user_user_groups', 'users'];

    private string $command;

    /** @var array<string, string> */
    private array $new;

    protected function setUp(): void
    {
        parent::setUp();
        $this->command = config('pkp.app').':database:utf8mb4';

        if (DB::getDriverName() !== 'pgsql') {
            $this->new = CompareSchema::describe(DB::connection());

            foreach (self::TABLES as $table) {
                // MariaDB would take another order of letters than version 3 has.
                DB::statement("alter table $table convert to character set utf8 collate utf8_general_ci");
            }

            // For MariaDB it is a text, which "convert" has changed as well.
            Schema::table('invitations', fn (Blueprint $table) => $table->json('payload')->nullable()->change());
        }
    }

    public function test_the_tables_become_like_new_ones(): void
    {
        $this->onlyInMysql();
        $this->connectWith('utf8', 'utf8_general_ci');
        $this->assertEqualsCanonicalizing(self::TABLES, app(CharacterSet::class)->oldTables());

        $this->artisan($this->command)
            ->expectsConfirmation('This writes 6 tables anew. Is the site down, and do you have a backup of the database?')
            ->expectsOutputToContain('Nothing was changed')->assertFailed();
        $this->assertCount(6, app(CharacterSet::class)->oldTables());

        $this->artisan("$this->command --force")->expectsOutputToContain('DB_COLLATION=utf8mb4_unicode_ci')->assertSuccessful();
        $this->connectWith('utf8mb4', 'utf8mb4_unicode_ci');

        $this->assertSame([], CompareSchema::differences(CompareSchema::describe(DB::connection()), $this->new));
        User::factory()->create(['email' => 'moss@example.org', 'mailing_address' => '🌿 Green Lane 𠀀']);
        $this->assertSame('🌿 Green Lane 𠀀', DB::table('users')->where('email', 'moss@example.org')->value('mailing_address'));

        $this->artisan($this->command)->expectsOutputToContain('Every table can store every character')->doesntExpectOutputToContain('DB_COLLATION')->assertSuccessful();
    }

    /** Whoever had chosen the new set in version 3 can have both. MySQL refuses to compare two orders of letters of the new one. */
    public function test_tables_that_have_it_already_keep_their_order_of_letters(): void
    {
        $this->onlyInMysql();
        $this->connectWith('utf8mb4', 'utf8mb4_general_ci');

        foreach (array_diff(app(CharacterSet::class)->oldTables(), self::TABLES) as $table) {
            DB::statement("alter table $table convert to character set utf8mb4 collate utf8mb4_general_ci");
        }

        $this->assertEqualsCanonicalizing(self::TABLES, app(CharacterSet::class)->oldTables());
        $this->artisan("$this->command --force")->doesntExpectOutputToContain('DB_COLLATION')->assertSuccessful();

        $this->assertSame([], app(CharacterSet::class)->oldTables());
        $this->assertSame(0, DB::table('users')->join('user_settings', 'user_settings.setting_value', 'users.username')->count());
    }

    /** In the old order of letters "ß" is one "s", in the new one two. */
    public function test_names_that_become_the_same_have_to_be_changed_first(): void
    {
        $this->onlyInMysql();
        User::factory()->create(['username' => 'strasse', 'email' => 'one@example.org']);
        User::factory()->create(['username' => 'straße', 'email' => 'two@example.org']);

        $this->artisan("$this->command --force")->expectsOutputToContain('Duplicate entry')->doesntExpectOutputToContain('DB_COLLATION')->assertFailed();
        $this->assertSame(['users'], app(CharacterSet::class)->oldTables());

        DB::table('users')->where('email', 'two@example.org')->update(['username' => 'strasse2']);
        $this->artisan("$this->command --force")->assertSuccessful();
        $this->assertSame([], app(CharacterSet::class)->oldTables());
    }

    public function test_the_upgrade_tells_of_it(): void
    {
        $upgrade = $this->artisan(config('pkp.app').':upgrade --force');

        DB::getDriverName() === 'pgsql'
            ? $upgrade->doesntExpectOutputToContain($this->command)->assertSuccessful()
            : $upgrade->expectsOutputToContain($this->command)->assertSuccessful();
    }

    public function test_postgresql_stores_every_character_anyway(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('MySQL and MariaDB need the command.');
        }

        $this->artisan($this->command)->expectsOutputToContain('Every table can store every character')->doesntExpectOutputToContain('DB_COLLATION')->assertSuccessful();
    }

    private function connectWith(string $charset, string $collation): void
    {
        config(['database.connections.upgrade.charset' => $charset, 'database.connections.upgrade.collation' => $collation]);
        DB::purge();
    }

    private function onlyInMysql(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            $this->markTestSkipped('PostgreSQL has no such tables.');
        }
    }
}
