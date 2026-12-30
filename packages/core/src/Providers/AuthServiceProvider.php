<?php

namespace Pkp\Core\Providers;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery as BasePreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession as BaseStartSession;
use Illuminate\Session\SessionManager;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful as BaseEnsureFrontendRequestsAreStateful;
use Laravel\Sanctum\Sanctum;
use Pkp\Core\Auth\Audit;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Auth\LegacyApiToken;
use Pkp\Core\Auth\RefusedPasswords;
use Pkp\Core\Auth\SessionHandler;
use Pkp\Core\Auth\UserProvider;
use Pkp\Core\Http\Middleware\EnsureFrontendRequestsAreStateful;
use Pkp\Core\Http\Middleware\PreventRequestForgery;
use Pkp\Core\Http\Middleware\StartSession;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;

final class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(LegacyApiToken::class, fn () => new LegacyApiToken(config('pkp.legacy_secret')));
        $this->app->singleton(BaseStartSession::class, fn (Application $app) => new StartSession(
            $app->make(SessionManager::class),
            fn () => $app->make(CacheFactory::class),
        ));
        $this->app->bind(BasePreventRequestForgery::class, PreventRequestForgery::class);
        $this->app->bind(BaseEnsureFrontendRequestsAreStateful::class, EnsureFrontendRequestsAreStateful::class);
    }

    public function boot(): void
    {
        Session::extend('database', fn (Application $app) => new SessionHandler(
            $app['db']->connection(config('session.connection')), config('session.table'), config('session.lifetime'), $app,
        ));

        Auth::provider('pkp', fn (Application $app) => new UserProvider($app['hash'], User::class));

        Auth::viaRequest('legacy-token', function (Request $request): ?User {
            if (! $token = $request->bearerToken()) {
                return null;
            }

            // Sanctum has been asked before, so nobody knows this token if it is not one of these either.
            $user = $this->app->make(LegacyApiToken::class)->user($token);

            if ($user === null) {
                $this->app->make(Audit::class)->record(AuditEvent::ApiTokenRefused);
            }

            return $user;
        });

        Sanctum::authenticateAccessTokensUsing(
            fn ($token, bool $isValid) => $isValid && $token->tokenable instanceof User && ! $token->tokenable->disabled,
        );

        $this->app->extend(UncompromisedVerifier::class, fn (UncompromisedVerifier $service) => config('pkp.refused_passwords')
            ? new RefusedPasswords(config('pkp.refused_passwords'))
            : $service);

        // The one rule for passwords: set by the site, used wherever one is chosen.
        Password::defaults(function () {
            $site = Site::current();
            $rule = Password::min($site->min_password_length)->max(72);

            return $site->password_uncompromised_enabled ? $rule->uncompromised() : $rule;
        });
    }
}
