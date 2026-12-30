<?php

namespace App\Queries;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Support\SearchPhrase;

/** Payments that a press has received or waits for, the latest first. */
final readonly class PaymentList
{
    /** @param string|null $search for the name, username or email address of the payer */
    public function __construct(private Press $press, private ?string $search = null) {}

    /** @return Builder<CompletedPayment> */
    public function completed(): Builder
    {
        return $this->filter(CompletedPayment::query())->orderByDesc('timestamp')->orderByDesc('completed_payment_id');
    }

    /**
     * Those that somebody says they have paid come first.
     *
     * @return Builder<OpenPayment>
     */
    public function open(): Builder
    {
        return $this->filter(OpenPayment::query()->open())
            ->orderByRaw('case when date_announced is null then 1 else 0 end')
            ->orderByDesc('queued_payment_id');
    }

    /**
     * The books and files that were bought, for people. By payment type and id, e.g. "1-12".
     *
     * @param  iterable<CompletedPayment|OpenPayment>  $payments
     * @return array<string, string>
     */
    public static function names(iterable $payments): array
    {
        $payments = collect($payments);
        $files = SubmissionFile::query()->with('submission.currentPublication')->findMany($payments->pluck('assoc_id')->unique()->all());

        return $payments->mapWithKeys(fn ($payment) => [
            "{$payment->payment_type->value}-$payment->assoc_id" => self::nameOf($files->find($payment->assoc_id)),
        ])->all();
    }

    /** Files have the names that they were uploaded with, so the book says more. */
    public static function nameOf(?SubmissionFile $file): string
    {
        return $file === null ? '' : "{$file->submission->currentPublication?->title} ($file->name)";
    }

    /**
     * @template T of CompletedPayment|OpenPayment
     *
     * @param  Builder<T>  $query
     * @return Builder<T>
     */
    private function filter(Builder $query): Builder
    {
        $query->where('context_id', $this->press->id)->with('user');

        foreach (SearchPhrase::words($this->search) as $word) {
            $pattern = SearchPhrase::containing($word);
            $query->whereHas('user', fn (Builder $users) => $users->where(fn (Builder $query) => $query
                ->whereLike('username', $pattern)
                ->orWhereLike('email', $pattern)
                ->orWhereHas('settingRows', fn (Builder $rows) => $rows->whereIn('setting_name', ['givenName', 'familyName'])->whereLike('setting_value', $pattern))));
        }

        return $query;
    }
}
