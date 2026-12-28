<?php

namespace App\Http\Requests;

use App\Extensions\Contracts\PublicIdentifier;
use App\Identifiers\PublicIdentifiers;
use App\Models\Journal;
use Closure;

final class SetIdentifierRequest extends ApiRequest
{
    public function rules(): array
    {
        /** @var Journal $journal */
        $journal = $this->route('journal');

        return ['value' => ['present', 'nullable', 'string', 'max:255', function (string $attribute, string $value, Closure $fail) use ($journal) {
            if ($problem = $this->identifier()->problem($value, $journal)) {
                $fail($problem);
            }
        }]];
    }

    public function identifier(): PublicIdentifier
    {
        return app(PublicIdentifiers::class)->find($this->route('identifier')) ?? abort(404);
    }
}
