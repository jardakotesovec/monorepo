<?php

namespace App\Extensions\Contracts;

use App\Dois\DepositReceipt;
use App\Dois\DepositRefused;
use App\Dois\DoiDeposit;
use App\Dois\ExportFile;
use App\Enums\DoiType;
use App\Models\Doi;
use App\Models\Journal;

/**
 * An agency where DOIs and what they stand for are registered, e.g. Crossref.
 * A journal chooses one. An agency that answers later is a ChecksDeposits too.
 */
interface DoiRegistrationAgency
{
    /** Stored in the settings of the journal and with every DOI. Never change it. */
    public function name(): string;

    /** For people. */
    public function title(): string;

    /**
     * What keeps the journal from using it, e.g. that its account is missing.
     * One sentence each, for the managers. Nothing can be sent while there is one.
     *
     * @return list<string>
     */
    public function problems(Journal $journal): array;

    /** @return list<DoiType> what this agency registers */
    public function types(): array;

    /**
     * Send one submission or issue. Called in the queue, and again if something
     * went wrong, so sending the same twice must do no harm.
     *
     * An error of Laravel's HTTP client needs no handling: it is tried again,
     * and then the managers read that the agency cannot be reached. Any other
     * exception is shown to them with its message.
     *
     * @throws DepositRefused if it makes no sense to try it again
     */
    public function deposit(DoiDeposit $deposit): DepositReceipt;

    /**
     * The same data for somebody who sends it by hand.
     *
     * @param  list<DoiDeposit>  $deposits
     */
    public function export(array $deposits): ExportFile;

    /** The page where everybody can see what the agency knows about a registered DOI, or null if there is none. */
    public function recordUrl(Doi $doi, Journal $journal): ?string;
}
