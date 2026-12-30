<?php

namespace App\Http\Requests\Subscriptions;

use Pkp\Core\Http\Requests\ApiRequest;

/** What authors and readers pay. Zero means that there is no such fee. */
final class SaveFeesRequest extends ApiRequest
{
    public function rules(): array
    {
        $amount = ['numeric', 'decimal:0,2', 'min:0', 'max:999999.99'];

        return [
            'publicationFee' => $amount,
            'purchaseArticleFee' => $amount,
            'purchaseIssueFee' => $amount,
            'restrictOnlyPdf' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return array_fill_keys(['numeric', 'decimal', 'min'], __('manager.payment.form.numeric'));
    }
}
