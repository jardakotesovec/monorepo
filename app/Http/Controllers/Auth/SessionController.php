<?php

namespace App\Http\Controllers\Auth;

use App\Auth\AttemptLimiter;
use App\Auth\Audit;
use App\Auth\AuditEvent;
use App\Auth\SignIn;
use App\Auth\StartPage;
use App\Http\Requests\Auth\SignInRequest;
use App\Models\User;
use App\Routing\Page;
use App\Support\CurrentJournal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/** Signing in and out. */
final readonly class SessionController
{
    public function __construct(
        private AttemptLimiter $limiter,
        private Audit $audit,
        private SignIn $signIn,
        private CurrentJournal $journal,
    ) {}

    public function create(Request $request): View|RedirectResponse
    {
        $source = Page::local($request->query('source'));

        return $request->user() === null
            ? view('auth.login', ['source' => $source, 'wanted' => $source ?? $this->intended($request)])
            : redirect()->away($source ?? StartPage::of($request->user(), $this->journal->get()));
    }

    public function store(SignInRequest $request): RedirectResponse
    {
        $user = $this->authenticate($request);

        if ($user->must_change_password) {
            $request->session()->regenerate(destroy: true);
            ExpiredPasswordController::expect($request, $user);

            return redirect()->to(Page::here('password.change'));
        }

        $this->signIn->handle($user, withPassword: true, remember: $request->boolean('remember'));

        return $this->continue($request, $user);
    }

    public function confirmDestroy(Request $request): View|RedirectResponse
    {
        return $request->user() === null
            ? redirect()->to(Page::here('login'))
            : view('auth.sign-out', ['title' => __('user.logOut'), 'message' => __('site.confirmSignOut')]);
    }

    /** The form for the next time knows who it was, but only until it is left. */
    public function destroy(Request $request): RedirectResponse
    {
        $email = $request->user()?->email;
        $this->audit->record(AuditEvent::LoggedOut);
        Auth::guard('web')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->to(Page::here('login'))->with('username', $email);
    }

    /**
     * The user, if the password is right and the account is not disabled. All
     * other cases give the same answer, except to those who know the password.
     */
    private function authenticate(SignInRequest $request): User
    {
        $credentials = ['login' => $request->string('username')->value(), 'password' => $request->string('password')->value()];
        $guard = Auth::guard('web');

        if ($this->limiter->isExceeded(AttemptLimiter::LOGIN, $request, $credentials['login'])) {
            throw $this->refuse(__('user.login.loginError').$this->limiter->advice());
        }

        if (! $guard->validate($credentials)) {
            $this->limiter->count(AttemptLimiter::LOGIN, $request, $credentials['login']);
            // The name could be a password that was typed into the wrong field, so it is left out.
            $this->audit->record(AuditEvent::LoginFailed, ['targetUserId' => $guard->getLastAttempted()?->getAuthIdentifier()]);

            throw $this->refuse(__('user.login.loginError').$this->limiter->advice());
        }

        $this->limiter->clear(AttemptLimiter::LOGIN, $request, $credentials['login']);
        /** @var User $user */
        $user = $guard->getLastAttempted();

        if ($user->disabled) {
            $this->audit->record(AuditEvent::LoginOfDisabledAccount, ['targetUserId' => $user->id]);

            throw $this->refuse(filled($user->disabled_reason)
                ? __('user.login.accountDisabledWithReason', ['reason' => $user->disabled_reason])
                : __('user.login.accountDisabled'));
        }

        $guard->getProvider()->rehashPasswordIfRequired($user, $credentials);

        return $user;
    }

    /** The page that sent a visitor here to sign in, for those who register instead. */
    private function intended(Request $request): ?string
    {
        $address = $request->session()->get('url.intended');
        $site = $request->getSchemeAndHttpHost();

        return is_string($address) && str_starts_with($address, "$site/") ? Page::local(substr($address, strlen($site))) : null;
    }

    private function refuse(string $message): ValidationException
    {
        return ValidationException::withMessages(['username' => $message]);
    }

    private function continue(Request $request, User $user): RedirectResponse
    {
        $target = Page::local($request->input('source'));

        return $target === null
            ? redirect()->intended(StartPage::of($user, $this->journal->get()))
            : redirect()->away($target);
    }
}
