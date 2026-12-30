<?php

namespace Pkp\Core\Console\Commands;

use Illuminate\Support\Str;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Installation\Setup;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

/** Installs an application in an empty database. Asks for what the options do not say. */
final class Install extends ApplicationCommand
{
    /** Options that say what to write into .env. */
    private const array ENVIRONMENT_OPTIONS = ['url', 'timezone', 'files-dir', 'db-connection', 'db-host', 'db-port', 'db-database', 'db-username', 'db-password'];

    protected $signature = 'app:install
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

    protected $description = 'Install the application in an empty database';

    public function __construct(private readonly ApplicationDefinition $application)
    {
        parent::__construct();
    }

    public function handle(Setup $setup): int
    {
        $isConfigured = $setup->isConfigured();

        if (! $this->input->isInteractive() && $missing = $this->missingOptions($isConfigured)) {
            $this->components->error('Nobody can be asked here, so these options are needed: '.implode(' ', $missing));

            return self::FAILURE;
        }

        $environment = null;

        if (! $isConfigured) {
            if (! $server = $this->askForServer()) {
                return self::FAILURE;
            }

            $setup->use($environment = $setup->environment($server));
        } elseif ($ignored = $this->given(self::ENVIRONMENT_OPTIONS)) {
            $this->components->warn('The site is configured already. Without effect: '.implode(' ', $ignored));
        }

        if ($problem = $setup->problem()) {
            $this->components->error($problem);

            return self::FAILURE;
        }

        if (! $site = $this->askForSite()) {
            return self::FAILURE;
        }

        if ($environment !== null) {
            $setup->write($environment);
        }

        $setup->install($site, $this->output);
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

    /** @return array<string, string|null>|null null if something is invalid */
    private function askForServer(): ?array
    {
        return $this->validate([
            'url' => $this->option('url') ?? text('Address of the site', placeholder: 'https://books.example.org', required: true),
            'timezone' => $this->option('timezone') ?? 'UTC',
            'files_dir' => $this->option('files-dir'),
            'db_connection' => $this->option('db-connection') ?? select('Database', Setup::DATABASES),
            'db_host' => $this->option('db-host') ?? text('Host of the database', default: '127.0.0.1', required: true),
            'db_port' => $this->option('db-port'),
            'db_database' => $this->option('db-database') ?? text('Name of the database', required: true),
            'db_username' => $this->option('db-username') ?? text('User of the database', required: true),
            'db_password' => $this->option('db-password') ?? password('Password of the database'),
        ], Setup::rulesForServer());
    }

    /** @return array{locale: string, languages: list<string>, username: string, email: string, password: string}|null null if something is invalid */
    private function askForSite(): ?array
    {
        return $this->validate([
            'locale' => $this->option('locale') ?? text('Main language of the site', default: 'en', required: true),
            'languages' => array_values($this->option('language')),
            'username' => $this->option('admin-username') ?? text('Username of the administrator', default: 'admin', required: true),
            'email' => $this->option('admin-email') ?? text('Email address of the administrator', required: true),
            'password' => $this->option('admin-password') ?? $this->choosePassword(),
        ], Setup::rulesForSite());
    }

    /**
     * @template T of array
     *
     * @param  T  $answers
     * @param  array<string, list<mixed>>  $rules
     * @return T|null
     */
    private function validate(array $answers, array $rules): ?array
    {
        $errors = validator($answers, $rules)->errors()->all();
        array_map($this->components->error(...), $errors);

        return $errors === [] ? $answers : null;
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
        $this->components->info($this->application->name().' is installed. Sign in at '.config('app.url').'/index/login');
        $this->components->bulletList([
            'The document root of the web server is '.public_path(),
            'The web server needs to read '.$this->laravel->environmentFilePath().' and to write into '.storage_path(),
            'Let cron run the recurring tasks: * * * * * cd '.base_path().' && php artisan schedule:run',
            'Keep a worker running for the queue: php artisan queue:work --tries=3 --backoff=5. Or set QUEUE_IN_SCHEDULE=true and cron does this too',
            'Without cron, visitors keep both going. With a worker and cron, set WEB_RUNNER=false',
        ]);
    }
}
