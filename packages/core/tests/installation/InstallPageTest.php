<?php

namespace Pkp\Core\Tests\Installation;

use Dotenv\Dotenv;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Pkp\Core\Jobs\UpdateRorOrganizations;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use Pkp\Core\Testing\RefreshDatabase;
use Pkp\Core\Testing\TestCase;

final class InstallPageTest extends TestCase
{
    use RefreshDatabase;

    private const array ACCOUNT = [
        'locale' => 'fr_CA', 'username' => 'boss', 'email' => 'boss@example.org', 'password' => 'long-enough', 'password_confirmation' => 'long-enough',
    ];

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        Storage::fake('local');
        Storage::fake('public');
        $this->directory = Storage::disk('local')->path('install');
        File::ensureDirectoryExists("$this->directory/app");
        File::ensureDirectoryExists("$this->directory/framework/views");
        $this->app->useStoragePath($this->directory);
        // Of its own, as the one of the application, which a web server often cannot write into.
        File::ensureDirectoryExists("$this->directory/root");
        $this->app->useEnvironmentPath("$this->directory/root");
    }

    protected function tearDown(): void
    {
        chmod("$this->directory/root", 0755);
        parent::tearDown();
    }

    public function test_every_address_leads_to_it_as_long_as_nothing_is_configured(): void
    {
        config(['app.key' => '', 'app.url' => 'http://localhost']);

        foreach (['/', '/install', '/index/login', '/api/v2/site'] as $address) {
            $this->get("https://books.example.org$address")->assertRedirect('https://books.example.org/index/install');
        }

        $this->get('https://books.example.org/index/install')->assertOk()->assertSee('name="db_password"', false)->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_only_who_can_read_the_file_can_install(): void
    {
        $this->get('/index/install')->assertOk()->assertSee('storage/app/install-code.txt');
        $this->assertSame('0600', substr(sprintf('%o', fileperms($this->codeFile())), -4));
        $code = $this->code();
        $this->assertSame(24, strlen($code));

        $this->install(['code' => ''])->assertSee('This is not the code in the file.')->assertDontSee('valid email');
        $this->install(['code' => substr($code, 1), 'email' => 'nobody'])->assertSee('This is not the code in the file.')->assertDontSee('valid email');
        $this->post('/index/install', ['code' => ['a', 'list']])->assertOk()->assertSee('This is not the code in the file.');
        $this->assertDatabaseEmpty('site');

        // The page does not change it, or strangers could.
        $this->get('/index/install');
        $this->assertSame($code, $this->code());

        // One that somebody has put there themselves, but not one that can be guessed.
        file_put_contents($this->codeFile(), 'chosen-by-the-administrator');
        $this->get('/index/install');
        $this->assertSame('chosen-by-the-administrator', $this->code());
        file_put_contents($this->codeFile(), '');
        $this->install(['code' => ''])->assertSee('This is not the code in the file.');
        $this->get('/index/install');
        $this->assertSame(24, strlen($this->code()));
    }

    public function test_it_installs_where_the_configuration_is_there_already(): void
    {
        $this->get('/index/install')->assertOk()->assertDontSee('name="db_password"', false);

        $this->install(['code' => $this->code(), 'password_confirmation' => 'other'])->assertOk()
            ->assertSee('value="boss@example.org"', false)->assertDontSee('long-enough')->assertSee('href="#password"', false);
        $this->assertDatabaseEmpty('site');

        $this->install(['code' => $this->code()])->assertOk()->assertSee('/index/login');

        $this->assertSame('fr_CA', Site::query()->sole()->primary_locale);
        $this->assertTrue(User::query()->sole()->isSiteAdmin());
        $this->assertFileDoesNotExist($this->codeFile());
        Queue::assertPushed(UpdateRorOrganizations::class);
    }

    public function test_it_says_what_is_wrong_with_a_configuration_that_was_written_by_hand(): void
    {
        file_put_contents("$this->directory/root/.env", 'APP_KEY=');
        config(['app.key' => '']);
        $this->get('/index/install')->assertInternalServerError()->assertSee('The file .env has no APP_KEY');
        $this->install(['code' => ''])->assertInternalServerError()->assertSee('The file .env has no APP_KEY');

        $connection = config('database.default');
        config(['app.key' => 'something', 'database.default' => 'nowhere', 'database.connections.nowhere' => ['driver' => 'mariadb', 'host' => '127.0.0.1', 'port' => 1, 'database' => 'x', 'username' => 'x', 'password' => '']]);
        $this->get('/index/install')->assertInternalServerError()->assertSee('cannot be reached');
        config(['database.default' => $connection]);
        $this->assertFileDoesNotExist($this->codeFile());
    }

    public function test_uploads_are_not_where_visitors_can_open_them(): void
    {
        $this->get('/index/install');

        foreach (['files', public_path('files')] as $directory) {
            config(['filesystems.disks.local.root' => $directory]);
            $this->install(['code' => $this->code()])->assertOk()->assertSee('has to be a full path outside of the document root');
            $this->assertDirectoryDoesNotExist($directory);
        }

        $this->assertDatabaseEmpty('site');
    }

    public function test_afterwards_it_is_gone(): void
    {
        $this->createSite();

        $this->get('/index/install')->assertNotFound();
        $this->install(['code' => ''])->assertNotFound();
        $this->get('/install')->assertNotFound();
        $this->assertFileDoesNotExist($this->codeFile());
    }

    public function test_it_configures_an_empty_database(): void
    {
        config(['app.key' => '']);
        $connection = config('database.default');
        $original = config("database.connections.$connection");
        $database = "$original[database]_page";
        config(['database.connections.server' => $original]);
        $server = DB::connection('server');
        $server->statement("drop database if exists $database");
        $server->statement("create database $database");
        $this->get('/index/install');
        $answers = [
            'code' => $this->code(), 'url' => 'https://example.org/', 'timezone' => 'Europe/Prague', 'files_dir' => "$this->directory/files", 'db_connection' => $connection,
            'db_host' => $original['host'], 'db_port' => $original['port'], 'db_database' => $database, 'db_username' => $original['username'], 'db_password' => $original['password'],
        ];

        try {
            $this->install([...$answers, 'db_port' => '1'])->assertOk()->assertSee('The database cannot be reached')
                ->assertSee('value="'.$database.'"', false)->assertSee('value="https://example.org/"', false);
            $this->assertFileDoesNotExist("$this->directory/root/.env");
            config(['app.key' => '']);

            chmod("$this->directory/root", 0555);
            $this->install($answers)->assertOk()->assertSee("DB_DATABASE=$database")->assertDontSee('/index/login');
            config(['app.key' => '']);
            $this->assertFalse(DB::getSchemaBuilder()->hasTable('site'), 'Without its settings nobody could use it.');

            chmod("$this->directory/root", 0755);
            $this->install($answers)->assertOk()->assertSee('https://example.org/index/login');
            $this->assertSame('boss@example.org', User::query()->sole()->email);
        } finally {
            DB::purge($connection);
            config(["database.connections.$connection" => $original]);
            $server->statement("drop database if exists $database");
        }

        $variables = Dotenv::parse(file_get_contents("$this->directory/root/.env"));
        $this->assertSame(['https://example.org', $database, "$this->directory/files"], [$variables['APP_URL'], $variables['DB_DATABASE'], $variables['FILES_DIR']]);
        $this->assertSame('0600', substr(sprintf('%o', fileperms("$this->directory/root/.env")), -4));
    }

    /** @param array<string, string> $answers */
    private function install(array $answers): TestResponse
    {
        return $this->post('/index/install', [...self::ACCOUNT, ...$answers]);
    }

    private function codeFile(): string
    {
        return "$this->directory/app/install-code.txt";
    }

    private function code(): string
    {
        return trim((string) file_get_contents($this->codeFile()));
    }
}
