<?php

namespace Paypal;

use App\Models\Journal;
use App\Plugins\PluginManager;

/** The accounts of the journals at PayPal. */
final readonly class Accounts
{
    public function __construct(private PluginManager $plugins) {}

    /** Null if the journal has not entered one. */
    public function of(Journal $journal): ?PaypalClient
    {
        $settings = $this->plugins->settings('paypal', $journal);
        [$id, $secret] = [$settings->get('client_id'), $settings->get('secret')];

        return blank($id) || blank($secret) ? null : new PaypalClient($id, $secret, (bool) $settings->get('test_mode'));
    }
}
