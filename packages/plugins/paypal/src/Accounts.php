<?php

namespace Paypal;

use Pkp\Core\Models\Context;
use Pkp\Core\Plugins\PluginManager;

/** The accounts of the contexts at PayPal. */
final readonly class Accounts
{
    public function __construct(private PluginManager $plugins) {}

    /** Null if the context has not entered one. */
    public function of(Context $context): ?PaypalClient
    {
        $settings = $this->plugins->settings('paypal', $context);
        [$id, $secret] = [$settings->get('client_id'), $settings->get('secret')];

        return blank($id) || blank($secret) ? null : new PaypalClient($id, $secret, (bool) $settings->get('test_mode'));
    }
}
