<?php

namespace Paypal;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Pkp\Core\Actions\Payments\AnnouncePayment;
use Pkp\Core\Actions\Payments\FulfillPayment;
use Pkp\Core\Exceptions\PaymentFailed;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\User;

/** The payer comes back from PayPal. The page of the payment tells them how it went. */
final readonly class CaptureController
{
    public function __construct(
        private Accounts $accounts,
        private PaypalPayment $method,
        private FulfillPayment $fulfill,
        private AnnouncePayment $announce,
    ) {}

    public function __invoke(Request $request, Context $context, int $openPayment): RedirectResponse
    {
        $page = redirect()->route('payment.show', [$context, $openPayment]);
        // One that is paid already has a page too: they may have loaded this one again.
        $payment = OpenPayment::of($context)->find($openPayment);
        $order = $request->query('token');

        if ($payment === null || $request->user()->cannot('pay', $payment) || ! is_string($order) || config('pkp.sandbox')) {
            return $page;
        }

        try {
            // Two orders for the same payment, approved in two windows, would both take the money.
            Cache::lock("paypal-payment:$openPayment", 120)->block(30, function () use ($order, $openPayment, $context, $request) {
                $payment = OpenPayment::of($context)->find($openPayment);
                $payment === null || $this->capture($order, $payment, $context, $request->user());
            });
        } catch (PaymentFailed|LockTimeoutException $failure) {
            report($failure->getPrevious() ?? $failure);

            return $page->with('error', __('plugins.paymethod.paypal.unsure'));
        }

        return $page;
    }

    /** They have approved it, so it counts also if the time to pay has just run out. */
    private function capture(string $order, OpenPayment $payment, Context $context, User $payer): void
    {
        $client = $this->accounts->of($context) ?? throw new PaymentFailed;

        match ($client->capture($order, $payment)) {
            CaptureResult::Received => $this->fulfill->handle($payment->id, $this->method),
            CaptureResult::Pending => $this->announce->tellContext($payment, $context, $payer),
        };
    }
}
