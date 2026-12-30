<?php

namespace Crossref;

use Closure;
use Crossref\Jobs\MatchReferences;
use Crossref\Xml\Batch;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Dois\DepositReceipt;
use Pkp\Core\Dois\DepositRefused;
use Pkp\Core\Dois\DoiDeposit;
use Pkp\Core\Dois\ExportFile;
use Pkp\Core\Extensions\Contracts\ChecksDeposits;
use Pkp\Core\Extensions\Contracts\DoiRegistrationAgency;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Submission;
use Pkp\Core\Support\Html;
use Pkp\Core\Xml\XmlBuilder;

/** Sends records to Crossref and reads its answers. The application writes the records. */
abstract readonly class CrossrefAgency implements ChecksDeposits, DoiRegistrationAgency
{
    /**
     * Crossref does not take every kind of record together with others in one file.
     *
     * @param  Collection<int, DoiDeposit>  $deposits
     * @return non-empty-array<string, Closure(XmlBuilder): mixed> what writes the records of a file, by a word for its name
     */
    abstract protected function records(Context $context, Collection $deposits): array;

    /** Who registers the DOIs, for Crossref. */
    abstract protected function registrant(Context $context): string;

    public function name(): string
    {
        return 'crossrefplugin';
    }

    public function title(): string
    {
        return __('plugins.generic.crossref.registrationAgency.name');
    }

    public function problems(Context $context): array
    {
        $account = Account::of($context);

        return array_keys(array_filter([
            __('plugins.importexport.crossref.settings.form.depositorNameRequired') => $account->depositorName === '',
            __('plugins.importexport.crossref.settings.form.depositorEmailRequired') => $account->depositorEmail === '',
            __('doi.exceptions.missingPrefix') => blank($context->doi_prefix),
        ]));
    }

    public function deposit(DoiDeposit $deposit): DepositReceipt
    {
        $account = Account::of($deposit->context);

        // Without an account one can still export and upload the file by oneself.
        if (! $account->canSignIn()) {
            throw new DepositRefused(__('plugins.importexport.crossref.export.error.unauthorized'));
        }

        $client = new CrossrefClient($account);
        $batches = $this->batches($deposit->context, [$deposit]);

        return $this->receipt($deposit, array_map(function (string $id, string $xml) use ($client) {
            $answer = $client->deposit($xml, $id);

            return $this->isPending($answer) ? $id : $answer;
        }, array_keys($batches), $batches));
    }

    public function check(DoiDeposit $deposit, string $reference): DepositReceipt
    {
        $client = new CrossrefClient(Account::of($deposit->context));

        return $this->receipt($deposit, array_map(function (string $id) use ($client) {
            $answer = $client->result($id);

            return $this->isPending($answer) ? $id : $answer;
        }, explode(' ', $reference)));
    }

    public function export(array $deposits): ExportFile
    {
        $name = 'crossref-'.now()->format('Ymd-His');
        $batches = $this->batches($deposits[0]->context, $deposits);
        $kinds = array_map(fn (string $id) => $name.'-'.Str::afterLast($id, '-'), array_keys($batches));

        return ExportFile::ofXml($name, array_combine($kinds, $batches));
    }

    public function recordUrl(Doi $doi, Context $context): ?string
    {
        // What was sent for a test is not public.
        return Account::of($context)->isTest ? null : "https://api.crossref.org/works/$doi->doi";
    }

    /**
     * @param  non-empty-list<DoiDeposit>  $deposits
     * @return non-empty-array<string, string> XML by the id of the batch
     */
    private function batches(Context $context, array $deposits): array
    {
        $initials = Str::slug((string) $context->acronym->best($context->primary_locale)) ?: ApplicationDefinition::current()->context()->query;
        $id = $initials.'-'.Str::lower((string) Str::ulid());
        $batches = [];

        foreach ($this->records($context, collect($deposits)) as $kind => $write) {
            $batches["$id-$kind"] = Batch::write(Account::of($context), $this->registrant($context), "$id-$kind", $write);
        }

        return $batches;
    }

    private function isPending(?DepositAnswer $answer): bool
    {
        return $answer === null || ! $answer->isDone;
    }

    /**
     * @param  list<DepositAnswer|string>  $answers  the id of the batch where there is none yet
     *
     * @throws DepositRefused
     */
    private function receipt(DoiDeposit $deposit, array $answers): DepositReceipt
    {
        $done = array_filter($answers, fn (DepositAnswer|string $answer) => $answer instanceof DepositAnswer);
        $failed = array_filter($done, fn (DepositAnswer $answer) => $answer->failures > 0);

        if ($deposit->subject instanceof Submission && array_any($done, fn (DepositAnswer $answer) => $answer->matchesReferences)) {
            MatchReferences::expect($deposit->subject);
        }

        if ($failed !== []) {
            throw new DepositRefused(implode("\n", array_merge(...array_values(array_map(fn (DepositAnswer $answer) => $answer->messages, $failed)))) ?: __('doi.error.depositFailed'));
        }

        $waiting = array_filter($answers, is_string(...));

        if ($waiting !== []) {
            return DepositReceipt::pending(reference: implode(' ', $waiting));
        }

        $ids = implode(', ', array_filter(array_map(fn (DepositAnswer $answer) => $answer->submissionId, $done)));

        return DepositReceipt::registered(implode(' ', array_filter([
            Html::text(__('plugins.generic.crossref.successMessage', ['submissionId' => $ids])),
            array_any($done, fn (DepositAnswer $answer) => $answer->warnings > 0) ? __('plugins.importexport.crossref.register.success.warnings') : null,
        ])), $ids ?: null);
    }
}
