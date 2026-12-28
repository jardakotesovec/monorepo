<?php

namespace App\Http\Requests\Publications;

use App\Enums\DataIdentifierType;
use App\Http\Requests\ApiRequest;
use App\Models\DataCitation;
use App\References\Identifiers;
use Illuminate\Validation\Validator;

final class SaveDataCitationRequest extends ApiRequest
{
    public function rules(): array
    {
        return $this->fieldRules(DataCitation::class);
    }

    /** @return list<\Closure> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->hasAny(['identifier', 'identifierType'])) {
                return;
            }

            [$type, $identifier] = $this->identifier();

            if (($type === null) !== blank($identifier)) {
                [$missing, $present] = $type === null ? ['identifierType', 'identifier'] : ['identifier', 'identifierType'];
                $validator->addFailure($missing, 'RequiredWith', [$present]);
            } elseif ($type !== null && app(Identifiers::class)->ofData($type, $identifier) === null) {
                $validator->errors()->add('identifier', __('submission.dataCitations.identifier.invalid', ['value' => $identifier, 'type' => $type->value]));
            }
        }];
    }

    public function changes(): array
    {
        $changes = parent::changes();
        [$type, $identifier] = $this->identifier();

        // Without the address of its resolver.
        return $type !== null && isset($changes['identifier'])
            ? [...$changes, 'identifier' => app(Identifiers::class)->ofData($type, $identifier)]
            : $changes;
    }

    /** @return array{DataIdentifierType|null, string|null} as they would be */
    private function identifier(): array
    {
        $present = $this->route('dataCitation');

        return [
            $this->has('identifierType') ? $this->enumCase(DataIdentifierType::class, $this->input('identifierType')) : $present?->identifier_type,
            $this->has('identifier') ? $this->input('identifier') : $present?->identifier,
        ];
    }
}
