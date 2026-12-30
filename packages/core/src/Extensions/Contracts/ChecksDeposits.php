<?php

namespace Pkp\Core\Extensions\Contracts;

use Pkp\Core\Dois\DepositReceipt;
use Pkp\Core\Dois\DepositRefused;
use Pkp\Core\Dois\DoiDeposit;

/**
 * A registration agency that takes a deposit first and says later what became
 * of it. deposit() then returns DepositReceipt::pending() with a reference.
 */
interface ChecksDeposits
{
    /**
     * Ask about an earlier deposit. Called in the queue, after some minutes at
     * first and then less often, until the answer is not "pending" any more.
     *
     * @param  string  $reference  that of the receipt
     *
     * @throws DepositRefused if the agency did not accept it
     */
    public function check(DoiDeposit $deposit, string $reference): DepositReceipt;
}
