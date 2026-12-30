<?php

namespace Pkp\Core\Http\Controllers\Auth;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Timebox;
use Pkp\Core\Actions\Accounts\ChangePassword;
use Pkp\Core\Auth\AttemptLimiter;
use Pkp\Core\Auth\Audit;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Auth\StartPage;
use Pkp\Core\Events\PasswordResetRequested;
use Pkp\Core\Http\Requests\Auth\LostPasswordRequest;
use Pkp\Core\Http\Requests\Auth\ResetPasswordRequest;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;
use Pkp\Core\Routing\Page;
use Pkp\Core\Support\CurrentContext;
use SensitiveParameter;

use function Illuminate\Support\defer;

/** Choosing a new password with a link that is sent by email. */
final readonly class PasswordResetController
{
    /** In the session for the next page, which says so. */
    private const string SENT = 'password_link_sent';

    public function __construct(private Audit $audit, private CurrentContext $context) {}

    public function request(Request $request): View|RedirectResponse
    {
        return match (true) {
            $request->user() !== null => redirect()->to(StartPage::of($request->user(), $this->context->get())),
            $request->session()->has(self::SENT) => view('auth.message', [
                'title' => __('user.login.resetPassword'),
                'message' => __('user.login.lostPassword.confirmationSent'),
                'links' => [Page::linkToSignIn()],
            ]),
            default => view('auth.lost-password'),
        };
    }

    /** The answer is the same whether there is such an account or not. */
    public function send(LostPasswordRequest $request, AttemptLimiter $limiter): RedirectResponse
    {
        $email = $request->string('email')->value();

        if (! $limiter->isExceeded(AttemptLimiter::PASSWORD_RESET, $request, $email)) {
            $limiter->count(AttemptLimiter::PASSWORD_RESET, $request, $email);

            // After the answer was sent, so that the time it takes does not tell either.
            defer(fn () => $this->sendLink($email));
        }

        return redirect()->to(Page::here('password.request'))->with(self::SENT, true);
    }

    public function edit(Request $request): View|RedirectResponse
    {
        if ($request->user() !== null) {
            return redirect()->to(StartPage::of($request->user(), $this->context->get()));
        }

        // By its name: the address of a context has the context as the first parameter, that of the site has none.
        $token = $request->route('token');
        $email = is_string($email = $request->query('email')) ? $email : '';

        // Links that were sent before version 4 have a name and a hash instead, and so are never valid.
        return $this->isValid($email, $token)
            ? view('auth.reset-password', ['token' => $token, 'email' => $email])
            : view('auth.message', [
                'title' => __('user.login.resetPassword'),
                'message' => __('user.login.lostPassword.invalidHash'),
                'links' => [['url' => Page::here('password.request'), 'text' => __('user.login.resetPassword')]],
            ]);
    }

    public function update(ResetPasswordRequest $request, ChangePassword $changePassword): RedirectResponse
    {
        $isChanged = false;

        Password::reset(
            $request->safe(['email', 'password', 'token']),
            function (User $user, #[SensitiveParameter] string $password) use ($changePassword, &$isChanged) {
                if ($user->disabled) {
                    return;
                }

                $changePassword->handle($user, $password);
                $isChanged = true;
                // The link came to this address.
                $user->hasVerifiedEmail() || $user->markEmailAsVerified();
                $this->audit->record(AuditEvent::PasswordReset, ['targetUserId' => $user->id]);
            },
        );

        if (! $isChanged) {
            $this->audit->record(AuditEvent::PasswordResetFailed);

            return redirect()->to(Page::here('password.request'))
                ->withErrors(['email' => __('user.login.lostPassword.invalidHash')]);
        }

        return redirect()->to(Page::here('login'))->with('status', __('user.login.resetPassword.passwordUpdated'));
    }

    /** Takes the same time whether there is such an account or not. */
    private function isValid(string $email, #[SensitiveParameter] string $token): bool
    {
        return new Timebox()->call(function () use ($email, $token) {
            $user = Password::getUser(['email' => $email]);

            return $user !== null && Password::tokenExists($user, $token);
        }, 200_000);
    }

    private function sendLink(string $email): void
    {
        Password::sendResetLink(['email' => $email], function (User $user, #[SensitiveParameter] string $token) {
            $this->audit->record(AuditEvent::PasswordResetRequested, ['targetUserId' => $user->id]);

            if (! $user->disabled) {
                PasswordResetRequested::dispatch($user, $this->contextToWrite($user), $token);
            }
        });
    }

    /**
     * The managers of a context can change the text of its email, and so could
     * get at the link. Accounts that are not theirs alone get the text of the site.
     */
    private function contextToWrite(User $user): ?Context
    {
        $context = $this->context->get();
        $worksElsewhere = $context !== null && $user->memberships()->notEnded()
            ->whereDoesntHave('userGroup', fn (Builder $groups) => $groups->whereBelongsTo($context, 'context'))
            ->exists();

        return $worksElsewhere ? null : $context;
    }
}
