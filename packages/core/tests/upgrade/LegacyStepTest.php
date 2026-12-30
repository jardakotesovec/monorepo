<?php

namespace Pkp\Core\Tests\Upgrade;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Sleep;
use Illuminate\Testing\PendingCommand;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Models\InstalledVersion;
use Pkp\Core\Testing\BeginsWithVersion3;
use Pkp\Core\Testing\TestCase;
use Pkp\Core\Upgrade\LegacyConfig;
use Pkp\Core\Upgrade\LegacyStep;

/** The way from 3.3, 3.4 and 3.5, with tools that only pretend. The real ones go through run.sh. */
final class LegacyStepTest extends TestCase
{
    use BeginsWithVersion3;

    private Filesystem $files;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        Sleep::fake();
        $this->files = new Filesystem;
        $this->directory = storage_path('framework/testing/legacy-step-'.uniqid());

        foreach (['old', 'app', 'logs', 'tools/cache', 'tools/tools', 'tools/dbscripts/xml', 'tools/lib/pkp/tools'] as $directory) {
            $this->files->makeDirectory("$this->directory/$directory", 0755, true);
        }

        // For its logs.
        $this->app->useStoragePath($this->directory);
        $product = ApplicationDefinition::current()->product();
        $this->files->put("$this->directory/old/config.inc.php", "[general]\nbase_url = \"http://localhost\"\n[security]\nsalt = \"grain\"\n[database]\npassword = \"of the old one\"");
        $this->files->put("$this->directory/tools/dbscripts/xml/version.xml", "<version><application>$product</application><release>3.5.99.0</release></version>");
        DB::table('versions')->update(['minor' => 4, 'build' => 12]);
    }

    protected function tearDown(): void
    {
        $this->files->deleteDirectory($this->directory);
        parent::tearDown();
    }

    public function test_the_upgrade_tools_take_an_old_database_to_36(): void
    {
        $this->pretend(<<<'PHP'
            echo "2026-12-27 10:00:00 [version: 3.5.99.0]\n2026-12-27 10:00:01 [migration: I1234_Example]\nNotes of the release\n";
            $config = getenv('PKP_CONFIG_FILE');
            file_put_contents('seen', substr(sprintf('%o', fileperms($config)), -4).file_get_contents($config));
            echo "Successfully upgraded to version 3.5.99.0\n";
            PHP, "echo '[2026-12-27 10:00:02][7] Failed:     PKP\\\\jobs\\\\Example'.PHP_EOL;");

        $this->upgrade()->assertSuccessful()
            ->expectsOutputToContain('migration: I1234_Example')
            ->doesntExpectOutputToContain('Notes of the release')
            ->expectsOutputToContain('could not do these jobs: PKP\\jobs\\Example')
            ->expectsOutputToContain('0 submissions to read');

        $seen = $this->files->get("$this->directory/tools/seen");
        $this->assertStringStartsWith('0600', $seen);
        $this->assertStringContainsString('salt = "grain"', $seen, 'What the old one says stays.');
        $this->assertStringContainsString('name = "'.DB::getDatabaseName().'"', $seen);
        $this->assertNothingIsLeft();
        $this->assertSame(config('pkp.version').'.0', InstalledVersion::current()->number());
    }

    /** A kill leaves no time to delete it. The next start does, also one that goes no further. */
    public function test_the_passwords_do_not_stay_after_a_crash(): void
    {
        $forgotten = storage_path('app/upgrade-config.inc.php');
        $this->files->put($forgotten, 'password = "grain"');
        $running = fopen($forgotten, 'r');
        flock($running, LOCK_EX);
        $upgrade = fn () => $this->artisan(config('pkp.app').':upgrade', ['--force' => true])->assertFailed()->run();

        $upgrade();
        $this->assertFileExists($forgotten, 'The step is still running and reads it.');

        fclose($running);
        $upgrade();
        $this->assertFileDoesNotExist($forgotten);
    }

    public function test_it_cannot_go_on_after_it_was_stopped(): void
    {
        $this->pretend('echo "2026-12-27 10:00:00 [version: 3.5.99.0]\n"; fwrite(STDERR, "Deprecated: something\n"); echo "ERROR: Upgrade failed: DB: no such column\n"; exit(2);');

        $this->upgrade()->assertFailed()->expectsOutputToContain('The step to 3.6 stopped: DB: no such column')->expectsOutputToContain('Put the backup into an empty database');
        $this->assertFileDoesNotExist(storage_path('app/upgrade-config.inc.php'));
        $this->assertFalse(Schema::hasTable('migrations'));

        $this->pretend('echo "[version: 3.5.99.0]\nSuccessfully upgraded\n";');
        $this->upgrade()->assertFailed()->expectsOutputToContain('did not reach its end');

        // The backup does not have this table.
        Schema::drop('unfinished_upgrade');
        $this->pretend('echo "[version: 3.5.99.0]\nSuccessfully upgraded\n";', 'echo "Allowed memory size exhausted\n"; exit(255);');
        $this->upgrade()->assertFailed()->expectsOutputToContain('The step to 3.6 stopped: Allowed memory size exhausted');

        // With show_stacktrace = On in the old configuration.
        Schema::drop('unfinished_upgrade');
        $this->pretend('echo "[version: 3.5.99.0]\nERROR: Upgrade failed: DB: PDOException: no such table\nStack trace:\n#0 {main}\n"; exit(2);');
        $this->upgrade()->assertFailed()->expectsOutputToContain('The step to 3.6 stopped: DB: PDOException: no such table All of its output');

        Schema::drop('unfinished_upgrade');
        $this->pretend('echo "[version: 3.5.99.0]\n"; ini_set("display_errors", "1"); throw new Exception("lost");');
        $this->upgrade()->assertFailed()->expectsOutputToContain('Fatal error: Uncaught Exception: lost');

        Schema::drop('unfinished_upgrade');
        $this->pretend('echo "[version: 3.5.99.0]\nSuccessfully upgraded\n";');
        $this->upgrade()->assertSuccessful();
    }

    public function test_what_it_wants_corrected_first_does_not_need_the_backup(): void
    {
        $this->pretend('echo "2026-12-27 10:00:00 [version: 3.5.99.0]\n2026-12-27 10:00:00 [A pre-flight check failed. The software was …]\nERROR: Upgrade failed: DB: There are logs\n"; exit(2);');
        $this->upgrade()->assertFailed()->expectsOutputToContain('The step to 3.6 cannot begin: DB: There are logs');

        $this->pretend('echo "PHP Fatal error: no intl\n"; exit(255);');
        $this->upgrade()->assertFailed()->expectsOutputToContain('The step to 3.6 cannot begin: PHP Fatal error: no intl');

        $this->pretend('echo "[version: 3.5.99.0]\nSuccessfully upgraded\n";');
        $this->upgrade()->assertSuccessful();
        $this->assertNothingIsLeft();
    }

    public function test_it_says_what_it_needs(): void
    {
        $this->artisan(config('pkp.app').':upgrade --force')->assertFailed()->expectsOutputToContain('--tools=');
        $this->artisan(config('pkp.app').':upgrade', ['--force' => true, '--tools' => "$this->directory/tools", '--old' => $this->directory])->assertFailed()->expectsOutputToContain('There is no config.inc.php');

        $this->files->put("$this->directory/old/config.inc.php", '[general]');
        $this->upgrade()->assertFailed()->expectsOutputToContain('is damaged or not that of an installation');

        $this->files->put("$this->directory/tools/dbscripts/xml/version.xml", '<version><application>another</application><release>3.5.99.0</release></version>');
        $this->upgrade()->assertFailed()->expectsOutputToContain('There are no upgrade tools of');

        DB::table('versions')->update(['minor' => 2]);
        $this->upgrade()->assertFailed()->expectsOutputToContain('Upgrade an older installation to 3.3 first');
        $this->assertNothingIsLeft();
        $this->assertFalse(Schema::hasTable('migrations'));
    }

    public function test_the_connection_has_the_order_of_letters_of_the_tables(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            $this->markTestSkipped('In PostgreSQL the database has one, not the connection.');
        }

        $collation = DB::getConfig('collation');
        DB::statement('set collation_connection = '.DB::getConfig('charset').'_bin');

        $this->upgrade()->assertFailed()->expectsOutputToContain("Write DB_COLLATION=$collation");
    }

    public function test_it_forgets_what_the_tools_knew_of_another_database(): void
    {
        $this->files->ensureDirectoryExists("$this->directory/tools/cache/opcache");
        $this->files->put("$this->directory/tools/cache/opcache/settings", 'of the first try');
        $this->pretend('echo "[version: 3.5.99.0]\n", count(glob("cache/opcache/*")) === 0 ? "Successfully upgraded\n" : "It knows another one\n";');

        $this->upgrade()->assertSuccessful();
        $this->assertDirectoryExists("$this->directory/tools/cache/opcache", 'The tools do not make it.');
    }

    public function test_it_warns_if_there_are_no_files(): void
    {
        $this->pretend('echo "[version: 3.5.99.0]\nSuccessfully upgraded\n";');
        config(['filesystems.disks.local.root' => "$this->directory/mistyped", 'filesystems.disks.public.root' => "$this->directory/tools"]);

        // Long paths go on in the next line.
        $this->upgrade()->assertSuccessful()->expectsOutputToContain('There are no files in these directories')->expectsOutputToContain('mistyped')->doesntExpectOutputToContain('/tools');
    }

    public function test_it_does_the_jobs_until_there_are_none(): void
    {
        $this->pretend('echo "[version: 3.5.99.0]\nSuccessfully upgraded\n";', 'file_put_contents("ran", "x", FILE_APPEND);');
        DB::table('jobs')->insert(['queue' => 'queue', 'payload' => '{}', 'attempts' => 0, 'available_at' => 1, 'created_at' => 1]);
        Sleep::whenFakingSleep(fn () => $this->files->get("$this->directory/tools/ran") === 'xxx' ? DB::table('jobs')->delete() : null);

        $this->assertNull($this->app->make(LegacyStep::class)->run("$this->directory/tools", "$this->directory/old", fn () => null));
        $this->assertSame('xxx', $this->files->get("$this->directory/tools/ran"));
        $this->assertNothingIsLeft();
    }

    public function test_works_are_not_read_for_the_search_of_36(): void
    {
        $this->pretend('echo "[version: 3.5.99.0]\nSuccessfully upgraded\n";', 'file_put_contents("ran", "x", FILE_APPEND);');
        DB::table('jobs')->insert([
            'queue' => 'queue', 'payload' => json_encode(['displayName' => 'PKP\jobs\submissions\UpdateSubmissionSearchJob']), 'attempts' => 0, 'available_at' => 1, 'created_at' => 1,
        ]);
        Sleep::whenFakingSleep(fn () => DB::table('jobs')->exists() ? $this->fail('The job is still there.') : null);

        $this->assertNull($this->app->make(LegacyStep::class)->run("$this->directory/tools", "$this->directory/old", fn () => null));
    }

    public function test_jobs_of_the_old_version_come_first(): void
    {
        DB::table('jobs')->insert(['queue' => 'queue', 'payload' => '{}', 'attempts' => 0, 'available_at' => 1, 'created_at' => 1]);
        $this->pretend('echo "[version: 3.5.99.0]\nSuccessfully upgraded\n";');
        $this->upgrade()->assertFailed()->expectsOutputToContain('1 jobs are waiting');

        // 3.3 had no jobs.
        Schema::drop('jobs');
        $this->pretend('echo "ERROR: it has begun\n";');
        $this->upgrade()->assertFailed()->expectsOutputToContain('it has begun');
    }

    public function test_the_last_values_of_its_configuration_are_those_of_this_installation(): void
    {
        $password = 'a "b" \'c\' \\d;e = [f]';
        config([
            'database.default' => 'odd',
            'database.connections.odd' => ['driver' => 'mysql', 'host' => 'db.example.org', 'port' => 3307, 'database' => 'copy', 'username' => 'me', 'password' => $password, 'charset' => 'utf8mb3', 'collation' => 'utf8mb3_uca1400_ai_ci'],
            'filesystems.disks.public.root' => "$this->directory/old",
            'app.key' => 'base64:abc=',
        ]);

        $config = $this->read(LegacyConfig::contents("[database]\npassword = old\ndriver = postgres9\n[i18n]\nlocale = en_US\nconnection_charset = utf8", "$this->directory/tools"));

        $this->assertSame(['mysqli', 'db.example.org', '3307', 'copy', 'me', $password], [
            $config['database']['driver'], $config['database']['host'], $config['database']['port'], $config['database']['name'], $config['database']['username'], $config['database']['password'],
        ]);
        $this->assertSame(['base64:abc=', 'On', 'Off'], [$config['general']['app_key'], $config['general']['installed'], $config['queues']['job_runner']]);
        $this->assertSame([config('app.locale'), 'utf8mb3', 'utf8mb3_uca1400_ai_ci'], [$config['i18n']['locale'], $config['i18n']['connection_charset'], $config['database']['collation']]);
        // From the directory of the tools, and with it in front.
        $this->assertSame(realpath("$this->directory/old"), realpath("$this->directory/tools/{$config['files']['public_files_dir']}"));
    }

    /** What the tools do, in PHP. */
    private function pretend(string $upgrade, string $jobs = ''): void
    {
        $this->files->put("$this->directory/tools/tools/upgrade.php", "<?php $upgrade");
        $this->files->put("$this->directory/tools/lib/pkp/tools/jobs.php", "<?php $jobs");
    }

    private function upgrade(): PendingCommand
    {
        return $this->artisan(config('pkp.app').':upgrade', ['--force' => true, '--tools' => "$this->directory/tools", '--old' => "$this->directory/old"]);
    }

    private function assertNothingIsLeft(): void
    {
        $this->assertFileDoesNotExist(storage_path('app/upgrade-config.inc.php'));
        $this->assertFalse(Schema::hasTable('unfinished_upgrade'));
    }

    /**
     * As the ConfigParser of 3.6 does it.
     *
     * @return array<string, array<string, string>>
     */
    private function read(string $config): array
    {
        $settings = [];
        $section = '';

        foreach (explode("\n", $config) as $line) {
            if (preg_match('/^\[(.+)\]/', $line, $match)) {
                $section = $match[1];
            } elseif (str_contains($line, '=')) {
                [$name, $value] = array_map(trim(...), explode('=', $line, 2));
                $settings[$section][$name] = preg_match('/^["\'](.*)["\']$/', $value, $match) ? stripslashes($match[1]) : $value;
            }
        }

        return $settings;
    }
}
