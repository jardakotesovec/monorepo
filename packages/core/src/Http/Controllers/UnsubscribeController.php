<?php

namespace Pkp\Core\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Pkp\Core\Auth\LegacyApiToken;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserNotification;
use Pkp\Core\Notifications\NotificationKind;
use Pkp\Core\Notifications\NotificationPreferences;
use Pkp\Core\Notifications\NotificationTypes;
use Pkp\Core\Notifications\UnsubscribeLink;

/** Turning off emails with the link in their footer. */
final readonly class UnsubscribeController
{
    public function __construct(private NotificationPreferences $preferences, private NotificationTypes $types) {}

    public function show(Request $request, Context $context): View
    {
        [$user, $type] = $this->read($request, $context);
        $deliveries = $this->preferences->of($user, $context);

        return $this->page('form', $context, $user, [
            'selected' => $type,
            'types' => collect($this->types->optionalIn($context))
                ->filter(fn (NotificationKind $other) => $other === $type || ($deliveries[$other->value] ?? null)?->hasEmail()),
        ]);
    }

    /**
     * Turns off the chosen types. A mail program sends "List-Unsubscribe=One-Click"
     * instead (RFC 8058); then it is the type of the email.
     */
    public function store(Request $request, Context $context): View
    {
        [$user, $type] = $this->read($request, $context);
        $chosen = $request->has('List-Unsubscribe') ? [$type->value] : $request->validate([
            'types' => ['required', 'array'],
            'types.*' => ['integer', Rule::in(array_column($this->types->optionalIn($context), 'value'))],
        ])['types'];

        foreach ($chosen as $value) {
            $this->preferences->stopEmails($user, $context, $this->types->find((int) $value));
        }

        return $this->page('unsubscribed', $context, $user);
    }

    /** Links in emails of versions before 4 name a notification. */
    public function legacy(Request $request, Context $context, LegacyApiToken $token): RedirectResponse
    {
        $notification = UserNotification::query()->with('user')
            ->where('context_id', $context->id)
            ->findOrFail($request->integer('id'));

        abort_unless(
            $notification->user && $notification->type?->category()
                && $token->content($request->string('validate')) === "unsubscribe-$context->id-$notification->user_id-$notification->id",
            404,
        );

        return redirect()->to(UnsubscribeLink::to($notification->user, $notification->type, $context));
    }

    /** @return array{User, NotificationKind} */
    private function read(Request $request, Context $context): array
    {
        return (is_string($token = $request->query('token')) ? UnsubscribeLink::read($token, $context) : null) ?? abort(404);
    }

    /** @param array<string, mixed> $data */
    private function page(string $name, Context $context, User $user, array $data = []): View
    {
        return view("notifications.$name", [
            'journalName' => (string) $context->name,
            'email' => $user->email,
            'profileUrl' => url("$context->path/user/profile"),
            ...$data,
        ]);
    }
}
