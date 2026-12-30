<?php

namespace Pkp\Core\Http\Requests;

use Closure;
use Pkp\Core\Extensions\Contracts\PublicIdentifier;
use Pkp\Core\Identifiers\PublicIdentifiers;
use Pkp\Core\Models\Context;

final class SetIdentifierRequest extends ApiRequest
{
    public function rules(): array
    {
        /** @var Context $context */
        $context = $this->route('context');

        return ['value' => ['present', 'nullable', 'string', 'max:255', function (string $attribute, string $value, Closure $fail) use ($context) {
            if ($problem = $this->identifier()->problem($value, $context)) {
                $fail($problem);
            }
        }]];
    }

    public function identifier(): PublicIdentifier
    {
        return app(PublicIdentifiers::class)->find($this->route('identifier')) ?? abort(404);
    }
}
