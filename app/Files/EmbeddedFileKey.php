<?php

namespace App\Files;

use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Request;

/**
 * Opens a picture or style of a full text that not everybody can read.
 *
 * The full text runs in a sandbox, where the browser does not say who the
 * reader is. So the reader gets addresses that work for a while.
 */
final readonly class EmbeddedFileKey
{
    private const int HOURS = 12;

    public function __construct(#[Config('app.key')] private string $secret) {}

    public function sign(string $url, int $galleyId, int $fileId): string
    {
        // The same address for a while, so that browsers can keep the file.
        $until = now()->addHours(self::HOURS)->endOfHour()->getTimestamp();

        return $url.(str_contains($url, '?') ? '&' : '?')."until=$until&key={$this->key($galleyId, $fileId, $until)}";
    }

    public function isValid(Request $request, int $galleyId, int $fileId): bool
    {
        $until = $request->integer('until');

        return $until > time() && hash_equals($this->key($galleyId, $fileId, $until), (string) $request->string('key'));
    }

    private function key(int $galleyId, int $fileId, int $until): string
    {
        return hash_hmac('sha256', "embedded file $fileId of galley $galleyId until $until", $this->secret);
    }
}
