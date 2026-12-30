<?php

namespace Pkp\Core\Tests\Installation;

use Dotenv\Dotenv;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use Pkp\Core\Testing\RefreshDatabase;
use Pkp\Core\Testing\TestCase;

final class InstallCommandTest extends TestCase
{
    use RefreshDatabase;

    private const string OPTIONS = '--locale=en --admin-username=boss --admin-email=boss@example.org --no-interaction';

    private string $command;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->command = config('pkp.app').':install';
        // It asks another server.
        Queue::fake();
        Storage::fake('local');
        Storage::fake('public');
        $this->directory = Storage::disk('local')->path('install');
        File::ensureDirectoryExists($this->directory);
        file_put_contents("$this->directory/.env", '');
        $this->app->useEnvironmentPath($this->directory);
    }

    public function test_it_installs_with_options_only(): void
    {
        $this->artisan($this->command.' '.self::OPTIONS.' --admin-password=long-enough --language=fr_CA')->assertSuccessful()
            ->expectsOutputToContain('schedule:run');

        $this->assertSame(['en', 'fr_CA'], Site::query()->sole()->locales());
        $user = User::query()->sole();
        $this->assertTrue($user->isSiteAdmin());
        $this->assertTrue(Hash::check('long-enough', $user->password));

        $this->artisan($this->command.' '.self::OPTIONS)->assertFailed()->expectsOutputToContain('already installed');
    }

    public function test_it_makes_a_password_if_nobody_can_be_asked(): void
    {
        $this->artisan($this->command.' '.self::OPTIONS)->assertSuccessful()->expectsOutputToContain('The password of the administrator is');
    }

    public function test_it_asks_for_what_is_missing(): void
    {
        $this->artisan($this->command)
            ->expectsQuestion('Main language of the site', 'fr_CA')
            ->expectsQuestion('Username of the administrator', 'chef')
            ->expectsQuestion('Email address of the administrator', 'chef@example.org')
            ->expectsQuestion('Password of the administrator', 'tres-secret')
            ->assertSuccessful();

        $this->assertSame('fr_CA', Site::query()->sole()->primary_locale);
    }

    public function test_invalid_answers_install_nothing(): void
    {
        $this->artisan($this->command.' --locale=xx --admin-username=Boss --admin-email=nobody --admin-password=short')->assertFailed();

        $this->assertDatabaseEmpty('site');
        $this->assertDatabaseEmpty('users');
    }

    public function test_it_says_which_options_are_missing_if_nobody_can_be_asked(): void
    {
        $this->artisan($this->command.' --no-interaction')->assertFailed()->expectsOutputToContain('needed: --admin-email');

        $this->beUnconfigured();
        $this->artisan($this->command.' --no-interaction --url=https://example.org')->assertFailed()
            ->expectsOutputToContain('needed: --db-connection --db-database --db-username --admin-email');
    }

    public function test_a_configuration_that_does_not_work_is_not_written(): void
    {
        $this->beUnconfigured();
        $connection = config('database.default');
        // Not the one of the tests, which has to work afterwards.
        $other = $connection === 'mariadb' ? 'mysql' : 'mariadb';
        $options = [
            '--url' => 'https://example.org', '--files-dir' => $this->directory, '--db-connection' => $other, '--db-host' => '127.0.0.1',
            '--db-port' => '1', '--db-database' => 'ojs', '--db-username' => 'ojs', '--db-password' => '', '--admin-email' => 'boss@example.org', '--no-interaction' => true,
        ];

        $this->artisan($this->command, $options)->assertFailed()->expectsOutputToContain('The database cannot be reached');
        config(['database.default' => $connection, 'app.key' => '']);
        $this->artisan($this->command, [...$options, '--url' => 'example.org', '--timezone' => 'Mars/Crater'])->assertFailed();

        $this->assertFileDoesNotExist("$this->directory/.env");
    }

    public function test_it_installs_and_configures_an_empty_database(): void
    {
        $this->beUnconfigured();
        $connection = config('database.default');
        $original = config("database.connections.$connection");
        $database = "$original[database]_install";
        // On another connection: PostgreSQL creates no database in a transaction.
        config(['database.connections.server' => $original]);
        $server = DB::connection('server');
        $server->statement("drop database if exists $database");
        $server->statement("create database $database");

        try {
            $this->artisan($this->command, [
                '--url' => 'https://example.org/', '--timezone' => 'Europe/Prague', '--files-dir' => $this->directory,
                '--db-connection' => $connection, '--db-host' => $original['host'], '--db-port' => $original['port'], '--db-database' => $database,
                '--db-username' => $original['username'], '--db-password' => $original['password'],
                '--locale' => 'en', '--admin-username' => 'boss', '--admin-email' => 'boss@example.org', '--no-interaction' => true,
            ])->assertSuccessful();
            $this->assertSame('boss@example.org', User::query()->sole()->email);
        } finally {
            DB::purge($connection);
            config(["database.connections.$connection" => $original]);
            $server->statement("drop database if exists $database");
        }

        $variables = Dotenv::parse(file_get_contents("$this->directory/.env"));
        $this->assertSame(
            ['https://example.org', 'Europe/Prague', $database, 'production', 'false'],
            [$variables['APP_URL'], $variables['APP_TIMEZONE'], $variables['DB_DATABASE'], $variables['APP_ENV'], $variables['APP_DEBUG']],
        );
        $this->assertStringStartsWith('base64:', $variables['APP_KEY']);
        $this->assertSame('0600', substr(sprintf('%o', fileperms("$this->directory/.env")), -4));
    }

    private function beUnconfigured(): void
    {
        unlink("$this->directory/.env");
        config(['app.key' => '']);
    }
}
