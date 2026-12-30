<?php

namespace Pkp\Core\Notifications;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;

/**
 * The link in the footer of an email that turns off emails of its type, without
 * signing in. Put it in the header List-Unsubscribe as well:
 *
 *     $url = UnsubscribeLink::to($user, NotificationType::NewAnnouncement, $context);
 *     new Headers(text: UnsubscribeLink::headers($url))
 *
 * The proof is in the parameter and not in a signature of the address, because
 * the address changes with the language of the reader.
 */
final class UnsubscribeLink
{
    public static function to(User $user, NotificationKind $type, Context $context): string
    {
        return route('notifications.unsubscribe', [
            'context' => $context,
            'token' => Crypt::encryptString("unsubscribe|$context->id|$user->id|$type->value"),
        ]);
    }

    /** @return array<string, string> lets mail programs show a button of their own (RFC 8058) */
    public static function headers(string $url): array
    {
        return ['List-Unsubscribe' => "<$url>", 'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click'];
    }

    /** @return array{User, NotificationKind}|null null if the token is wrong or of another context */
    public static function read(?string $token, Context $context): ?array
    {
        try {
            [$purpose, $contextId, $userId, $typeId] = [...explode('|', Crypt::decryptString($token ?? '')), '', '', ''];
        } catch (DecryptException) {
            return null;
        }

        $user = $purpose === 'unsubscribe' && (int) $contextId === $context->id ? User::find((int) $userId) : null;
        $type = app(NotificationTypes::class)->find((int) $typeId);

        return $user && $type?->category() ? [$user, $type] : null;
    }
}
