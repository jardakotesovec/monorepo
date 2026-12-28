<?php

namespace App\Plugins;

use App\Access\PermissionMatrix;
use App\Enums\Role;
use App\Extensions\Extensions;
use App\Fields\Field;
use App\Fields\FieldRegistry;
use App\Http\Middleware\RecognizeUser;
use App\Mail\Mailables;
use App\Mail\TemplateMail;
use App\Models\Journal;
use App\Notifications\NotificationKind;
use App\Notifications\NotificationTypes;
use App\Support\CurrentJournal;
use App\Website\Slots;
use BackedEnum;
use Closure;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Base of every plugin: a Laravel service provider that knows its own files.
 *
 * Override register() and boot() as in any provider. The provider is booted
 * even where the plugin is switched off, so add things with the methods below.
 * They take care that nothing happens in a journal that does not use it.
 *
 * Loaded by convention, if the file or directory exists:
 *
 *   routes/api.php      /api/v2/journals/{journal}/plugins/{name}/..., for users who are signed in
 *   routes/api-public.php   the same, for everybody who can visit the journal
 *   routes/web.php      /{journal}/...
 *   resources/views     view('{name}::...')
 *   lang                __('...') from the .po files
 *   database/migrations
 */
abstract class Plugin extends ServiceProvider
{
    final public function __construct(Application $app, protected readonly Manifest $manifest)
    {
        parent::__construct($app);

        $this->booting($this->loadConventions(...));
    }

    /**
     * Settings of the plugin. They get an API and a form without further code.
     *
     * @return list<Field>
     */
    public static function settings(): array
    {
        return [];
    }

    /**
     * Rules that need more than one setting, e.g. a password that is needed
     * only while something is switched on.
     *
     * @param  array<string, mixed>  $settings  as they are going to be, by field name
     * @param  Journal|null  $journal  null for the whole site
     * @return array<string, string> messages by field name
     */
    public static function checkSettings(array $settings, ?Journal $journal): array
    {
        return [];
    }

    public function name(): string
    {
        return $this->manifest->name;
    }

    protected function setting(string $name, Journal|int|null $journal = null): mixed
    {
        return $this->plugins()
            ->settings($this->name(), $journal ?? $this->app->make(CurrentJournal::class)->id())
            ->get($name);
    }

    /**
     * Add fields to a model. They are stored, validated, versioned and shown in
     * the API like those of the model itself.
     *
     * @param  class-string<Model>  $model
     */
    protected function addFields(string $model, Field ...$fields): void
    {
        $this->app->make(FieldRegistry::class)->add($model, ...array_map(
            fn (Field $field) => $field->ownedBy($this->name()),
            $fields,
        ));
    }

    /**
     * Listen to an event while the plugin is active.
     *
     * @param  class-string  $event
     * @param  class-string|Closure  $listener  a class with a handle() method, or a closure. A class that implements
     *                                          ShouldQueue or ShouldHandleEventsAfterCommit is treated as Laravel does
     */
    protected function listen(string $event, string|Closure $listener): void
    {
        $callback = $listener instanceof Closure
            ? $listener
            : fn (object $event) => Event::makeListener($listener)($event::class, [$event]);

        Event::listen($event, $this->plugins()->whenActive($this->name(), $callback));
    }

    /** Give roles a permission: a case of an enum of the plugin, or one of the application that they do not have. */
    protected function grant(BackedEnum $permission, Role ...$roles): void
    {
        $this->app->make(PermissionMatrix::class)->grant($permission, ...$roles);
    }

    /**
     * Offer an implementation of one of the application's contracts.
     *
     * @param  class-string  $contract
     * @param  class-string  ...$classes
     */
    protected function extend(string $contract, string ...$classes): void
    {
        foreach ($classes as $class) {
            $this->app->make(Extensions::class)->add($contract, $class, $this->name());
        }
    }

    /**
     * Make emails known, so that journals find them in the list and can change
     * their texts. A journal that does not use the plugin does not see them.
     *
     * @param  class-string<TemplateMail>  ...$classes
     */
    protected function addMail(string ...$classes): void
    {
        foreach ($classes as $class) {
            $this->app->make(Mailables::class)->add($class, $this->name());
        }
    }

    /**
     * Make kinds of notifications known, so that Notifier can send them and
     * users of the journal can turn them off in their profile.
     *
     * @param  class-string<NotificationKind>  $enum
     */
    protected function addNotifications(string $enum): void
    {
        $this->app->make(NotificationTypes::class)->add($enum, $this->name());
    }

    /**
     * Show something at a place of the public pages that is meant for it. The
     * list of slots is in docs/refactor/plugins.md.
     *
     * @param  string  $view  e.g. "funding::article"
     * @param  Closure|null  $data  gets what the slot gives as named arguments and returns the variables of the
     *                              view, or null if there is nothing to show. Without it the view gets what the slot gives
     */
    protected function fill(string $slot, string $view, ?Closure $data = null): void
    {
        $this->app->make(Slots::class)->fill($slot, $this->name(), $view, $data);
    }

    /**
     * Do something again and again for every journal that uses the plugin. It
     * is the current one then. Work that takes long belongs in a queued job.
     *
     * @param  string  $name  unique within the plugin
     * @param  'hourly'|'daily'|'weekly'|'monthly'  $frequency
     * @param  Closure(Journal): mixed  $work
     */
    protected function repeat(string $name, string $frequency, Closure $work): void
    {
        $this->callAfterResolving(Schedule::class, fn (Schedule $schedule) => $schedule
            ->call(fn () => Journal::query()->where('enabled', 1)->get()
                ->filter(fn (Journal $journal) => $this->plugins()->isActive($this->name(), $journal))
                ->each(fn (Journal $journal) => $this->app->make(CurrentJournal::class)->run($journal, fn () => $work($journal))))
            ->name("{$this->name()}:$name")
            ->withoutOverlapping()
            ->{$frequency}());
    }

    private function plugins(): PluginManager
    {
        return $this->app->make(PluginManager::class);
    }

    private function loadConventions(): void
    {
        $path = $this->manifest->path(...);

        if (is_dir($path('resources/views'))) {
            $this->loadViewsFrom($path('resources/views'), $this->name());
        }

        if (is_dir($path('lang'))) {
            $this->app->make('translation.loader')->addPath($path('lang'));
        }

        if (is_dir($path('database/migrations'))) {
            $this->loadMigrationsFrom($path('database/migrations'));
        }

        if ($this->app->routesAreCached()) {
            return;
        }

        foreach ([
            'routes/api.php' => ['auth:sanctum,legacy-token'],
            'routes/api-public.php' => ['public', RecognizeUser::class, 'throttle:60,1', 'can:view,journal'],
        ] as $file => $middleware) {
            if (is_file($file = $path($file))) {
                Route::middleware(['api', "plugin:{$this->name()}", ...$middleware])
                    ->prefix("api/v2/journals/{journal}/plugins/{$this->name()}")
                    ->name("api.plugins.{$this->name()}.")
                    ->scopeBindings()
                    ->group($file);
            }
        }

        if (is_file($file = $path('routes/web.php'))) {
            Route::middleware(['web', "plugin:{$this->name()}"])
                ->prefix('{journal}')
                ->name("plugins.{$this->name()}.")
                ->group($file);
        }
    }
}
