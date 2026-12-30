<?php

namespace App\Http\Requests\Payments;

use App\Enums\PaymentType;
use App\Queries\PaymentList;
use Pkp\Core\Http\Requests\ListRequest;
use Pkp\Core\Models\Context as Journal;

final class ListPaymentsRequest extends ListRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'types' => ['array', 'list'],
            'types.*' => [$this->enumRule(PaymentType::class)],
            // For the name, username or email address of the payer.
            'search' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function list(Journal $journal): PaymentList
    {
        return new PaymentList(
            $journal,
            $this->user(),
            array_map(fn (string $name) => $this->enumCase(PaymentType::class, $name), $this->validated('types', [])),
            $this->validated('search'),
        );
    }
}
