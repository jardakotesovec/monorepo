<?php

namespace Pkp\Core\Auth;

use Illuminate\Contracts\Validation\UncompromisedVerifier;

/** A file with passwords that nobody may use, one in each line. With it no other service is asked. */
final readonly class RefusedPasswords implements UncompromisedVerifier
{
    public function __construct(private string $path) {}

    /** @param array{value: mixed, threshold: int} $data */
    public function verify($data): bool
    {
        $password = mb_strtolower((string) $data['value']);

        foreach (file($this->path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            if (! str_starts_with($line, '#') && mb_strtolower(trim($line)) === $password) {
                return false;
            }
        }

        return true;
    }
}
