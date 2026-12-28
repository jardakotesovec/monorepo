<?php

namespace App\Http\Requests\Publications;

use App\Http\Requests\ApiRequest;
use App\Models\Citation;
use App\References\Identifiers;
use Closure;
use Illuminate\Support\Arr;

final class UpdateCitationRequest extends ApiRequest
{
    /** They can be written with a prefix or as an address, and are kept without. */
    private const array IDENTIFIERS = ['doi', 'arxiv', 'handle'];

    public function rules(): array
    {
        return [
            ...$this->fieldRules(Citation::class),
            ...array_map(fn (string $kind) => ['nullable', 'string', function (string $attribute, string $value, Closure $fail) use ($kind) {
                if (app(Identifiers::class)->bare($kind, $value) === null) {
                    $fail('validation.regex')->translate();
                }
            }], array_combine(self::IDENTIFIERS, self::IDENTIFIERS)),
            'rawCitation' => ['filled', 'string'],
        ];
    }

    public function changes(): array
    {
        $changes = parent::changes();

        foreach (array_filter(Arr::only($changes, self::IDENTIFIERS), filled(...)) as $kind => $value) {
            $changes[$kind] = app(Identifiers::class)->bare($kind, $value);
        }

        return $changes;
    }
}
