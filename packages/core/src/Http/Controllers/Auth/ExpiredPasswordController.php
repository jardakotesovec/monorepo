<?php

namespace Pkp\Core\Http\Controllers\Auth;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pkp\Core\Actions\Accounts\ChangePassword;
use Pkp\Core\Auth\Audit;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Auth\SignIn;
use Pkp\Core\Auth\StartPage;
use Pkp\Core\Http\Requests\Auth\ReplacePasswordRequest;
use Pkp\Core\Models\User;
use Pkp\Core\Routing\Page;
use Pkp\Core\Support\CurrentContext;

/** Somebody signs in with a password that was meant for once, and has to choose their own. */
final readonly class ExpiredPasswordController
{
    private const string SESSION_KEY = 'expired_password';

    private const int MINUTES = 15;

    /** They have just shown that they know the present password, so it is not asked for again. */
    public static function expect(Request $request, User $user): void
    {
        $request->session()->put(self::SESSION_KEY, [
            'user' => $user->id,
            'until' => now()->addMinutes(self::MINUTES)->getTimestamp(),
            'remember' => $request->boolean('remember'),
            'source' => Page::local($request->input('source')),
        ]);
    }

    public function edit(Request $request): View|RedirectResponse
    {
        return $this->user($request) === null
            ? redirect()->to(Page::here('login'))
            : view('auth.change-password');
    }

    public function update(ReplacePasswordRequest $request, ChangePassword $changePassword, SignIn $signIn, Audit $audit, CurrentContext $context): RedirectResponse
    {
        if (! $user = $this->user($request)) {
            return redirect()->to(Page::here('login'));
        }

        $request->ensureNewPasswordDiffers($user);
        $changePassword->handle($user, $request->string('password')->value());

        $state = $request->session()->pull(self::SESSION_KEY);
        $signIn->handle($user, withPassword: true, remember: $state['remember']);
        $audit->record(AuditEvent::PasswordChanged);

        return redirect()->away($state['source'] ?? StartPage::of($user, $context->get()));
    }

    private function user(Request $request): ?User
    {
        $state = $request->session()->get(self::SESSION_KEY);

        return $state === null || $state['until'] < now()->getTimestamp()
            ? null
            : User::query()->where('disabled', 0)->where('must_change_password', 1)->find($state['user']);
    }
}
