<?php

namespace Pkp\Core\Tests;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\Request;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Package;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Testing\TestCase;

/** plugin:install, plugin:list and plugin:remove, with archives that are made here byte by byte. */
final class InstallPluginTest extends TestCase
{
    private const string FILE = '0';

    private const string DIRECTORY = '5';

    private Filesystem $files;

    /** Has the plugins in "plugins" and the archive beside it. */
    private string $directory;

    /** @var list<string> what was run, without PHP and artisan */
    private array $commands = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->files = new Filesystem;
        $this->directory = sys_get_temp_dir().'/pkp-plugins-'.uniqid();
        $this->files->makeDirectory("$this->directory/plugins", recursive: true);
        config(['pkp.version' => '4.0.1', 'pkp.plugins' => [__DIR__.'/fixtures/plugins', "$this->directory/plugins"]]);
        $this->readPluginsAnew();
        Process::fake(function (PendingProcess $process) {
            $this->commands[] = implode(' ', array_slice($process->command, 2, -2));

            return Process::result('moss');
        });
    }

    protected function tearDown(): void
    {
        $this->files->deleteDirectory($this->directory);
        parent::tearDown();
    }

    public function test_a_plugin_is_unpacked_and_a_new_process_starts_it(): void
    {
        $this->install($this->moss([['moss/database/migrations/2027_01_01_000000_create_moss.php', '<?php']]))
            ->expectsOutputToContain('moss 1.0.0 is installed.')->assertSuccessful();

        $this->assertSame(['database', 'plugin.json', 'src'], $this->namesIn('plugins/moss'));
        $this->assertSame('<?php // 1.0.0', $this->files->get("$this->directory/plugins/moss/src/MossPlugin.php"));
        $this->assertSame(['moss'], $this->namesIn('plugins'));
        $this->assertSame(
            ['optimize:clear --except=compiled', 'plugin:list moss', "migrate --force --realpath --path=$this->directory/plugins/moss/database/migrations", 'queue:restart'],
            $this->commands,
        );
    }

    public function test_an_archive_without_a_directory_of_its_own_will_do(): void
    {
        $this->install([['./', '', self::DIRECTORY], ['./plugin.json', $this->pluginJson()], ['./src/MossPlugin.php', '<?php']])->assertSuccessful();

        $this->assertSame(['plugin.json', 'src'], $this->namesIn('plugins/moss'));
        $this->assertCount(3, $this->commands);
    }

    /** By the program, with which most authors will make theirs, and by git. */
    public function test_what_tar_makes_can_be_read(): void
    {
        $long = str_repeat('a-long-name/', 15);
        $this->files->makeDirectory("$this->directory/moss/$long", recursive: true);
        $this->files->put("$this->directory/moss/plugin.json", $this->pluginJson());
        $this->files->put("$this->directory/moss/{$long}file.txt", str_repeat('x', 1500));

        foreach (['ustar', 'pax', 'gnutar'] as $format) {
            exec('tar -czf '.escapeshellarg("$this->directory/moss.tar.gz")." --format=$format -C ".escapeshellarg($this->directory).' moss', result_code: $code);

            // Not every tar knows every one of them.
            if ($code === 0) {
                $this->readPluginsAnew();
                $this->artisan('plugin:install', ['archive' => "$this->directory/moss.tar.gz"])->assertSuccessful();
                $this->assertSame(1500, $this->files->size("$this->directory/plugins/moss/{$long}file.txt"), $format);
            }
        }
    }

    public function test_long_names_and_the_remarks_of_git_are_read(): void
    {
        $long = 'moss/'.str_repeat('b', 120).'.txt';
        $this->install([
            ['pax_global_header', $this->attributes('comment', str_repeat('c', 40)), 'g'],
            ...$this->moss(),
            ['././@LongLink', "$long\0", 'L'], [substr($long, 0, 100), 'GNU'],
            ['PaxHeader', $this->attributes('path', "moss/pax-$long"), 'x'], ['moss/short', 'refers to a directory in its name'],
        ])->assertSuccessful();

        $this->assertSame('GNU', $this->files->get("$this->directory/plugins/$long"));
        $this->assertFileExists("$this->directory/plugins/moss/pax-$long");
        $this->assertFileDoesNotExist("$this->directory/plugins/moss/short");
    }

    /** @param list<array{0: string, 1?: string, 2?: string}> $entries besides those of a good plugin */
    #[DataProvider('dangerousEntries')]
    public function test_a_dangerous_archive_is_refused(array $entries, string $reason): void
    {
        $this->install([...$this->moss(), ...$entries])->expectsOutputToContain($reason)->assertFailed();

        $this->assertSame([], $this->namesIn('plugins'));
        $this->assertSame(['moss.tar.gz', 'plugins'], $this->namesIn(''));
        $this->assertSame([], $this->commands);
    }

    public static function dangerousEntries(): iterable
    {
        yield 'a symbolic link' => [[['moss/link', '', '2']], 'has a link in it'];
        yield 'a hard link' => [[['moss/link', '', '1']], 'has a link in it'];
        yield 'a link with a long target' => [[['././@LongLink', 'somewhere', 'K'], ['moss/link', '', '2']], 'has a link in it'];
        yield 'a pipe' => [[['moss/pipe', '', '6']], 'neither a file nor a directory'];
        yield 'a device' => [[['moss/device', '', '3']], 'neither a file nor a directory'];

        foreach (['../evil.php', 'moss/../../evil.php', 'moss/..', '/tmp/evil.php', 'moss//evil.php', 'moss/./evil.php', 'moss/..\\evil.php', 'C:/evil.php', "moss/evil.php\n", 'moss/evil.', 'moss/evil ', 'moss/évil.php', ''] as $name) {
            yield "a name such as [$name]" => [[[$name, 'evil']], 'name that leads elsewhere'];
        }

        yield 'a directory that leads elsewhere' => [[['moss/../../evil/', '', self::DIRECTORY]], 'name that leads elsewhere'];
        yield 'a long name that leads elsewhere' => [[['././@LongLink', '../evil.php', 'L'], ['moss/good.php', 'evil']], 'name that leads elsewhere'];
        yield 'an attribute that leads elsewhere' => [[['PaxHeader', "20 path=../evil.php\n", 'x'], ['moss/good.php', 'evil']], 'name that leads elsewhere'];
        yield 'a file twice' => [[['moss/src/MossPlugin.php', 'evil']], 'On many systems that is the same'];
        yield 'a file that differs only in case' => [[['moss/src/mossplugin.php', 'evil']], 'On many systems that is the same'];
        yield 'a directory that differs only in case' => [[['moss/SRC/Other.php', 'evil']], 'On many systems that is the same'];
        yield 'a file with the name of a directory' => [[['moss/src', 'evil']], 'On many systems that is the same'];
        yield 'a directory with the name of a file' => [[['moss/plugin.json/evil', 'evil']], 'On many systems that is the same'];
        yield 'too many files' => [array_map(fn (int $number) => ["moss/$number", ''], range(1, 20000)), 'too many files'];
        yield 'a name of a megabyte' => [[['././@LongLink', str_repeat('x', 1_000_000), 'L']], 'too long'];
        yield 'two plugins' => [[['other/plugin.json', '{}']], 'more than one plugin.json'];
    }

    public function test_an_archive_that_becomes_too_large_is_refused_before_it_is_unpacked(): void
    {
        $this->files->put("$this->directory/moss.tar.gz", gzencode($this->header('moss/zeros', 300_000_000, self::FILE)));

        $this->artisan('plugin:install', ['archive' => "$this->directory/moss.tar.gz"])->expectsOutputToContain('200 MB')->assertFailed();
        $this->assertSame([], $this->namesIn('plugins'));
    }

    public function test_what_is_no_archive_is_refused(): void
    {
        $good = gzdecode($this->archive($this->moss()));

        foreach (['PK a zip', '', substr($good, 0, 700), substr_replace($good, 'X', 3, 1), str_repeat('x', 5000)] as $contents) {
            $this->files->put("$this->directory/moss.tar.gz", $contents);
            $this->artisan('plugin:install', ['archive' => "$this->directory/moss.tar.gz"])->expectsOutputToContain('This is not a .tar.gz')->assertFailed();
        }

        $this->artisan('plugin:install', ['archive' => "$this->directory/nowhere.tar.gz"])->expectsOutputToContain('cannot be read')->assertFailed();
        $this->assertSame([], $this->namesIn('plugins'));
    }

    #[TestWith(['plugins.generic', 'Moving an old plugin', 'docs/refactor/plugins.md'])]
    #[TestWith(['plugins.themes', 'Porting a theme of version 3', 'docs/refactor/themes.md'])]
    public function test_a_plugin_of_version_3_leads_to_the_guide(string $type, string $section, string $guide): void
    {
        $this->install([['old/version.xml', "<version><application>old</application><type>$type</type></version>"], ['old/OldPlugin.php', '<?php']])
            ->expectsOutputToContain("\"$section\": $guide")->assertFailed();

        $this->assertSame([], $this->namesIn('plugins'));
        $this->assertStringContainsString("\n## $section\n", $this->files->get(dirname(__DIR__, 3)."/$guide"));
    }

    public function test_a_plugin_that_cannot_work_here_is_refused_with_the_reason(): void
    {
        $other = config('pkp.app') === 'ojs' ? 'omp' : 'ojs';
        $name = ApplicationDefinition::current()->name();

        $this->install($this->moss(['apps' => [$other]]))->expectsOutputToContain("not for $name")->assertFailed();
        $this->install($this->moss(['compatible' => ['4.1', '4.2']]))->expectsOutputToContain("moss 1.0.0 is for $name 4.1, 4.2, and this is 4.0.1.")->assertFailed();
        $this->install($this->moss(['name' => '../moss']))->expectsOutputToContain('lowercase letters')->assertFailed();
        $this->install([['moss/plugin.json', '{"name": "moss",}']])->expectsOutputToContain('[moss/plugin.json] is not valid JSON')->assertFailed();
        $this->install([['moss/readme.md', 'Moss']])->expectsOutputToContain('no plugin.json')->assertFailed();
        $this->install([['moss/plugin.json/readme.md', 'Moss']])->expectsOutputToContain('no plugin.json')->assertFailed();
        $this->install([['moss/plugin.json', str_repeat(' ', 1_000_000).$this->pluginJson()]])->expectsOutputToContain('no plugin.json')->assertFailed();

        $this->assertSame([], $this->namesIn('plugins'));
    }

    public function test_a_newer_version_takes_the_place_of_the_old_one(): void
    {
        $this->install($this->moss([['moss/src/Gone.php', '<?php']]))->assertSuccessful();
        $this->readPluginsAnew();

        $this->install($this->moss(['version' => '1.1.0']))->expectsOutputToContain('moss 1.1.0 is installed, in place of 1.0.0.')->assertSuccessful();

        $this->assertSame(['MossPlugin.php'], $this->namesIn('plugins/moss/src'));
        $this->assertSame(['moss'], $this->namesIn('plugins'));
    }

    #[TestWith(['plugin:list'])]
    #[TestWith(['migrate'])]
    public function test_the_old_one_comes_back_if_the_new_one_does_not_start(string $failing): void
    {
        $this->install($this->moss())->assertSuccessful();
        Process::fake(fn (PendingProcess $process) => in_array($failing, $process->command) ? Process::result('No table <moss>', exitCode: 1) : Process::result('moss'));

        $this->install([...$this->moss(['version' => '1.1.0']), ['moss/database/migrations/one.php', '<?php']])
            ->expectsOutputToContain('No table <moss>')->assertFailed();

        $this->assertStringContainsString('"1.0.0"', $this->files->get("$this->directory/plugins/moss/plugin.json"));
        $this->assertSame(['moss'], $this->namesIn('plugins'));
    }

    /** What die() does, which old plugins have in their first line. */
    public function test_a_plugin_that_ends_php_is_refused(): void
    {
        Process::fake(fn () => Process::result());

        $this->install($this->moss())->expectsOutputToContain('PHP ends without an error')->assertFailed();
        $this->assertSame([], $this->namesIn('plugins'));
    }

    public function test_something_else_in_its_place_is_not_replaced(): void
    {
        $this->files->makeDirectory("$this->directory/plugins/moss");
        $this->files->put("$this->directory/plugins/moss/notes.txt", 'Mine');
        $this->install($this->moss())->expectsOutputToContain('There is something else in')->assertFailed();

        $this->files->put("$this->directory/plugins/moss/plugin.json", $this->pluginJson(['name' => 'fern']));
        $this->readPluginsAnew();
        $this->install($this->moss())->expectsOutputToContain('There is something else in')->assertFailed();
        $this->assertSame(['notes.txt', 'plugin.json'], $this->namesIn('plugins/moss'));

        // One of this name that is damaged can be repaired.
        $this->files->put("$this->directory/plugins/moss/plugin.json", '{');
        $this->readPluginsAnew();
        $this->install($this->moss())->assertSuccessful();
        $this->assertSame(['plugin.json', 'src'], $this->namesIn('plugins/moss'));
    }

    public function test_a_link_of_a_developer_is_replaced_and_what_it_leads_to_stays(): void
    {
        $this->files->makeDirectory("$this->directory/work");
        $this->files->put("$this->directory/work/plugin.json", $this->pluginJson());
        symlink("$this->directory/work", "$this->directory/plugins/moss");

        $this->install($this->moss())->assertSuccessful();

        $this->assertFalse(is_link("$this->directory/plugins/moss"));
        $this->assertSame(['plugin.json'], $this->namesIn('work'));
    }

    public function test_the_checksum_is_compared(): void
    {
        $archive = $this->archive($this->moss());

        $this->artisan('plugin:install', ['archive' => "$this->directory/moss.tar.gz", '--sha256' => str_repeat('0', 64)])->expectsOutputToContain('not the archive that the checksum is for')->assertFailed();
        $this->artisan('plugin:install', ['archive' => "$this->directory/moss.tar.gz", '--sha256' => strtoupper(hash('sha256', $archive))])->assertSuccessful();
    }

    public function test_an_address_needs_https_and_a_checksum(): void
    {
        $archive = $this->archive($this->moss());
        $checksum = hash('sha256', $archive);
        Http::fake(['https://example.org/moss.tar.gz' => Http::response($archive), 'https://example.org/gone.tar.gz' => Http::response('', 404)]);

        foreach ([['http://example.org/moss.tar.gz', $checksum], ['https://example.org/moss.tar.gz', null], ['ftp://example.org/moss.tar.gz', $checksum], ["phar://$this->directory/moss.tar.gz", $checksum]] as [$address, $sha256]) {
            $this->artisan('plugin:install', ['archive' => $address, '--sha256' => $sha256])->expectsOutputToContain('has to begin with https://')->assertFailed();
        }

        Http::assertNothingSent();
        $this->artisan('plugin:install', ['archive' => 'https://example.org/gone.tar.gz', '--sha256' => $checksum])->expectsOutputToContain('could not be downloaded')->assertFailed();
        $this->artisan('plugin:install', ['archive' => 'https://example.org/moss.tar.gz', '--sha256' => $checksum])->assertSuccessful();
        Http::assertSent(fn (Request $request) => $request->url() === 'https://example.org/moss.tar.gz');
        $this->assertSame(['moss'], $this->namesIn('plugins'));
    }

    public function test_the_list_says_what_is_wrong(): void
    {
        foreach (['spruce' => null, 'future' => '5.0'] as $name => $version) {
            $this->files->makeDirectory("$this->directory/plugins/$name/src", recursive: true);
            $this->files->put("$this->directory/plugins/$name/plugin.json", $this->pluginJson(['name' => $name, 'compatible' => array_filter([$version]), 'namespace' => ucfirst($name)]));
            $this->files->put("$this->directory/plugins/$name/src/MossPlugin.php", '<?php namespace '.ucfirst($name).'; final class MossPlugin extends \Pkp\Core\Plugins\Plugin {}');
        }

        $this->files->makeDirectory("$this->directory/plugins/torn");
        $this->files->put("$this->directory/plugins/torn/plugin.json", '{');
        config(['pkp.plugins' => ["$this->directory/plugins"]]);
        $this->readPluginsAnew();
        app(PluginManager::class)->registerProviders();

        $this->artisan('plugin:list')->expectsOutputToContain('Made for 5.0')->expectsOutputToContain('is not valid JSON')->assertSuccessful();
        $this->artisan('plugin:list', ['name' => 'spruce'])->expectsOutputToContain('spruce')->doesntExpectOutputToContain('torn')->assertSuccessful();
        $this->artisan('plugin:list', ['name' => 'torn'])->expectsOutputToContain('is not valid JSON')->assertFailed();
        $this->artisan('plugin:list', ['name' => 'nowhere'])->expectsOutputToContain('There is no plugin [nowhere].')->assertFailed();
    }

    public function test_a_plugin_is_removed_after_a_question(): void
    {
        $this->install($this->moss())->assertSuccessful();
        $this->readPluginsAnew();
        $question = "Delete $this->directory/plugins/moss? The settings and the tables of the plugin stay, for the case that it comes back.";

        $this->artisan('plugin:remove', ['name' => 'moss'])->expectsConfirmation($question, 'no')->assertFailed();
        $this->assertSame(['moss'], $this->namesIn('plugins'));

        $this->commands = [];
        $this->artisan('plugin:remove', ['name' => 'moss'])->expectsConfirmation($question, 'yes')->expectsOutputToContain('moss is removed')->assertSuccessful();
        $this->assertSame([], $this->namesIn('plugins'));
        $this->assertSame(['optimize:clear --except=compiled', 'queue:restart'], $this->commands);
    }

    public function test_only_what_is_in_the_directory_for_plugins_of_others_can_be_removed(): void
    {
        $this->files->makeDirectory("$this->directory/plugins/torn");
        $this->files->put("$this->directory/plugins/torn/plugin.json", '{');
        $this->readPluginsAnew();

        foreach (['of-all', 'nowhere', '..', '../plugins', '', '*'] as $name) {
            $this->artisan('plugin:remove', ['name' => $name, '--force' => true])->expectsOutputToContain("There is no plugin [$name]")->assertFailed();
        }

        $this->artisan('plugin:remove', ['name' => 'torn', '--force' => true])->assertSuccessful();
        $this->assertSame([], $this->namesIn('plugins'));
        $this->assertDirectoryExists(__DIR__.'/fixtures/plugins/of-all');
    }

    public function test_what_comes_with_the_application_is_not_in_the_directory_for_plugins_of_others(): void
    {
        config(['pkp.plugins' => (require Package::path('config/pkp.php'))['plugins']]);
        $this->readPluginsAnew();
        $this->assertDirectoryIsWritable(array_last(config('pkp.plugins')));

        foreach (glob(base_path('plugins/*/plugin.json')) as $file) {
            $name = basename(dirname($file));
            // Without --force, or a mistake here would delete them.
            $this->artisan('plugin:remove', ['name' => $name])->expectsOutputToContain("There is no plugin [$name]")->assertFailed();
        }
    }

    /** @param list<array{0: string, 1?: string, 2?: string}> $entries */
    private function install(array $entries): mixed
    {
        $this->archive($entries);
        $this->readPluginsAnew();

        return $this->artisan('plugin:install', ['archive' => "$this->directory/moss.tar.gz"]);
    }

    /**
     * A good plugin.
     *
     * @param  array<int|string, mixed>  $changes  of its plugin.json by name, and more files without one
     * @return list<array{0: string, 1?: string, 2?: string}>
     */
    private function moss(array $changes = []): array
    {
        $files = array_filter($changes, is_int(...), ARRAY_FILTER_USE_KEY);
        $changes = array_diff_key($changes, $files);

        return [['moss/', '', self::DIRECTORY], ['moss/plugin.json', $this->pluginJson($changes)], ['moss/src/MossPlugin.php', '<?php // '.($changes['version'] ?? '1.0.0')], ...$files];
    }

    /** @param array<string, mixed> $changes */
    private function pluginJson(array $changes = []): string
    {
        return json_encode([
            'name' => 'moss', 'apps' => ['ojs', 'omp', 'ops'], 'title' => 'Moss', 'version' => '1.0.0', 'namespace' => 'Moss\\', 'provider' => 'MossPlugin', ...$changes,
        ]);
    }

    /** @param list<array{0: string, 1?: string, 2?: string}> $entries name, contents and type */
    private function archive(array $entries): string
    {
        $archive = '';

        foreach ($entries as $entry) {
            [$name, $contents, $type] = $entry + ['', '', self::FILE];
            $archive .= $this->header($name, strlen($contents), $type).$contents.str_repeat("\0", -strlen($contents) & 511);
        }

        $archive = gzencode($archive.str_repeat("\0", 1024));
        $this->files->put("$this->directory/moss.tar.gz", $archive);

        return $archive;
    }

    private function header(string $name, int $size, string $type): string
    {
        $header = pack('a100a8a8a8a12a12a8a1a100a6a2a32a32a8a8a155x12', $name, '0000644', '0000000', '0000000', sprintf('%011o', $size), '00000000000', '        ', $type, $type === '2' ? '/etc/passwd' : '', "ustar\0", '00', '', '', '', '', '');

        return substr_replace($header, sprintf("%06o\0 ", array_sum(unpack('C*', $header))), 148, 8);
    }

    /** A line of attributes, with its own length at the beginning. */
    private function attributes(string $key, string $value): string
    {
        $length = strlen(" $key=$value\n");
        $length += strlen((string) ($length + 2 + intdiv($length, 98)));

        return "$length $key=$value\n";
    }

    /** As in the next process. */
    private function readPluginsAnew(): void
    {
        $this->app->instance(PluginManager::class, PluginManager::ofInstallation($this->app));
    }

    /** @return list<string> */
    private function namesIn(string $directory): array
    {
        return array_values(array_diff(scandir("$this->directory/$directory"), ['.', '..']));
    }
}
