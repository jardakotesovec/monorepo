<?php

namespace Pkp\Core\Providers;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Pkp\Core\Context\SettingsGroup;
use Pkp\Core\ImportExport\Tools;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\AnnouncementType;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Highlight;
use Pkp\Core\Models\NavigationMenu;
use Pkp\Core\Models\NavigationMenuItem;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroupMembership;
use Pkp\Core\Package;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Queries\OwnReviews;
use Pkp\Core\Routing\ContextDirectory;
use Pkp\Core\Routing\UrlGenerator;
use Pkp\Core\Support\CurrentContext;
use Pkp\Core\Support\SharedCache;

final class RouteServiceProvider extends ServiceProvider
{
    /** An id in an address. Anything else in its place is not found. No more digits than fit into every id column. */
    public const string ID = '[0-9]{1,9}';

    /** The parts of addresses that are ids. Those of an application are in its own provider. */
    private const array IDS = [
        'accessToken', 'announcement', 'announcementType', 'authorResponse', 'category', 'citation', 'comment', 'contributor', 'contributorRole', 'dataCitation', 'doiItem', 'element', 'email', 'event',
        'failedJob', 'file', 'funder', 'genre', 'highlight', 'identifiedItem', 'institution', 'invitation', 'libraryFile',
        'membership', 'navigationMenu', 'navigationMenuItem', 'note', 'notification', 'ownReview', 'publication', 'report', 'reviewAssignment', 'reviewerRecommendation', 'reviewerSuggestion', 'reviewForm', 'reviewRound',
        'revision', 'section', 'stageAssignment', 'submission', 'task', 'taskTemplate', 'toolRun', 'upload', 'user', 'userComment', 'userGroup',
    ];

    private const array OF_CONTEXT_OR_SITE = [
        'announcement' => Announcement::class,
        'announcementType' => AnnouncementType::class,
        'highlight' => Highlight::class,
        'navigationMenu' => NavigationMenu::class,
        'navigationMenuItem' => NavigationMenuItem::class,
    ];

    public function register(): void
    {
        $this->app->scoped(SharedCache::class);
        $this->app->scoped(ContextDirectory::class);

        // The framework's own generator, with addresses of contexts.
        $this->app->singleton('url', function (Application $app) {
            $app->instance('routes', $routes = $app['router']->getRoutes());

            return new UrlGenerator(
                $routes,
                $app->rebinding('request', fn (Application $app, $request) => $app['url']->setRequest($request)),
                $app['config']['app.asset_url'],
            )->useContexts(fn () => $app->make(ContextDirectory::class), $app->getLocale(...));
        });
        $this->app->alias('url', UrlGenerator::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(Package::path('routes/install.php'));

        $forget = fn () => $this->app->make(ContextDirectory::class)->forget();
        Context::saved($forget);
        Context::deleted($forget);

        Route::patterns(array_fill_keys(self::IDS, self::ID));
        // Leads on to other addresses, so nothing but the path of a context or "index".
        Route::pattern('contextOrSite', '[A-Za-z0-9_-]+');
        // What comes after it in the address can be from a plugin, which is on or off in this context.
        Route::bind('context', fn (string $path) => tap(
            Context::query()->where('path', $path)->firstOrFail(),
            $this->app->make(CurrentContext::class)->set(...),
        ));

        // What contexts and the site have alike.
        Route::bind('site', fn () => Site::current());
        foreach (self::OF_CONTEXT_OR_SITE as $name => $class) {
            Route::bind($name, fn (string $id, RoutingRoute $route) => $class::query()
                ->ofOwner($route->parameter('context') ?? $route->parameter('site'))
                ->findOrFail($id));
        }

        // Within a context a user is somebody with a role in it, and their roles are those in this context.
        Route::bind('user', fn (string $id, RoutingRoute $route) => User::query()
            ->when($route->parameter('context'), fn (Builder $query, Context $context) => $query->ofContext($context))
            ->findOrFail($id));
        Route::bind('membership', fn (string $id, RoutingRoute $route) => UserGroupMembership::query()
            ->whereBelongsTo($route->parameter('user'), 'user')
            ->whereHas('userGroup', fn (Builder $groups) => $groups->whereBelongsTo($route->parameter('context'), 'context'))
            ->findOrFail($id));

        Route::bind('plugin', fn (string $name) => $this->app->make(PluginManager::class)->find($name) ?? abort(404));

        // A part of the settings, `settings/masthead`.
        Route::bind('group', fn (string $name) => SettingsGroup::all()[$name] ?? abort(404));

        // A tool for import and export that is switched on in the context.
        Route::bind('tool', fn (string $name) => $this->app->make(Tools::class)->find($name) ?? abort(404));

        // A review of the signed-in user in the context, as long as it was not cancelled.
        Route::bind('ownReview', fn (string $id, RoutingRoute $route) => new OwnReviews(request()->user(), $route->parameter('context'))->find((int) $id) ?? abort(404));
    }
}
