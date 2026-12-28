<?php

namespace App\Http\Resources\Payments;

use App\Extensions\Contracts\PaymentMethod;
use App\Http\Resources\Resource;
use App\Http\Resources\Subscriptions\SubscriptionResource;
use App\Models\OpenPayment;
use Illuminate\Http\Request;

/** @mixin OpenPayment */
final class OpenPaymentResource extends Resource
{
    /** @param array<string, string> $names see PaymentList::names() */
    public function __construct(OpenPayment $payment, private readonly array $names, private readonly ?PaymentMethod $method)
    {
        parent::__construct($payment);
    }

    public function toArray(Request $request): array
    {
        $canPay = $this->method !== null && $this->isOpen();

        return [
            'id' => $this->id,
            'type' => $this->enum($this->payment_type),
            'item' => ['id' => $this->assoc_id, 'name' => $this->names["{$this->payment_type->value}-$this->assoc_id"] ?? ''],
            'user' => SubscriptionResource::user($this->user),
            ...$this->price()->toArray(),
            'method' => $this->method ? ['name' => $this->method->name(), 'title' => $this->method->title(), 'isOnline' => $this->method->isOnline()] : null,
            'createdAt' => $this->date_created->toIso8601String(),
            // When the user said that they have paid.
            'announcedAt' => $this->date_announced?->toIso8601String(),
            'expiryDate' => $this->expiry_date?->toDateString(),
            'returnUrl' => $this->payment_data->returnUrl,
            'can' => [
                'pay' => $canPay,
                'announce' => $canPay && ! $this->method->isOnline() && $this->date_announced === null,
            ],
        ];
    }
}
