<?php

namespace Pkp\Core\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** What an item is called in the records of the publisher. Every item of a kind has its own. */
final readonly class UnusedPublisherId implements ValidationRule
{
    /** @param Builder<covariant Model> $others that must not have the same */
    public function __construct(private Builder $others) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $isTaken = $this->others->clone()
            ->whereHas('settingRows', fn (Builder $rows) => $rows->where('setting_name', 'pub-id::publisher-id')->where('setting_value', (string) $value))
            ->exists();

        if ($isTaken) {
            $fail('editor.publicIdentificationExistsForTheSameType')->translate(['publicIdentifier' => (string) $value]);
        }
    }
}
