<?php

namespace Paypal;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Pkp\Core\Exceptions\PaymentFailed;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Payments\Price;

/** The Orders API, version 2, with the account of one context. https://developer.paypal.com/docs/api/orders/v2/ */
final readonly class PaypalClient
{
    /** PayPal refuses amounts with decimals in these. */
    private const array WITHOUT_DECIMALS = ['HUF', 'JPY', 'TWD'];

    public function __construct(private string $clientId, private string $secret, private bool $isTest) {}

    /** @return string the address where the payer approves the order */
    public function createOrder(OpenPayment $payment, string $item, string $brand, string $returnUrl, string $cancelUrl): string
    {
        $order = $this->send(fn (PendingRequest $api) => $api->post('/v2/checkout/orders', [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'custom_id' => $this->reference($payment),
                'description' => Str::limit($item, 120),
                'amount' => $this->amount($payment->price()),
            ]],
            'payment_source' => ['paypal' => ['experience_context' => [
                'brand_name' => Str::limit($brand, 120),
                'user_action' => 'PAY_NOW',
                'shipping_preference' => 'NO_SHIPPING',
                'return_url' => $returnUrl,
                'cancel_url' => $cancelUrl,
            ]]],
        ]));

        return $order->collect('links')->firstWhere('rel', 'payer-action')['href'] ?? throw new PaymentFailed;
    }

    /**
     * Takes the money of an approved order. Asking again is harmless.
     *
     * @return CaptureResult what has become of it
     *
     * @throws PaymentFailed also if the order was not made for this payment
     */
    public function capture(string $orderId, OpenPayment $payment): CaptureResult
    {
        $address = '/v2/checkout/orders/'.rawurlencode($orderId);
        $order = $this->send(fn (PendingRequest $api) => $api->get($address));

        if (! $this->belongsTo($order, $payment)) {
            throw new PaymentFailed;
        }

        if ($order->json('status') !== 'COMPLETED') {
            // The money of another order is on its way.
            if ($payment->date_announced !== null) {
                return CaptureResult::Pending;
            }

            $order = $this->send(fn (PendingRequest $api) => $api
                ->withHeaders(['PayPal-Request-Id' => "capture-$orderId", 'Prefer' => 'return=representation'])
                ->withBody('{}')
                ->post("$address/capture"));
        }

        return match ($order->json('purchase_units.0.payments.captures.0.status')) {
            'COMPLETED' => CaptureResult::Received,
            'PENDING' => CaptureResult::Pending,
            default => throw new PaymentFailed,
        };
    }

    /** An order for something cheaper, or one that has paid for something else, is worth nothing here. */
    private function belongsTo(Response $order, OpenPayment $payment): bool
    {
        $units = $order->json('purchase_units') ?? [];
        $amount = $this->amount($payment->price());

        return count($units) === 1
            && hash_equals($this->reference($payment), (string) ($units[0]['custom_id'] ?? ''))
            && ($units[0]['amount']['currency_code'] ?? null) === $amount['currency_code']
            && (float) ($units[0]['amount']['value'] ?? 0) === (float) $amount['value'];
    }

    /** Several sites can use one account, and their payments have the same numbers. */
    private function reference(OpenPayment $payment): string
    {
        return $payment->id.'-'.substr(hash_hmac('sha256', "paypal-$payment->context_id-$payment->id", config('app.key')), 0, 32);
    }

    /** @return array{currency_code: string, value: string} */
    private function amount(Price $price): array
    {
        return [
            'currency_code' => $price->currency,
            'value' => in_array($price->currency, self::WITHOUT_DECIMALS, true) ? number_format((float) $price->amount, 0, '.', '') : $price->amount,
        ];
    }

    /**
     * @param  callable(PendingRequest): Response  $request
     *
     * @throws PaymentFailed
     */
    private function send(callable $request): Response
    {
        try {
            $token = $this->api()->asForm()->withBasicAuth($this->clientId, $this->secret)
                ->post('/v1/oauth2/token', ['grant_type' => 'client_credentials'])->throw()->json('access_token');

            return $request($this->api()->withToken($token))->throw();
        } catch (ConnectionException|RequestException $exception) {
            throw new PaymentFailed(previous: $exception);
        }
    }

    private function api(): PendingRequest
    {
        return Http::baseUrl($this->isTest ? 'https://api-m.sandbox.paypal.com' : 'https://api-m.paypal.com')
            ->connectTimeout(5)->timeout(20)->acceptJson();
    }
}
