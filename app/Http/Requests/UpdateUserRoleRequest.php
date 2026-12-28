<?php

namespace App\Http\Requests;

final class UpdateUserRoleRequest extends ApiRequest
{
    public function rules(): array
    {
        // Is the person listed in public with this role?
        return ['isOnMasthead' => ['required', 'boolean']];
    }
}
