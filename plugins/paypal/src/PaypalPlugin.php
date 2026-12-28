<?php

namespace Paypal;

use App\Extensions\Contracts\PaymentMethod;
use App\Fields\Field;
use App\Plugins\Plugin;

final class PaypalPlugin extends Plugin
{
    public static function settings(): array
    {
        return [
            Field::boolean('test_mode')->label('plugins.paymethod.paypal.settings.testMode')
                ->description('plugins.paymethod.paypal.settings.testMode.description'),
            Field::string('client_id')->label('plugins.paymethod.paypal.settings.clientId')
                ->description('plugins.paymethod.paypal.settings.clientId.description'),
            Field::string('secret')->encrypted()->hidden()->label('plugins.paymethod.paypal.settings.secret'),
        ];
    }

    public function boot(): void
    {
        $this->extend(PaymentMethod::class, PaypalPayment::class);
    }
}
