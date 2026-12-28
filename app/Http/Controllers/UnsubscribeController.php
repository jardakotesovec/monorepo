<?php

namespace App\Http\Controllers;

use App\Auth\LegacyApiToken;
use App\Models\Journal;
use App\Models\User;
use App\Models\UserNotification;
use App\Notifications\NotificationKind;
use App\Notifications\NotificationPreferences;
use App\Notifications\NotificationTypes;
use App\Notifications\UnsubscribeLink;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Turning off emails with the link in their footer. */
final readonly class UnsubscribeController
{
    public function __construct(private NotificationPreferences $preferences, private NotificationTypes $types) {}

    public function show(Request $request, Journal $journal): View
    {
        [$user, $type] = $this->read($request, $journal);
        $deliveries = $this->preferences->of($user, $journal);

        return $this->page('form', $journal, $user, [
            'selected' => $type,
            'types' => collect($this->types->optionalIn($journal))
                ->filter(fn (NotificationKind $other) => $other === $type || ($deliveries[$other->value] ?? null)?->hasEmail()),
        ]);
    }

    /**
     * Turns off the chosen types. A mail program sends "List-Unsubscribe=One-Click"
     * instead (RFC 8058); then it is the type of the email.
     */
    public function store(Request $request, Journal $journal): View
    {
        [$user, $type] = $this->read($request, $journal);
        $chosen = $request->has('List-Unsubscribe') ? [$type->value] : $request->validate([
            'types' => ['required', 'array'],
            'types.*' => ['integer', Rule::in(array_column($this->types->optionalIn($journal), 'value'))],
        ])['types'];

        foreach ($chosen as $value) {
            $this->preferences->stopEmails($user, $journal, $this->types->find((int) $value));
        }

        return $this->page('unsubscribed', $journal, $user);
    }

    /** Links in emails of versions before 4 name a notification. */
    public function legacy(Request $request, Journal $journal, LegacyApiToken $token): RedirectResponse
    {
        $notification = UserNotification::query()->with('user')
            ->where('context_id', $journal->id)
            ->findOrFail($request->integer('id'));

        abort_unless(
            $notification->user && $notification->type?->category()
                && $token->content($request->string('validate')) === "unsubscribe-$journal->id-$notification->user_id-$notification->id",
            404,
        );

        return redirect()->to(UnsubscribeLink::to($notification->user, $notification->type, $journal));
    }

    /** @return array{User, NotificationKind} */
    private function read(Request $request, Journal $journal): array
    {
        return (is_string($token = $request->query('token')) ? UnsubscribeLink::read($token, $journal) : null) ?? abort(404);
    }

    /** @param array<string, mixed> $data */
    private function page(string $name, Journal $journal, User $user, array $data = []): View
    {
        return view("notifications.$name", [
            'journalName' => (string) $journal->name,
            'email' => $user->email,
            'profileUrl' => url("$journal->path/user/profile"),
            ...$data,
        ]);
    }
}
