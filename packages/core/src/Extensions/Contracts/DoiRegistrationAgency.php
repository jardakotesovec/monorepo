<?php

namespace Pkp\Core\Extensions\Contracts;

use Pkp\Core\Dois\DepositReceipt;
use Pkp\Core\Dois\DepositRefused;
use Pkp\Core\Dois\DoiDeposit;
use Pkp\Core\Dois\ExportFile;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Doi;

/**
 * An agency where DOIs and what they stand for are registered, e.g. Crossref.
 * A context chooses one. An agency that answers later is a ChecksDeposits too.
 */
interface DoiRegistrationAgency
{
    /** Stored in the settings of the context and with every DOI. Never change it. */
    public function name(): string;

    /** For people. */
    public function title(): string;

    /**
     * What keeps the context from using it, e.g. that its account is missing.
     * One sentence each, for the managers. Nothing can be sent while there is one.
     *
     * @return list<string>
     */
    public function problems(Context $context): array;

    /** @return list<string> what this agency registers, each the name of an IdentifiedKind */
    public function types(): array;

    /**
     * Send one submission, or something that belongs to none and has a DOI of its own. Called in the queue, and again if something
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
    public function recordUrl(Doi $doi, Context $context): ?string;
}
