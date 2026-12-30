<?php

namespace Pkp\Core\Http\Requests\Submissions;

use Illuminate\Validation\Rule;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Submissions\WizardSteps;

final class SaveForLaterRequest extends ApiRequest
{
    public function rules(WizardSteps $steps): array
    {
        return ['step' => ['required', Rule::in(array_keys($steps->of($this->route('submission'))))]];
    }
}
