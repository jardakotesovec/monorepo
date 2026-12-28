<?php

namespace App\Http\Requests;

use App\Website\Themes;
use Illuminate\Validation\Rule;

final class ChooseThemeRequest extends ApiRequest
{
    public function rules(Themes $themes): array
    {
        return ['name' => ['required', 'string', Rule::in(array_column($themes->all(), 'name'))]];
    }
}
