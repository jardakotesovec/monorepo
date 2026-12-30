<?php

namespace Pkp\Core\Captcha;

use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;

/** Which forms have a captcha, and which one. Set in config/pkp.php. */
final readonly class Captchas
{
    public const string LOGIN = 'login';

    public const string REGISTER = 'register';

    public const string LOST_PASSWORD = 'lost_password';

    public function __construct(private Container $app) {}

    public function for(string $form): ?Captcha
    {
        $config = config('pkp.captcha');

        if (! ($config['forms'][$form] ?? false)) {
            return null;
        }

        return match ($config['driver']) {
            'recaptcha' => $this->app->make(Recaptcha::class, [
                'siteKey' => (string) $config['recaptcha']['site_key'],
                'secretKey' => (string) $config['recaptcha']['secret_key'],
                'checkHost' => (bool) $config['recaptcha']['check_host'],
            ]),
            'altcha' => $this->app->make(Altcha::class, [
                'key' => (string) $config['altcha']['key'],
                'difficulty' => (int) $config['altcha']['difficulty'],
            ]),
            default => null,
        };
    }

    /**
     * Validation rules for the request class of the form.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(string $form, Request $request): array
    {
        if (! $captcha = $this->for($form)) {
            return [];
        }

        return [$captcha->field() => [new IsSolved($captcha, $request)]];
    }
}
