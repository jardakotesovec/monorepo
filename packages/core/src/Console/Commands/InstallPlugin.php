<?php

namespace Pkp\Core\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Facades\Http;
use Pkp\Core\Plugins\PluginInstaller;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Plugins\PluginRefused;
use Symfony\Component\Console\Formatter\OutputFormatter;

/** Installs a plugin or a theme of others, or a newer version of one. For servers without Composer. */
final class InstallPlugin extends Command
{
    private const int LARGEST_DOWNLOAD = 100_000_000;

    protected $signature = 'plugin:install
        {archive : A .tar.gz, or its address, which begins with https://}
        {--sha256= : The checksum that its author gives. An address needs one}';

    protected $description = 'Install a plugin or a theme, or a newer version of it';

    public function handle(PluginInstaller $installer, PluginManager $plugins): int
    {
        $archive = $this->argument('archive');
        $download = str_contains($archive, '://') ? tempnam(sys_get_temp_dir(), 'pkp-plugin-') : null;

        try {
            $download === null || $this->download($archive, $download);
            $this->compare($download ?? $archive);
            $plugin = $installer->install($download ?? $archive);
        } catch (PluginRefused $refusal) {
            $this->components->error('Nothing was installed.');
            // Some of it comes from the archive, so without what a terminal would obey.
            $this->output->text(explode("\n", OutputFormatter::escape(preg_replace('/[^\n\x20-\x7E\x80-\xFF]/', '', $refusal->getMessage()))));

            return self::FAILURE;
        } finally {
            $download === null || unlink($download);
        }

        $before = $plugins->find($plugin->name);
        $this->components->info("$plugin->name $plugin->version is installed".($before === null ? '.' : ", in place of $before->version."));
        $this->components->bulletList([
            ...($before === null ? ['Plugins are switched on under '.($plugin->siteWide ? 'Administration, Site Settings' : 'Settings, Website').', Plugins. A theme is chosen under Appearance'] : []),
            'If this server uses php artisan optimize, run it again',
        ]);

        return self::SUCCESS;
    }

    /** @throws PluginRefused */
    private function download(string $address, string $file): void
    {
        if (! str_starts_with($address, 'https://') || blank($this->option('sha256'))) {
            throw new PluginRefused('An address has to begin with https:// and needs --sha256= with the checksum that the author of the plugin gives.');
        }

        try {
            Http::connectTimeout(30)->timeout(600)->sink($file)->withOptions([
                'allow_redirects' => ['protocols' => ['https']],
                // It ends the download.
                'progress' => fn (int $size, int $bytes) => $bytes > self::LARGEST_DOWNLOAD,
            ])->get($address)->throw();
        } catch (HttpClientException $exception) {
            $reason = filesize($file) > self::LARGEST_DOWNLOAD ? 'It is too large.' : $exception->getMessage();

            throw new PluginRefused("The archive could not be downloaded. $reason", previous: $exception);
        }
    }

    /** @throws PluginRefused if it is not the file that the checksum is for */
    private function compare(string $file): void
    {
        $expected = strtolower(trim((string) $this->option('sha256')));

        if (! is_file($file) || ! is_readable($file)) {
            throw new PluginRefused("The file [$file] cannot be read.");
        }

        if ($expected !== '' && ! hash_equals($expected, (string) hash_file('sha256', $file))) {
            throw new PluginRefused('This is not the archive that the checksum is for. It has '.hash_file('sha256', $file).'.');
        }
    }
}
