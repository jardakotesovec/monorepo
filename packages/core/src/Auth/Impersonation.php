<?php

namespace Pkp\Core\Auth;

use Illuminate\Contracts\Auth\Factory;
use Illuminate\Contracts\Session\Session;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\User;

/** Working as another user, to help them or to see what they see. */
final readonly class Impersonation
{
    private const string SESSION_KEY = 'impersonator_id';

    public function __construct(private Factory $auth, private Session $session, private PasswordConfirmation $confirmation) {}

    /** The person who is really there, while they work as somebody else. */
    public function impersonator(): ?User
    {
        $id = $this->impersonatorId();

        return $id === null ? null : User::find($id);
    }

    public function impersonatorId(): ?int
    {
        return $this->session->get(self::SESSION_KEY);
    }

    public function start(User $impersonator, User $user): void
    {
        if ($this->session->has(self::SESSION_KEY)) {
            throw new StateConflict('already_impersonating', __('user.logInAs.alreadyActive'));
        }

        $this->auth->guard('web')->login($user);
        $this->session->put(self::SESSION_KEY, $impersonator->id);
        $this->confirmation->setAside();
    }

    /** Somebody else signs in now. */
    public function forget(): void
    {
        $this->session->forget(self::SESSION_KEY);
    }

    public function stop(): ?User
    {
        $impersonator = $this->impersonator();
        $this->session->forget(self::SESSION_KEY);

        if ($impersonator) {
            $this->auth->guard('web')->login($impersonator);
            $this->confirmation->takeBack();
        }

        return $impersonator;
    }
}
