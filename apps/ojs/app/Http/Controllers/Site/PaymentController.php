<?php

namespace App\Http\Controllers\Site;

use App\Enums\PaymentType;
use App\Queries\PaymentList;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Pkp\Core\Actions\Payments\AnnouncePayment;
use Pkp\Core\Exceptions\PaymentFailed;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Payments\PaymentMethods;

/**
 * The page to pay on. Emails and notifications lead here, and payment methods
 * send the payer back here when the money has arrived.
 */
final readonly class PaymentController
{
    public function __construct(private PaymentMethods $methods) {}

    public function show(Request $request, Journal $journal, int $openPayment): View|Response
    {
        $payment = $journal->openPayments()->find($openPayment);

        if ($payment === null || $request->user()->cannot('pay', $payment)) {
            return $this->receipt($request, $journal, $openPayment);
        }

        $method = $payment->isOpen() ? $this->methods->of($journal) : null;

        return view('payments.pay', [
            ...$this->describe($journal, $payment),
            'payment' => $payment,
            'method' => $method,
            // Of a provider only when the reader says so: it can begin the payment there.
            'instructions' => $method === null || $method->isOnline() ? null : $method->begin($payment, $journal, $request->user())->instructions,
            'obstacle' => match (true) {
                ! $payment->isOpen() => __('payment.error.expired'),
                $method === null => __('payment.error.notConfigured'),
                default => null,
            },
        ]);
    }

    public function begin(Request $request, Journal $journal, OpenPayment $openPayment): RedirectResponse
    {
        return $this->orExplain($journal, $openPayment, function () use ($request, $journal, $openPayment) {
            $step = $this->methods->toPay($openPayment, $journal)->begin($openPayment, $journal, $request->user());

            return $step->url === null ? $this->back($journal, $openPayment) : redirect()->away($step->url);
        });
    }

    /** The user has paid outside of the application. */
    public function announce(Request $request, Journal $journal, OpenPayment $openPayment, AnnouncePayment $announce): RedirectResponse
    {
        return $this->orExplain($journal, $openPayment, function () use ($request, $journal, $openPayment, $announce) {
            $announce->handle($openPayment, $journal, $request->user());

            return $this->back($journal, $openPayment)->with('status', __('payment.announced'));
        });
    }

    /** What has been paid is no longer open. The same people as before may see it. */
    private function receipt(Request $request, Journal $journal, int $id): View|Response
    {
        $payment = $journal->completedPayments()->firstWhere('queued_payment_id', $id);

        // The link of an email can be old, or somebody else is signed in. Which of them is not said.
        if ($payment === null || $request->user()->cannot('view', $payment)) {
            return response()->view('auth.message', ['title' => __('common.payment'), 'message' => __('payment.notOpen')], 404);
        }

        return view('payments.received', [...$this->describe($journal, $payment), 'payment' => $payment]);
    }

    /** @return array{context: Journal, name: string, url: string} what is paid for, and where it goes on */
    private function describe(Journal $journal, OpenPayment|CompletedPayment $payment): array
    {
        $id = $payment->assoc_id;

        return [
            'context' => $journal,
            'name' => PaymentList::names([$payment])["{$payment->payment_type->value}-$id"] ?? '',
            'url' => match ($payment->payment_type) {
                PaymentType::PurchaseArticle => url("$journal->path/article/view/$id"),
                PaymentType::PurchaseIssue => url("$journal->path/issue/view/$id"),
                PaymentType::PurchaseSubscription, PaymentType::RenewSubscription => route('subscriptions.index', $journal),
                PaymentType::Publication => url("$journal->path/dashboard/mySubmissions")."?workflowSubmissionId=$id",
                default => url($journal->path),
            },
        ];
    }

    /** @param Closure(): RedirectResponse $answer */
    private function orExplain(Journal $journal, OpenPayment $payment, Closure $answer): RedirectResponse
    {
        try {
            return $answer();
        } catch (PaymentFailed $failure) {
            report($failure->getPrevious() ?? $failure);

            return $this->back($journal, $payment)->with('error', $failure->getMessage());
        } catch (StateConflict $conflict) {
            return $this->back($journal, $payment)->with('error', $conflict->getMessage());
        }
    }

    private function back(Journal $journal, OpenPayment $payment): RedirectResponse
    {
        return redirect()->route('payment.show', [$journal, $payment]);
    }
}
