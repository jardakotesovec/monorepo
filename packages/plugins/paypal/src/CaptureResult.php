<?php

namespace Paypal;

enum CaptureResult
{
    case Received;

    /** E.g. while PayPal waits for the bank of the payer, or for the owner of the account to accept the currency. */
    case Pending;
}
