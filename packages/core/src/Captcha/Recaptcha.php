<?php

namespace Pkp\Core\Captcha;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Request;
use SensitiveParameter;

/** Google reCAPTCHA v2. */
final readonly class Recaptcha implements Captcha
{
    // Works in countries that block google.com too.
    private const string URL = 'https://www.recaptcha.net/recaptcha/api/siteverify';

    public function __construct(
        private Factory $http,
        private string $siteKey,
        #[SensitiveParameter] private string $secretKey,
        private bool $checkHost,
    ) {}

    public function field(): string
    {
        return 'g-recaptcha-response';
    }

    public function widget(): View
    {
        return view('auth.captcha.recaptcha', ['siteKey' => $this->siteKey]);
    }

    public function isSolved(string $answer, Request $request): bool
    {
        try {
            $result = $this->http->asForm()->timeout(10)->post(self::URL, [
                'secret' => $this->secretKey,
                'response' => $answer,
                'remoteip' => $request->ip(),
            ]);
        } catch (ConnectionException $exception) {
            report($exception);

            return false;
        }

        return $result->json('success') === true
            && (! $this->checkHost || $result->json('hostname') === $request->getHost());
    }
}
