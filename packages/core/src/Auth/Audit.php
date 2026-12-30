<?php

namespace Pkp\Core\Auth;

use Illuminate\Contracts\Auth\Factory;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Log\LogManager;
use Pkp\Core\Models\User;
use Pkp\Core\Support\CurrentContext;

/**
 * Writes down what matters for the security of the installation, in a log of its
 * own (`LOG_AUDIT`, `LOG_AUDIT_DAYS`): who did what, when and from where.
 *
 *     $audit->record(AuditEvent::RoleRemoved, ['targetUserId' => $user->id, 'userGroupId' => $group->id]);
 *
 * Give ids and names of settings as details, never passwords, keys or links with
 * a token, and never the values of settings.
 */
final readonly class Audit
{
    public function __construct(
        private Application $app,
        private LogManager $log,
        private Factory $auth,
        private Impersonation $impersonation,
        private CurrentContext $context,
    ) {}

    /**
     * @param  array<string, mixed>  $details  what the event is about
     * @param  User|null  $actor  only needed if it is not the signed-in user, e.g. right after signing out
     */
    public function record(AuditEvent $event, array $details = [], ?User $actor = null): void
    {
        $this->log->channel('audit')->log($event->level(), $event->message(), [
            'event' => $event->value,
            'status' => $event->outcome(),
            ...$this->who($actor),
            'journalId' => $this->context->id(),
            ...$this->where(),
            ...$details,
        ]);
    }

    /** @return array<string, int|null> */
    private function who(?User $actor): array
    {
        $userId = $actor->id ?? $this->auth->guard()->id();
        $impersonatorId = $this->impersonation->impersonatorId();

        return $impersonatorId === null || $impersonatorId === $userId
            ? ['userId' => $userId]
            : ['userId' => $impersonatorId, 'impersonatedUserId' => $userId];
    }

    /** @return array<string, string|null> */
    private function where(): array
    {
        if ($this->app->runningInConsole() && ! $this->app->runningUnitTests()) {
            return ['runtime' => 'console'];
        }

        $request = $this->app->make(Request::class);

        // Without the query string, which can hold a token.
        return ['ip' => $request->ip(), 'userAgent' => $request->userAgent(), 'url' => $request->url()];
    }
}
