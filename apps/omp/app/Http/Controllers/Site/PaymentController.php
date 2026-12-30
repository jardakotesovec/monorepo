<?php

namespace App\Http\Controllers\Site;

use App\Models\PublicationFormat;
use App\Queries\PaymentList;
use App\Sales\Access;
use App\Sales\FileAccess;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Pkp\Core\Actions\Payments\AnnouncePayment;
use Pkp\Core\Exceptions\PaymentFailed;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Extensions\Contracts\PaymentMethod;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Pkp\Core\Payments\PaymentMethods;

/**
 * The page to pay for a file on, see BookFileController::buy(). Payment methods send the payer back here when the money has
 * arrived.
 */
final readonly class PaymentController
{
    public function __construct(private PaymentMethods $methods, private FileAccess $access) {}

    public function show(Request $request, Press $press, int $openPayment): View|Response
    {
        $payment = $press->openPayments()->find($openPayment);

        if ($payment === null || $request->user()->cannot('pay', $payment)) {
            return $this->receipt($request, $press, $openPayment);
        }

        try {
            [$method, $obstacle] = [$this->methodFor($payment, $press, $request->user()), null];
        } catch (StateConflict $conflict) {
            [$method, $obstacle] = [null, $conflict->getMessage()];
        }

        return view('payments.pay', [
            ...$this->describe($press, $payment),
            'method' => $method,
            // Of a provider only when the reader says so: it can begin the payment there.
            'instructions' => $method === null || $method->isOnline() ? null : $method->begin($payment, $press, $request->user())->instructions,
            'obstacle' => $obstacle,
        ]);
    }

    public function begin(Request $request, Press $press, OpenPayment $openPayment): RedirectResponse
    {
        return $this->orExplain($press, $openPayment, function () use ($request, $press, $openPayment) {
            $step = $this->methodFor($openPayment, $press, $request->user())->begin($openPayment, $press, $request->user());

            return $step->url === null ? $this->back($press, $openPayment) : redirect()->away($step->url);
        });
    }

    /** The reader has paid outside of the application, maybe before the press took the file from sale. */
    public function announce(Request $request, Press $press, OpenPayment $openPayment, AnnouncePayment $announce): RedirectResponse
    {
        return $this->orExplain($press, $openPayment, function () use ($request, $press, $openPayment, $announce) {
            $announce->handle($openPayment, $press, $request->user());

            return $this->back($press, $openPayment)->with('status', __('payment.announced'));
        });
    }

    /** Nobody pays for a file that is gone, has become free or is not for sale any more. */
    private function methodFor(OpenPayment $payment, Press $press, User $payer): PaymentMethod
    {
        $method = $this->methods->toPay($payment, $press);
        $file = SubmissionFile::query()->find($payment->assoc_id);

        if ($file === null || $this->access->to($file, $press, $payer) !== Access::Buy) {
            throw new StateConflict('payment_expired', __('payment.error.expired'));
        }

        return $method;
    }

    /** What has been paid is no longer open. */
    private function receipt(Request $request, Press $press, int $id): View|Response
    {
        $payment = $press->completedPayments()->firstWhere('queued_payment_id', $id);

        // Somebody else may be signed in, or the request is too old. Which of them is not said.
        if ($payment === null || $request->user()->cannot('view', $payment)) {
            return response()->view('auth.message', ['title' => __('common.payment'), 'message' => __('payment.notOpen')], 404);
        }

        return view('payments.received', $this->describe($press, $payment));
    }

    /** @return array{context: Press, payment: OpenPayment|CompletedPayment, name: string, url: string} what is paid for, and where it goes on */
    private function describe(Press $press, OpenPayment|CompletedPayment $payment): array
    {
        $file = SubmissionFile::query()->with('submission')->find($payment->assoc_id);
        $format = $file?->owner;

        return [
            'context' => $press,
            'payment' => $payment,
            'name' => PaymentList::nameOf($file),
            'url' => $format instanceof PublicationFormat ? $format->fileUrl($file) : url($press->path),
        ];
    }

    /** @param Closure(): RedirectResponse $answer */
    private function orExplain(Press $press, OpenPayment $payment, Closure $answer): RedirectResponse
    {
        try {
            return $answer();
        } catch (PaymentFailed $failure) {
            report($failure->getPrevious() ?? $failure);

            return $this->back($press, $payment)->with('error', $failure->getMessage());
        } catch (StateConflict $conflict) {
            return $this->back($press, $payment)->with('error', $conflict->getMessage());
        }
    }

    private function back(Press $press, OpenPayment $payment): RedirectResponse
    {
        return redirect()->route('payment.show', [$press, $payment]);
    }
}
