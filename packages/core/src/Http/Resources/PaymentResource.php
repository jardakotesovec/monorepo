<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\User;
use Pkp\Core\Payments\ManualPayment;

/** @mixin CompletedPayment */
final class PaymentResource extends Resource
{
    /** @param array<string, string> $names of what was paid for, by payment type and id, e.g. "7-12" */
    public function __construct(CompletedPayment $payment, private readonly array $names)
    {
        parent::__construct($payment);
    }

    /**
     * @param  Collection<int, CompletedPayment>  $payments
     * @param  array<string, string>  $names
     * @return Collection<int, self>
     */
    public static function all(Collection $payments, array $names): Collection
    {
        return $payments->map(fn (CompletedPayment $payment) => new self($payment, $names));
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->enum($this->payment_type),
            'item' => ['id' => $this->assoc_id, 'name' => $this->names["{$this->payment_type->value}-$this->assoc_id"] ?? ''],
            'user' => self::payer($this->user),
            'amount' => $this->amount,
            'currency' => $this->currency_code_alpha,
            'isWaiver' => $this->isWaiver(),
            // Older versions wrote the names of paid and waived the wrong way round.
            'method' => $this->payment_method_plugin_name === 'Waiver' ? ManualPayment::NAME : $this->payment_method_plugin_name,
            'paidAt' => $this->timestamp->toIso8601String(),
        ];
    }

    /** @return array{id: int, name: string, username: string, email: string}|null */
    public static function payer(?User $user): ?array
    {
        return $user === null ? null : ['id' => $user->id, 'name' => $user->name(), 'username' => $user->username, 'email' => $user->email];
    }
}
