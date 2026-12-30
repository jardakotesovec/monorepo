<?php

namespace Pkp\Core\Captcha;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use SensitiveParameter;

/**
 * ALTCHA: the browser has to find a number, which costs it a few seconds of
 * work. Nothing is sent to another service. See https://altcha.org/docs
 */
final readonly class Altcha implements Captcha
{
    private const int VALID_MINUTES = 60;

    public function __construct(
        private Repository $cache,
        #[SensitiveParameter] private string $key,
        private int $difficulty,
    ) {}

    public function field(): string
    {
        return 'altcha';
    }

    public function widget(): View
    {
        return view('auth.captcha.altcha', ['challenge' => $this->challenge()]);
    }

    /** @return array{algorithm: string, challenge: string, maxnumber: int, salt: string, signature: string} */
    public function challenge(): array
    {
        $salt = Str::random(24).'?expires='.now()->addMinutes(self::VALID_MINUTES)->getTimestamp();
        $challenge = hash('sha256', $salt.random_int(0, $this->difficulty));

        return [
            'algorithm' => 'SHA-256',
            'challenge' => $challenge,
            'maxnumber' => $this->difficulty,
            'salt' => $salt,
            'signature' => $this->sign($challenge),
        ];
    }

    public function isSolved(string $answer, Request $request): bool
    {
        $solution = json_decode((string) base64_decode($answer, true), true);

        if (! is_array($solution)
            || ! is_int($solution['number'] ?? null)
            || ! is_string($salt = $solution['salt'] ?? null)
            || ! is_string($signature = $solution['signature'] ?? null)) {
            return false;
        }

        parse_str((string) parse_url($salt, PHP_URL_QUERY), $parameters);

        return (int) ($parameters['expires'] ?? 0) > now()->getTimestamp()
            && hash_equals($this->sign(hash('sha256', $salt.$solution['number'])), $signature)
            // A solution is good for one form.
            && $this->cache->add("altcha:$signature", true, now()->addMinutes(self::VALID_MINUTES));
    }

    private function sign(string $challenge): string
    {
        return hash_hmac('sha256', $challenge, $this->key);
    }
}
