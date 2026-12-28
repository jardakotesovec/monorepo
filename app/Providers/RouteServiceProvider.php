<?php

namespace App\Providers;

use App\ImportExport\Tools;
use App\Models\Announcement;
use App\Models\AnnouncementType;
use App\Models\Highlight;
use App\Models\Journal;
use App\Models\NavigationMenu;
use App\Models\NavigationMenuItem;
use App\Models\Site;
use App\Models\User;
use App\Models\UserGroupMembership;
use App\Plugins\PluginManager;
use App\Queries\OwnReviews;
use App\Reports\Reports;
use App\Routing\JournalDirectory;
use App\Routing\UrlGenerator;
use App\Support\CurrentJournal;
use App\Support\SharedCache;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class RouteServiceProvider extends ServiceProvider
{
    /** The parts of addresses that are ids. Anything else in their place is not found. */
    private const array IDS = [
        'accessToken', 'announcement', 'announcementType', 'authorResponse', 'category', 'citation', 'comment', 'completedPayment', 'contributor', 'contributorRole', 'dataCitation', 'doiItem', 'element', 'email', 'event',
        'failedJob', 'file', 'funder', 'galley', 'genre', 'highlight', 'identifiedItem', 'institution', 'invitation', 'issue', 'libraryFile',
        'membership', 'navigationMenu', 'navigationMenuItem', 'note', 'notification', 'openPayment', 'ownReview', 'publication', 'report', 'reviewAssignment', 'reviewerRecommendation', 'reviewerSuggestion', 'reviewForm', 'reviewRound',
        'revision', 'section', 'stageAssignment', 'submission', 'subscription', 'subscriptionType', 'task', 'taskTemplate', 'toolRun', 'upload', 'user', 'userComment', 'userGroup',
    ];

    private const array OF_JOURNAL_OR_SITE = [
        'announcement' => Announcement::class,
        'announcementType' => AnnouncementType::class,
        'highlight' => Highlight::class,
        'navigationMenu' => NavigationMenu::class,
        'navigationMenuItem' => NavigationMenuItem::class,
    ];

    public function register(): void
    {
        $this->app->scoped(SharedCache::class);
        $this->app->scoped(JournalDirectory::class);

        // The framework's own generator, with addresses of journals.
        $this->app->singleton('url', function (Application $app) {
            $app->instance('routes', $routes = $app['router']->getRoutes());

            return new UrlGenerator(
                $routes,
                $app->rebinding('request', fn (Application $app, $request) => $app['url']->setRequest($request)),
                $app['config']['app.asset_url'],
            )->useJournals(fn () => $app->make(JournalDirectory::class), $app->getLocale(...));
        });
        $this->app->alias('url', UrlGenerator::class);
    }

    public function boot(): void
    {
        $forget = fn () => $this->app->make(JournalDirectory::class)->forget();
        Journal::saved($forget);
        Journal::deleted($forget);

        // No more digits than fit into every id column.
        Route::patterns(array_fill_keys(self::IDS, '[0-9]{1,9}'));
        // Leads on to other addresses, so nothing but the path of a journal or "index".
        Route::pattern('journalOrSite', '[A-Za-z0-9_-]+');
        // What comes after it in the address can be from a plugin, which is on or off in this journal.
        Route::bind('journal', fn (string $path) => tap(
            Journal::query()->where('path', $path)->firstOrFail(),
            $this->app->make(CurrentJournal::class)->set(...),
        ));

        // What journals and the site have alike.
        Route::bind('site', fn () => Site::current());
        foreach (self::OF_JOURNAL_OR_SITE as $name => $class) {
            Route::bind($name, fn (string $id, RoutingRoute $route) => $class::query()
                ->ofOwner($route->parameter('journal') ?? $route->parameter('site'))
                ->findOrFail($id));
        }

        // Within a journal a user is somebody with a role in it, and their roles are those in this journal.
        Route::bind('user', fn (string $id, RoutingRoute $route) => User::query()
            ->when($route->parameter('journal'), fn (Builder $query, Journal $journal) => $query->ofJournal($journal))
            ->findOrFail($id));
        Route::bind('membership', fn (string $id, RoutingRoute $route) => UserGroupMembership::query()
            ->whereBelongsTo($route->parameter('user'), 'user')
            ->whereHas('userGroup', fn (Builder $groups) => $groups->whereBelongsTo($route->parameter('journal'), 'journal'))
            ->findOrFail($id));

        Route::bind('plugin', fn (string $name) => $this->app->make(PluginManager::class)->find($name) ?? abort(404));

        // A tool for import and export that is switched on in the journal.
        Route::bind('tool', fn (string $name) => $this->app->make(Tools::class)->find($name) ?? abort(404));

        // A report that is switched on in the journal. "report" is one about a comment.
        Route::bind('statisticsReport', fn (string $name) => $this->app->make(Reports::class)->find($name) ?? abort(404));

        // A review of the signed-in user in the journal, as long as it was not cancelled.
        Route::bind('ownReview', fn (string $id, RoutingRoute $route) => new OwnReviews(request()->user(), $route->parameter('journal'))->find((int) $id) ?? abort(404));
    }
}
