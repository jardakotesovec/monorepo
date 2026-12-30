<?php

namespace UsersXml\Import;

use Pkp\Core\ImportExport\Xml\Element;
use Pkp\Core\Models\Site;

/** What the file says about a password. */
final readonly class Password
{
    /** More rounds would keep the server busy whenever somebody tries to sign in. */
    private const int MAX_ROUNDS = 14;

    /**
     * @param  string|null  $plain  to be encrypted here
     * @param  string|null  $hash  as another installation encrypted it
     */
    private function __construct(public ?string $plain, public ?string $hash, public bool $isValid = true) {}

    /** @param Element|null $element `password` */
    public static function of(?Element $element): self
    {
        $value = $element?->child('value')->text ?? '';

        if (trim($value) === '') {
            return new self(null, null);
        }

        if ($element->attribute('encryption') === null) {
            // More than 72 bytes would be cut without a word.
            $fits = mb_strlen($value) >= Site::current()->min_password_length && strlen($value) <= 72;

            return new self($fits ? $value : null, null, isValid: $fits);
        }

        return new self(null, self::isUsable($value = trim($value)) ? $value : null);
    }

    /**
     * Whether people can sign in with it. The name of the encryption says
     * nothing, as older versions wrote what was in their configuration.
     */
    private static function isUsable(string $hash): bool
    {
        $info = password_get_info($hash);

        return $info['algoName'] === 'bcrypt'
            ? $info['options']['cost'] <= self::MAX_ROUNDS
            : preg_match('/^(?:[0-9a-f]{32}|[0-9a-f]{40})$/D', $hash) === 1;
    }
}
