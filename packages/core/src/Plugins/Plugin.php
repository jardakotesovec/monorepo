<?php

namespace Pkp\Core\Plugins;

use BackedEnum;
use Closure;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use Pkp\Core\Access\PermissionMatrix;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Enums\Role;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Fields\Field;
use Pkp\Core\Fields\FieldRegistry;
use Pkp\Core\Http\Middleware\RecognizeUser;
use Pkp\Core\Mail\Mailables;
use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Models\Context;
use Pkp\Core\Notifications\NotificationKind;
use Pkp\Core\Notifications\NotificationTypes;
use Pkp\Core\Support\CurrentContext;
use Pkp\Core\Website\Slots;
use Throwable;

/**
 * Base of every plugin: a Laravel service provider that knows its own files.
 *
 * Override register() and boot() as in any provider. The provider is booted
 * even where the plugin is switched off, so add things with the methods below.
 * They take care that nothing happens in a context that does not use it.
 *
 * Loaded by convention, if the file or directory exists:
 *
 *   routes/api.php      /api/v2/journals/{context}/plugins/{name}/..., for users who are signed in
 *   routes/api-public.php   the same, for everybody who can visit the context
 *   routes/web.php      /{context}/...
 *   resources/views     view('{name}::...')
 *   lang                __('...') from the .po files
 *   lang-{app}          the same in the words of one application: ojs, omp or ops. They come before those in lang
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
     * @param  Context|null  $context  null for the whole site
     * @return array<string, string> messages by field name
     */
    public static function checkSettings(array $settings, ?Context $context): array
    {
        return [];
    }

    public function name(): string
    {
        return $this->manifest->name;
    }

    /**
     * Where its views are. The first directory that has a view is used.
     *
     * @return list<string>
     */
    public function views(): array
    {
        return [$this->manifest->path('resources/views')];
    }

    protected function setting(string $name, Context|int|null $context = null): mixed
    {
        return $this->plugins()
            ->settings($this->name(), $context ?? $this->app->make(CurrentContext::class)->id())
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
        // Nobody would ever hear it.
        if (! class_exists($event)) {
            throw new InvalidArgumentException("There is no event [$event] here.");
        }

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
     * Make emails known, so that contexts find them in the list and can change
     * their texts. A context that does not use the plugin does not see them.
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
     * users of the context can turn them off in their profile.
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
     * Do something again and again for every context that uses the plugin. It
     * is the current one then. If it fails in one, the others have their turn
     * all the same. Work that takes long belongs in a queued job.
     *
     * @param  string  $name  unique within the plugin
     * @param  'hourly'|'daily'|'weekly'|'monthly'  $frequency
     * @param  Closure(Context): mixed  $work
     */
    protected function repeat(string $name, string $frequency, Closure $work): void
    {
        $this->callAfterResolving(Schedule::class, fn (Schedule $schedule) => $schedule
            ->call(fn () => $this->inEachContext($work))
            ->name("{$this->name()}:$name")
            ->withoutOverlapping()
            ->{$frequency}());
    }

    /** @param Closure(Context): mixed $work */
    private function inEachContext(Closure $work): void
    {
        $failure = null;

        foreach (Context::query()->where('enabled', 1)->get() as $context) {
            try {
                if ($this->plugins()->isActive($this->name(), $context)) {
                    $this->app->make(CurrentContext::class)->run($context, fn () => $work($context));
                }
            } catch (Throwable $exception) {
                $failure === null ? $failure = $exception : report($exception);
            }
        }

        // Not before every context had its turn. The administration then shows that the task failed.
        $failure === null || throw $failure;
    }

    private function plugins(): PluginManager
    {
        return $this->app->make(PluginManager::class);
    }

    private function loadConventions(): void
    {
        $path = $this->manifest->path(...);

        if ($views = array_filter($this->views(), is_dir(...))) {
            $this->loadViewsFrom($views, $this->name());
        }

        foreach ($this->manifest->messages() as $directory) {
            $this->app->make('translation.loader')->addPath($directory);
        }

        if (is_dir($path('database/migrations'))) {
            $this->loadMigrationsFrom($path('database/migrations'));
        }

        if ($this->app->routesAreCached()) {
            return;
        }

        foreach ([
            'routes/api.php' => ['auth:sanctum,legacy-token'],
            'routes/api-public.php' => ['public', RecognizeUser::class, 'throttle:60,1', 'can:view,context'],
        ] as $file => $middleware) {
            if (is_file($file = $path($file))) {
                Route::middleware(['api', "plugin:{$this->name()}", ...$middleware])
                    ->prefix('api/v2/'.ApplicationDefinition::current()->context()->api."/{context}/plugins/{$this->name()}")
                    ->name("api.plugins.{$this->name()}.")
                    ->scopeBindings()
                    ->group($file);
            }
        }

        if (is_file($file = $path('routes/web.php'))) {
            Route::middleware(['web', "plugin:{$this->name()}"])
                ->prefix('{context}')
                ->name("plugins.{$this->name()}.")
                ->group($file);
        }
    }
}
