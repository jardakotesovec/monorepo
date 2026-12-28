<?php

namespace App\Http\Resources\Payments;

use App\Http\Resources\Resource;
use App\Http\Resources\Subscriptions\SubscriptionResource;
use App\Models\CompletedPayment;
use App\Payments\ManualPayment;
use App\Queries\PaymentList;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** @mixin CompletedPayment */
final class PaymentResource extends Resource
{
    /** @param array<string, string> $names see PaymentList::names() */
    public function __construct(CompletedPayment $payment, private readonly array $names)
    {
        parent::__construct($payment);
    }

    /**
     * @param  Collection<int, CompletedPayment>  $payments
     * @return Collection<int, self>
     */
    public static function all(Collection $payments): Collection
    {
        $names = PaymentList::names($payments);

        return $payments->map(fn (CompletedPayment $payment) => new self($payment, $names));
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->enum($this->payment_type),
            'item' => ['id' => $this->assoc_id, 'name' => $this->names["{$this->payment_type->value}-$this->assoc_id"] ?? ''],
            'user' => SubscriptionResource::user($this->user),
            'amount' => $this->amount,
            'currency' => $this->currency_code_alpha,
            'isWaiver' => $this->isWaiver(),
            // Older versions wrote the names of paid and waived the wrong way round.
            'method' => $this->payment_method_plugin_name === 'Waiver' ? ManualPayment::NAME : $this->payment_method_plugin_name,
            'paidAt' => $this->timestamp->toIso8601String(),
        ];
    }
}
