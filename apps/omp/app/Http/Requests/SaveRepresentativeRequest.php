<?php

namespace App\Http\Requests;

use App\Onix\CodeList;
use App\Rules\OnixCode;
use Pkp\Core\Http\Requests\ApiRequest;

final class SaveRepresentativeRequest extends ApiRequest
{
    public function rules(): array
    {
        $presence = $this->isMethod('POST') ? 'required' : 'filled';
        $isSupplier = $this->boolean('isSupplier', $this->route('representative')->is_supplier ?? true);

        return [
            // An agent has other roles than a supplier, so both change together.
            'isSupplier' => [$presence, 'boolean'],
            'role' => [$presence, 'required_with:isSupplier', new OnixCode($isSupplier ? CodeList::SupplierRoles : CodeList::AgentRoles)],
            'name' => [$presence, 'string', 'max:255'],
            'representativeIdType' => ['nullable', new OnixCode(CodeList::RepresentativeIdTypes)],
            'representativeIdValue' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'url' => ['nullable', 'url:http,https', 'max:2047'],
        ];
    }
}
