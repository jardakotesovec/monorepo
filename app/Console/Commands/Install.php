<?php

namespace App\Console\Commands;

use App\Actions\Site\InstallSite;
use App\Installation\Requirements;
use App\Localization\Languages;
use App\Models\Site;
use App\Rules\Username;
use App\Support\EnvFile;
use Illuminate\Console\Command;
use Illuminate\Encryption\Encrypter;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use PDOException;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

/**
 * From an unpacked release and an empty database to a site that can be used.
 * Asks for what the options do not say. After an error it can be run again.
 */
final class Install extends Command
{
    /** Options that say what to write into .env. */
    private const array ENVIRONMENT_OPTIONS = ['url', 'timezone', 'files-dir', 'db-connection', 'db-host', 'db-port', 'db-database', 'db-username', 'db-password'];

    protected $signature = 'ojs:install
        {--url= : Address of the site, only used to write .env}
        {--timezone= : e.g. America/Vancouver, only used to write .env}
        {--files-dir= : Directory for the files of submissions, outside of the document root, only used to write .env}
        {--db-connection= : mysql, mariadb or pgsql, only used to write .env}
        {--db-host= : Only used to write .env}
        {--db-port= : Only used to write .env}
        {--db-database= : Only used to write .env}
        {--db-username= : Only used to write .env}
        {--db-password= : Only used to write .env}
        {--locale= : Main language of the site, e.g. en}
        {--language=* : More languages}
        {--admin-username= : Small letters, digits, hyphens and underscores}
        {--admin-email= : Also the contact address of the site}
        {--admin-password= : If you leave it out without a terminal, one is made and shown}';

    protected $description = 'Install OJS in an empty database';

    public function handle(Requirements $requirements, InstallSite $install, Filesystem $files): int
    {
        // In a container the variables may come from outside.
        $isConfigured = $files->exists($this->laravel->environmentFilePath()) || filled(config('app.key'));

        if (! $this->input->isInteractive() && $missing = $this->missingOptions($isConfigured)) {
            $this->components->error('Nobody can be asked here, so these options are needed: '.implode(' ', $missing));

            return self::FAILURE;
        }

        $environment = [];

        if (! $isConfigured) {
            if (! $environment = $this->askForEnvironment()) {
                return self::FAILURE;
            }

            $this->use($environment);
        } elseif ($ignored = $this->given(self::ENVIRONMENT_OPTIONS)) {
            $this->components->warn('The site is configured already. Without effect: '.implode(' ', $ignored));
        }

        if ($problem = $this->findProblem($requirements)) {
            $this->components->error($problem);

            return self::FAILURE;
        }

        if ($environment !== []) {
            // It holds passwords, so nobody else may read it, not even for a moment.
            $files->replace($this->laravel->environmentFilePath(), EnvFile::contents($environment), 0600);
        }

        if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS || ! $site = $this->askForSite()) {
            return self::FAILURE;
        }

        $install->handle($site['locale'], $site['language'], $site['username'], $site['email'], $site['password']);
        $this->call('cache:clear');
        $this->describeWhatIsLeft();

