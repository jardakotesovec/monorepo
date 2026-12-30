<?php

namespace App\Http\Requests;

use App\Enums\SalesType;
use Illuminate\Validation\Rule;
use Pkp\Core\Http\Requests\ApiRequest;

final class SetFileTermsRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'salesType' => ['required', Rule::enum(SalesType::class)],
            // In the currency of the press. What costs nothing is openAccess.
            'price' => ['nullable', 'exclude_unless:salesType,directSales', 'required_if:salesType,directSales', 'numeric', 'decimal:0,2', 'min:0.01', 'max:999999.99'],
        ];
    }

    public function messages(): array
    {
        return ['price.*' => __('payment.directSales.validPriceRequired')];
    }
}
