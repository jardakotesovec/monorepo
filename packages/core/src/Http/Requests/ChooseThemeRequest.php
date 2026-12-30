<?php

namespace Pkp\Core\Http\Requests;

use Illuminate\Validation\Rule;
use Pkp\Core\Website\Themes;

final class ChooseThemeRequest extends ApiRequest
{
    public function rules(Themes $themes): array
    {
        return ['name' => ['required', 'string', Rule::in(array_column($themes->all(), 'name'))]];
    }
}