        return self::SUCCESS;
    }

    /**
     * @param  list<string>  $names
     * @return list<string>
     */
    private function given(array $names): array
    {
        return array_values(array_map(fn (string $name) => "--$name", array_filter($names, fn (string $name) => $this->option($name) !== null)));
    }

    /** @return list<string> */
    private function missingOptions(bool $isConfigured): array
    {
        $needed = [...($isConfigured ? [] : ['url', 'db-connection', 'db-database', 'db-username']), 'admin-email'];

        return array_values(array_diff(array_map(fn (string $name) => "--$name", $needed), $this->given($needed)));
    }

    /** @return array<string, string>|null what goes into .env, null if something is invalid */
    private function askForEnvironment(): ?array
    {
        $connection = $this->option('db-connection') ?? select('Database', ['mysql' => 'MySQL', 'mariadb' => 'MariaDB', 'pgsql' => 'PostgreSQL']);
        $environment = [
            'APP_NAME' => 'Open Journal Systems',
            'APP_ENV' => 'production',
            'APP_KEY' => 'base64:'.base64_encode(Encrypter::generateKey(config('app.cipher'))),
            'APP_DEBUG' => 'false',
            'APP_URL' => rtrim($this->option('url') ?? text('Address of the site', placeholder: 'https://journals.example.org', required: true), '/'),
            'APP_TIMEZONE' => $this->option('timezone') ?? 'UTC',
            'DB_CONNECTION' => $connection,
            'DB_HOST' => $this->option('db-host') ?? text('Host of the database', default: '127.0.0.1', required: true),
            'DB_PORT' => $this->option('db-port') ?? ($connection === 'pgsql' ? '5432' : '3306'),
            'DB_DATABASE' => $this->option('db-database') ?? text('Name of the database', required: true),
            'DB_USERNAME' => $this->option('db-username') ?? text('User of the database', required: true),
            'DB_PASSWORD' => $this->option('db-password') ?? password('Password of the database'),
            'FILES_DIR' => $this->option('files-dir') ?? storage_path('app/private'),
            'MAIL_MAILER' => 'sendmail',
        ];

        return $this->isValid($environment, [
            'APP_URL' => ['url:http,https'],
            'APP_TIMEZONE' => ['timezone:all'],
            'DB_CONNECTION' => [Rule::in(['mysql', 'mariadb', 'pgsql'])],
        ]) ? $environment : null;
    }

    /**
     * This process has read the configuration already.
     *
     * @param  array<string, string>  $environment
     */
    private function use(array $environment): void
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
        $this->laravel->forgetInstance('encrypter');
    }

    /**
     * @param  array<string, mixed>  $answers
     * @param  array<string, list<mixed>>  $rules
     */
    private function isValid(array $answers, array $rules): bool
    {
        $errors = validator($answers, $rules)->errors()->all();
        array_map($this->components->error(...), $errors);

        return $errors === [];
    }

    private function findProblem(Requirements $requirements): ?string
    {
        if ($missing = $requirements->missing()) {
            return implode(' ', $missing);
        }

        try {
            return match (true) {
                Schema::hasTable('versions') && ! Schema::hasTable('migrations') => 'This is the database of an earlier version. Run php artisan ojs:upgrade.',
                Schema::hasTable('site') && Site::query()->exists() => 'OJS is already installed.',
                default => null,
            };
        } catch (PDOException $exception) {
            return 'The database cannot be reached: '.Str::before($exception->getMessage(), ' (Connection:');
        }
    }

    /** @return array{locale: string, language: list<string>, username: string, email: string, password: string}|null null if something is invalid */
    private function askForSite(): ?array
    {
        $site = [
            'locale' => $this->option('locale') ?? text('Main language of the site', default: 'en', required: true),
            'language' => array_values($this->option('language')),
            'username' => $this->option('admin-username') ?? text('Username of the administrator', default: 'admin', required: true),
            'email' => $this->option('admin-email') ?? text('Email address of the administrator', required: true),
            'password' => $this->option('admin-password') ?? $this->choosePassword(),
        ];

        return $this->isValid($site, [
            'locale' => [Rule::in(Languages::codes())],
            'language.*' => [Rule::in(Languages::codes())],
            'username' => [new Username],
            'email' => ['email'],
            'password' => [Password::min(8)->max(72)],
        ]) ? $site : null;
    }

    private function choosePassword(): string
    {
        if ($this->input->isInteractive()) {
            return password('Password of the administrator', hint: 'At least 8 characters', required: true);
        }

        $password = Str::password(20, symbols: false);
        $this->components->info("The password of the administrator is $password");

        return $password;
    }

    private function describeWhatIsLeft(): void
    {
        $this->components->info('OJS is installed. Sign in at '.config('app.url').'/index/login');
        $this->components->bulletList([
            'The document root of the web server is '.public_path(),
            'The web server needs to read '.$this->laravel->environmentFilePath().' and to write into '.storage_path(),
            'Let cron run the recurring tasks: * * * * * cd '.base_path().' && php artisan schedule:run',
            'Keep a worker running for the queue: php artisan queue:work --tries=3 --backoff=5. Or set QUEUE_IN_SCHEDULE=true and cron does this too',
            'Without cron, visitors keep both going. With a worker and cron, set WEB_RUNNER=false',
        ]);
    }
}
