<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Accounts\ChangePassword;
use App\Auth\AttemptLimiter;
use App\Auth\Audit;
use App\Auth\AuditEvent;
use App\Auth\StartPage;
use App\Events\PasswordResetRequested;
use App\Http\Requests\Auth\LostPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\Journal;
use App\Models\User;
use App\Routing\Page;
use App\Support\CurrentJournal;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Timebox;
use SensitiveParameter;

use function Illuminate\Support\defer;

/** Choosing a new password with a link that is sent by email. */
final readonly class PasswordResetController
{
    /** In the session for the next page, which says so. */
    private const string SENT = 'password_link_sent';

    public function __construct(private Audit $audit, private CurrentJournal $journal) {}

    public function request(Request $request): View|RedirectResponse
    {
        return match (true) {
            $request->user() !== null => redirect()->to(StartPage::of($request->user(), $this->journal->get())),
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
            return redirect()->to(StartPage::of($request->user(), $this->journal->get()));
        }

        // By its name: the address of a journal has the journal as the first parameter, that of the site has none.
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
                PasswordResetRequested::dispatch($user, $this->journalToWrite($user), $token);
            }
        });
    }

    /**
     * The managers of a journal can change the text of its email, and so could
     * get at the link. Accounts that are not theirs alone get the text of the site.
     */
    private function journalToWrite(User $user): ?Journal
    {
        $journal = $this->journal->get();
        $worksElsewhere = $journal !== null && $user->memberships()->notEnded()
            ->whereDoesntHave('userGroup', fn (Builder $groups) => $groups->whereBelongsTo($journal, 'journal'))
            ->exists();

        return $worksElsewhere ? null : $journal;
    }
}
