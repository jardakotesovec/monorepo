<?php

namespace Pkp\Core\Http\Controllers\Site;

use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use PDOException;
use Pkp\Core\Installation\InstallCode;
use Pkp\Core\Installation\Setup;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Support\EnvFile;
use Pkp\Core\Website\Themes;

/**
 * Installs an application, for those who have no shell on their server. As soon as there is a site, the page is gone.
 *
 * There is no session yet, so what was entered goes from the request into the page. The code of the form is also what keeps
 * other websites from sending it.
 */
final readonly class InstallController
{
    public function __construct(private Setup $setup, private InstallCode $code, private Themes $themes) {}

    public function show(Request $request): Response
    {
        $this->prepare($request);
        $this->code->prepare();

        return $this->form($request, $this->setup->isConfigured());
    }

    public function store(Request $request): Response
    {
        $this->prepare($request);
        // Before the answers are used, which looks the same.
        $isConfigured = $this->setup->isConfigured();
        $code = $request->input('code');

        // Whoever does not know it learns nothing else, not even whether there is a database.
        if (! is_string($code) || ! $this->code->matches($code)) {
            return $this->form($request, $isConfigured, ['code' => __('installer.wrongCode')]);
        }

        $rules = [...($isConfigured ? [] : Setup::rulesForServer()), ...Setup::rulesForSite()];
        $answers = validator($request->all(), [...$rules, 'password' => [...$rules['password'], 'confirmed']], attributes: $this->labels());

        if ($answers->fails()) {
            return $this->form($request, $isConfigured, $answers->errors()->toArray());
        }

        $environment = $isConfigured ? null : $this->setup->environment($answers->validated());
        ignore_user_abort(true);
        set_time_limit(0);

        // Whoever clicks twice must not make the tables twice.
        return Cache::lock('install', 600)->block(300, fn () => $this->install($request, $answers->validated(), $environment));
    }

    /**
     * @param  array<string, mixed>  $answers
     * @param  array<string, string>|null  $environment  null if there is one already
     */
    private function install(Request $request, #[\SensitiveParameter] array $answers, #[\SensitiveParameter] ?array $environment): Response
    {
        if ($environment !== null) {
            $this->setup->use($environment);
        }

        if ($problem = $this->setup->problem()) {
            return $this->form($request, $environment === null, ['server' => $problem]);
        }

        if ($environment !== null) {
            if (! $this->setup->canWrite()) {
                return $this->page('install.settings', ['contents' => EnvFile::contents($environment)]);
            }

            $this->setup->write($environment);
        }

        $this->setup->install($answers);
        $this->code->delete();

        return $this->page('install.done', ['loginUrl' => config('app.url').'/index/login']);
    }

    private function prepare(Request $request): void
    {
        if ($obstacle = $this->obstacle()) {
            abort(response($obstacle, 500, ['Content-Type' => 'text/plain']));
        }

        config(['session.driver' => 'array']);
        app()->setLocale(Languages::match($request->getLanguages(), Languages::codes()) ?? 'en');
        $this->themes->applyRootViews();
    }

    /** What has to be repaired on the server before there can be a page that says it. */
    private function obstacle(): ?string
    {
        return match (true) {
            ! is_writable(storage_path('framework/views')) || ! is_writable(storage_path('app')) => 'The web server has to be allowed to write into the directory "storage" and all below it.',
            ! $this->setup->isConfigured() => null,
            blank(config('app.key')) => 'The file .env has no APP_KEY. Run "php artisan key:generate", or delete the file, and this page asks for everything.',
            default => $this->findProblemWithDatabase(),
        };
    }

    private function findProblemWithDatabase(): ?string
    {
        try {
            abort_if($this->setup->isInstalled(), 404);
        } catch (PDOException) {
            return 'The database that is named in .env cannot be reached.';
        }

        return null;
    }

    /** @param array<string, string|list<string>> $errors by field */
    private function form(Request $request, bool $isConfigured, array $errors = []): Response
    {
        View::share('errors', new ViewErrorBag()->put('default', new MessageBag($errors)));

        return $this->page('install.form', [
            'entered' => $request->collect()->only(array_keys($this->labels()))->filter(fn (mixed $answer) => is_string($answer))->all(),
            'isConfigured' => $isConfigured,
            'labels' => $this->labels(),
            'languages' => array_combine(Languages::codes(), array_map(Languages::name(...), Languages::codes())),
            'timezones' => array_combine(DateTimeZone::listIdentifiers(), DateTimeZone::listIdentifiers()),
        ]);
    }

    /** @param array<string, mixed> $data */
    private function page(string $view, array $data): Response
    {
        return response()->view($view, $data)->header('Cache-Control', 'no-store');
    }

    /** @return array<string, string> by field */
    private function labels(): array
    {
        return [
            'code' => __('installer.code'),
            'url' => __('installer.url'),
            'timezone' => __('installer.timezone'),
            'files_dir' => __('installer.filesDir'),
            'db_connection' => __('installer.databaseDriver'),
            'db_host' => __('installer.databaseHost'),
            'db_port' => __('installer.databasePort'),
            'db_database' => __('installer.databaseName'),
            'db_username' => __('installer.databaseUsername'),
            'db_password' => __('installer.databasePassword'),
            'locale' => __('installer.locale'),
            'username' => __('user.username'),
            'email' => __('user.email'),
            'password' => __('user.password'),
        ];
    }
}
