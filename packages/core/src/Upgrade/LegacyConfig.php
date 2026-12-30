<?php

namespace Pkp\Core\Upgrade;

use Illuminate\Support\Facades\DB;

/**
 * The config.inc.php for the code of version 3.6. Its migrations read some of the old one, such as the settings of ORCID,
 * so all of it stays, and what this installation says otherwise stands after it: the last value counts there.
 */
final class LegacyConfig
{
    /** Neither emails nor cron, and no questions to other servers: this proxy does not answer. */
    private const array QUIET = [
        'general' => ['installed' => true, 'sandbox' => false],
        'cache' => ['default' => 'file'],
        'debug' => ['deprecation_warnings' => false],
        'email' => ['default' => 'log'],
        'proxy' => ['http_proxy' => 'http://127.0.0.1:9', 'https_proxy' => 'http://127.0.0.1:9'],
        'queues' => ['default_connection' => 'database', 'default_queue' => 'queue', 'job_runner' => false],
        'schedule' => ['task_runner' => false],
        'search' => ['driver' => 'database'],
    ];

    /**
     * @param  string  $old  the contents of the old one
     * @param  string  $tools  the directory of the code that reads it
     */
    public static function contents(string $old, string $tools): string
    {
        $text = "$old\n";

        foreach (array_merge_recursive(self::QUIET, self::ofThisInstallation($tools)) as $section => $settings) {
            $text .= "[$section]\n";

            foreach ($settings as $name => $value) {
                $text .= "$name = ".(is_bool($value) ? ($value ? 'On' : 'Off') : '"'.addslashes($value).'"')."\n";
            }
        }

        return $text;
    }

    /** @return array<string, array<string, string>> */
    private static function ofThisInstallation(string $tools): array
    {
        $database = DB::connection()->getConfig();
        // Its own order of letters may not be that of the tables, see LegacyStep. PostgreSQL has none here.
        $hasLetters = isset($database['charset'], $database['collation']);

        return [
            // Secrets in the database are encrypted with this key.
            'general' => ['app_key' => config('app.key')],
            'security' => ['cipher' => config('app.cipher')],
            'database' => [
                'driver' => ['pgsql' => 'postgres9', 'mysql' => 'mysqli'][$database['driver']] ?? $database['driver'],
                'name' => $database['database'],
                ...array_map(fn (string $key) => (string) ($database[$key] ?? ''), array_combine($keys = ['host', 'port', 'username', 'password', 'unix_socket'], $keys)),
                ...($hasLetters ? ['collation' => $database['collation']] : []),
            ],
            // Before 3.4 the languages had other names.
            'i18n' => ['locale' => config('app.locale'), ...($hasLetters ? ['connection_charset' => $database['charset']] : [])],
            'files' => [
                'files_dir' => config('filesystems.disks.local.root'),
                'public_files_dir' => self::relative(config('filesystems.disks.public.root'), $tools),
            ],
        ];
    }

    /** Some of its migrations put their own directory before this one, and others do not. */
    private static function relative(string $path, string $tools): string
    {
        return str_repeat('../', substr_count((string) realpath($tools), '/')).ltrim((string) realpath($path), '/');
    }
}
