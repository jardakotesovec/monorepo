<?php

namespace Pkp\Core\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Pkp\Core\Payments\PaymentData;
use Pkp\Core\Payments\PaymentKind;

/**
 * Keeps the data of an open payment as JSON. What can be paid for is said by the cast of its `payment_type`.
 *
 * Older rows hold a serialized PHP object. They are read without creating any
 * object, and become JSON when new data is assigned. Data that
 * is incomplete reads as null, so that nobody can pay a wrong amount.
 *
 * @implements CastsAttributes<PaymentData, mixed>
 */
final class AsPaymentData implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?PaymentData
    {
        $data = is_string($value) ? json_decode($value, true) ?? $this->unserialize($value) : null;

        if (! is_array($data)) {
            return null;
        }

        // The oldest rows name the type `_type`.
        /** @var class-string<PaymentKind> $types */
        $types = $model->getCasts()['payment_type'];
        $type = $types::tryFrom((int) ($data['type'] ?? $data['_type'] ?? 0));

        if ($type === null || ! isset($data['contextId']) || ! is_numeric($data['amount'] ?? null)) {
            return null;
        }

        return new PaymentData(
            type: $type,
            contextId: (int) $data['contextId'],
            amount: $this->decimal($data['amount']),
            currency: $data['currencyCode'] ?? null,
            userId: isset($data['userId']) ? (int) $data['userId'] : null,
            itemId: isset($data['assocId']) ? (int) $data['assocId'] : null,
            returnUrl: $data['requestUrl'] ?? null,
        );
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if (! $value instanceof PaymentData) {
            throw new InvalidArgumentException("The attribute [$key] takes a ".PaymentData::class.'.');
        }

        return json_encode([
            'type' => $value->type->value,
            'contextId' => $value->contextId,
            'amount' => $this->decimal($value->amount),
            'currencyCode' => $value->currency,
            'userId' => $value->userId,
            'assocId' => $value->itemId,
            'requestUrl' => $value->returnUrl,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /** @return array<string, mixed>|null the properties of the object */
    private function unserialize(string $value): ?array
    {
        if (! str_starts_with($value, 'O:')) {
            return null;
        }

        $object = @unserialize($value, ['allowed_classes' => false]);

        return $object === false ? null : (array) $object;
    }

    private function decimal(string|int|float $amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }
}
