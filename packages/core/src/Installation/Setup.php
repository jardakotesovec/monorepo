<?php

namespace Pkp\Core\Installation;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Encryption\Encrypter;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use PDOException;
use Pkp\Core\Actions\Site\InstallSite;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Console\Commands\ApplicationCommand;
use Pkp\Core\Jobs\UpdateRorOrganizations;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Models\Site;
use Pkp\Core\Rules\Username;
use Pkp\Core\Support\EnvFile;
use Pkp\Core\Upgrade\Baseline;
use Pkp\Core\Upgrade\BaselineState;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * From an unpacked release and an empty database to a site that can be used. The command and the page ask the questions,
 * and this is what they have in common. After an error it can be done again.
 */
final readonly class Setup
{
    public const array DATABASES = ['mysql' => 'MySQL', 'mariadb' => 'MariaDB', 'pgsql' => 'PostgreSQL'];

    public function __construct(
        private Application $app,
        private ApplicationDefinition $application,
        private Filesystem $files,
        private Kernel $console,
        private Requirements $requirements,
        private Baseline $baseline,
        private InstallSite $install,
    ) {}

    /** In a container the variables may come from outside, without a file. */
    public function isConfigured(): bool
    {
        return $this->files->exists($this->app->environmentFilePath()) || filled(config('app.key'));
    }

    /** @return array<string, list<mixed>> for what goes into .env */
    public static function rulesForServer(): array
    {
        return [
            'url' => ['required', 'url:http,https'],
            'timezone' => ['required', 'timezone:all'],
            'files_dir' => ['nullable', 'string'],
            'db_connection' => ['required', Rule::in(array_keys(self::DATABASES))],
            'db_host' => ['required', 'string'],
            'db_port' => ['nullable', 'integer', 'between:1,65535'],
            'db_database' => ['required', 'string'],
            'db_username' => ['required', 'string'],
            'db_password' => ['nullable', 'string'],
        ];
    }

    /** @return array<string, list<mixed>> */
    public static function rulesForSite(): array
    {
        return [
            'locale' => ['required', Rule::in(Languages::codes())],
            'languages' => ['array'],
            'languages.*' => [Rule::in(Languages::codes())],
            'username' => ['required', new Username(isFirst: true)],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', Password::min(8)->max(72)],
        ];
    }

    /**
     * What .env has to say.
     *
     * @param  array<string, string|null>  $answers  see rulesForServer()
     * @return array<string, string>
     */
    public function environment(array $answers): array
    {
        return [
            'APP_NAME' => $this->application->name(),
            'APP_ENV' => 'production',
            'APP_KEY' => 'base64:'.base64_encode(Encrypter::generateKey(config('app.cipher'))),
            'APP_DEBUG' => 'false',
            'APP_URL' => rtrim($answers['url'], '/'),
            'APP_TIMEZONE' => $answers['timezone'],
            'DB_CONNECTION' => $answers['db_connection'],
            'DB_HOST' => $answers['db_host'],
            'DB_PORT' => ($answers['db_port'] ?? '') ?: ($answers['db_connection'] === 'pgsql' ? '5432' : '3306'),
            'DB_DATABASE' => $answers['db_database'],
            'DB_USERNAME' => $answers['db_username'],
            'DB_PASSWORD' => $answers['db_password'] ?? '',
            'FILES_DIR' => ($answers['files_dir'] ?? '') ?: storage_path('app/private'),
            'MAIL_MAILER' => 'sendmail',
        ];
    }

    /**
     * This process has read the configuration already.
     *
     * @param  array<string, string>  $environment
     */
    public function use(array $environment): void
    {
        $connection = $environment['DB_CONNECTION'];

        config([
            'app.key' => $environment['APP_KEY'],
            'app.url' => $environment['APP_URL'],
            'database.default' => $connection,
            "database.connections.$connection" => [
                ...config("database.connections.$connection"),
                'host' => $environment['DB_HOST'],
                'port' => $environment['DB_PORT'],
                'database' => $environment['DB_DATABASE'],
                'username' => $environment['DB_USERNAME'],
                'password' => $environment['DB_PASSWORD'],
            ],
            'filesystems.disks.local.root' => $environment['FILES_DIR'],
        ]);
        DB::purge($connection);
        $this->app->forgetInstance('encrypter');
    }

    /** Why nothing can be installed here. */
    public function problem(): ?string
    {
        try {
            return match (true) {
                ($missing = $this->requirements->missing()) !== [] => implode(' ', $missing),
                $this->baseline->state() === BaselineState::OtherApplication => "This is not the database of {$this->application->name()}.",
                ! in_array($this->baseline->state(), [BaselineState::Empty, BaselineState::Adopted], true) => 'This is the database of an earlier version. Run php artisan '.ApplicationCommand::named('upgrade').'.',
                $this->isInstalled() => "{$this->application->name()} is already installed.",
                default => null,
            };
        } catch (PDOException $exception) {
            return 'The database cannot be reached: '.Str::before($exception->getMessage(), ' (Connection:');
        }
    }

    /** @throws PDOException if the database cannot be reached */
    public function isInstalled(): bool
    {
        return Schema::hasTable('site') && Site::query()->exists();
    }

    public function canWrite(): bool
    {
        return $this->files->isWritable(dirname($this->app->environmentFilePath()));
    }

    /**
     * It holds passwords, so nobody else may read it, not even for a moment.
     *
     * @param  array<string, string>  $environment
     */
    public function write(array $environment): void
    {
        $this->files->replace($this->app->environmentFilePath(), EnvFile::contents($environment), 0600);
    }

    /**
     * @param  array{locale: string, languages?: list<string>, username: string, email: string, password: string}  $site  see rulesForSite()
     * @param  OutputInterface|null  $output  for the names of the tables
     */
    public function install(#[\SensitiveParameter] array $site, ?OutputInterface $output = null): void
    {
        $this->console->call('migrate', ['--force' => true], $output);
        $this->install->handle($site['locale'], $site['languages'] ?? [], $site['username'], $site['email'], $site['password']);
        // Of an installation that was here before, perhaps.
        $this->console->call('cache:clear');

        // Otherwise the search for organisations would find nothing for a month.
        if (! config('pkp.sandbox')) {
            UpdateRorOrganizations::dispatch();
        }
    }
}
