<?php

namespace Pkp\Core\Auth;

use Pkp\Core\Models\User;

/**
 * The API keys that users created before version 4: a signed JSON web token
 * around a key in the user's settings. New ones are Sanctum tokens.
 */
final readonly class LegacyApiToken
{
    public function __construct(private ?string $secret) {}

    public function user(string $token): ?User
    {
        $key = $this->content($token);

        return $key === null ? null : User::query()
            ->whereField('api_key', $key)
            ->whereField('api_key_enabled', true)
            ->where('disabled', 0)
            ->first();
    }

    /** The text inside the token, if the signature is right. Links in old emails have such tokens as well. */
    public function content(string $token): ?string
    {
        $parts = explode('.', $token);

        if ($this->secret === null || $this->secret === '' || count($parts) !== 3) {
            return null;
        }

        [$header, $payload, $signature] = $parts;
        $expected = hash_hmac('sha256', "$header.$payload", $this->secret, true);

        if (! hash_equals($expected, $this->decode($signature)) || ($this->json($header)['alg'] ?? null) !== 'HS256') {
            return null;
        }

        // The payload is a list with the key as its only entry. Some keys were encoded twice.
        $key = $this->json($payload)[0] ?? null;

        return is_string($key) ? trim($key, '"') : null;
    }

    /** @return array<array-key, mixed> */
    private function json(string $part): array
    {
        $value = json_decode($this->decode($part), true);

        return is_array($value) ? $value : [];
    }

    private function decode(string $part): string
    {
        return (string) base64_decode(strtr($part, '-_', '+/'));
    }
}
