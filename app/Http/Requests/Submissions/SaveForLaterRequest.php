<?php

namespace App\Http\Requests\Submissions;

use App\Http\Requests\ApiRequest;
use App\Submissions\WizardSteps;
use Illuminate\Validation\Rule;

final class SaveForLaterRequest extends ApiRequest
{
    public function rules(WizardSteps $steps): array
    {
        return ['step' => ['required', Rule::in(array_keys($steps->of($this->route('submission'))))]];
    }
}
