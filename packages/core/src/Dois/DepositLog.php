<?php

namespace Pkp\Core\Dois;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Str;
use Pkp\Core\Enums\DoiStatus;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Doi;
use Throwable;

/** Notes with the DOIs what became of a deposit, in words for the managers. */
final readonly class DepositLog
{
    public function __construct(private RegistrationAgencies $agencies) {}

    /** @param list<int> $doiIds */
    public function answered(array $doiIds, DepositReceipt $receipt): void
    {
        $this->note($doiIds, [
            'status' => $receipt->isRegistered ? DoiStatus::Registered : DoiStatus::Submitted,
            'registration_message' => $receipt->message === null ? null : Str::limit($receipt->message, 2000),
            'registration_reference' => $receipt->reference,
        ]);
    }

    /** @param list<int> $doiIds */
    public function failed(array $doiIds, ?Context $context, ?Throwable $reason): void
    {
        $this->note($doiIds, ['status' => DoiStatus::Error, 'registration_message' => Str::limit($this->explain($reason, $context), 2000)]);
    }

    private function explain(?Throwable $reason, ?Context $context): string
    {
        // Their own messages have the address in them, sometimes with a password.
        if ($reason instanceof ConnectionException || $reason instanceof RequestException) {
            return __('doi.error.agencyUnavailable', ['agency' => ($context === null ? null : $this->agencies->chosen($context)?->title()) ?? ''])
                .($reason instanceof RequestException ? " ({$reason->response->status()})" : '');
        }

        return $reason === null || $reason->getMessage() === '' ? __('doi.error.depositFailed') : $reason->getMessage();
    }

    /**
     * Leaves alone what was changed while the agency was busy.
     *
     * @param  list<int>  $doiIds
     * @param  array<string, mixed>  $values
     */
    private function note(array $doiIds, array $values): void
    {
        Doi::query()->whereKey($doiIds)->where('status', DoiStatus::Submitted)->get()
            ->each(fn (Doi $doi) => $doi->forceFill($values)->save());
    }
}
