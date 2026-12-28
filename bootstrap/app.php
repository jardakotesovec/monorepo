<?php

use App\Exceptions\ErrorPage;
use App\Http\Api\ProblemDetails;
use App\Http\Middleware\AdmitReaders;
use App\Http\Middleware\AuthenticateSession;
use App\Http\Middleware\EnsurePluginIsActive;
use App\Http\Middleware\LimitRequests;
use App\Http\Middleware\PreferCustomPage;
use App\Http\Middleware\RequireContent;
use App\Http\Middleware\RequireHttps;
use App\Http\Middleware\ResolveJournal;
use App\Http\Middleware\RewriteUrl;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\UseTheme;
use App\Support\TrustedHosts;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v2',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // After the middleware for proxies, which finds out the host that was asked for.
        $middleware->append([RequireHttps::class, RewriteUrl::class]);
        $middleware->trustHosts(at: TrustedHosts::patterns(...), subdomains: false);
        $middleware->statefulApi();
        $middleware->encryptCookies(except: [SetLocale::COOKIE]);
        $middleware->alias([
            'plugin' => EnsurePluginIsActive::class,
            'readers' => AdmitReaders::class,
            'content' => RequireContent::class,
            'custom' => PreferCustomPage::class,
            'throttle' => LimitRequests::class,
        ]);

        // Say on a route that it needs no permission: everybody, or everybody for their own things.
        $middleware->group('public', []);
        $middleware->group('own', []);

        // Before anything asks who is there.
        $middleware->web(append: [AuthenticateSession::class]);
        $middleware->prependToPriorityList(AuthenticatesRequests::class, AuthenticateSession::class);
        $middleware->redirectGuestsTo(fn (Request $request) => ($journal = $request->route('journal')) === null
            ? route('site.login')
            : route('journal.login', $journal));

        // Mail programs send this without having opened a page. The token in the address is the proof.
        $middleware->preventRequestForgery(except: ['*/unsubscribe']);

        // The journal has to be known before anything asks for permissions or plugins.
        $middleware->web(append: [ResolveJournal::class, SetLocale::class, UseTheme::class]);
        $middleware->api(append: [ResolveJournal::class, SetLocale::class]);
        $middleware->appendToPriorityList(SubstituteBindings::class, ResolveJournal::class);
        $middleware->appendToPriorityList(ResolveJournal::class, SetLocale::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => ProblemDetails::isFor($request) || $request->expectsJson(),
        );
        $exceptions->render(
            fn (Throwable $exception, Request $request) => ProblemDetails::isFor($request)
                ? ProblemDetails::from($exception)
                : ErrorPage::render($exception, $request),
        );
    })->create();
