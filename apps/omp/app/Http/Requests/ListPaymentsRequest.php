<?php

namespace App\Http\Requests;

use App\Queries\PaymentList;
use Pkp\Core\Http\Requests\ListRequest;
use Pkp\Core\Models\Context as Press;

final class ListPaymentsRequest extends ListRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'search' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function list(Press $press): PaymentList
    {
        return new PaymentList($press, $this->validated('search'));
    }
}
