<?php

use Pkp\Core\Package;

/* The emails of a journal beside those of the core, see there. */

return [
    ...require Package::path('database/data/email_templates.php'),

    'ISSUE_PUBLISH_NOTIFY' => ['mailable.issuePublishNotify.name', 'emails.issuePublishNotify.subject', 'emails.issuePublishNotify.body'],
    'SUBSCRIPTION_NOTIFY' => ['mailable.subscriptionNotify.name', 'emails.subscriptionNotify.subject', 'emails.subscriptionNotify.body'],
    'OPEN_ACCESS_NOTIFY' => ['mailable.openAccessNotify.name', 'emails.openAccessNotify.subject', 'emails.openAccessNotify.body'],
    'SUBSCRIPTION_BEFORE_EXPIRY' => ['mailable.subscriptionExpiresSoon.name', 'emails.subscriptionBeforeExpiry.subject', 'emails.subscriptionBeforeExpiry.body'],
    'SUBSCRIPTION_AFTER_EXPIRY' => ['mailable.subscriptionExpired.name', 'emails.subscriptionAfterExpiry.subject', 'emails.subscriptionAfterExpiry.body'],
    'SUBSCRIPTION_AFTER_EXPIRY_LAST' => ['mailable.subscriptionExpiredLast.name', 'emails.subscriptionAfterExpiryLast.subject', 'emails.subscriptionAfterExpiryLast.body'],
    'SUBSCRIPTION_PURCHASE_INDL' => ['mailable.subscriptionPurchaseIndividual.name', 'emails.subscriptionPurchaseIndl.subject', 'emails.subscriptionPurchaseIndl.body'],
    'SUBSCRIPTION_PURCHASE_INSTL' => ['mailable.subscriptionPurchaseInstitutional.name', 'emails.subscriptionPurchaseInstl.subject', 'emails.subscriptionPurchaseInstl.body'],
    'SUBSCRIPTION_RENEW_INDL' => ['mailable.subscriptionRenewIndividual.name', 'emails.subscriptionRenewIndl.subject', 'emails.subscriptionRenewIndl.body'],
    'SUBSCRIPTION_RENEW_INSTL' => ['mailable.subscriptionRenewInstitutional.name', 'emails.subscriptionRenewInstl.subject', 'emails.subscriptionRenewInstl.body'],
    'PAYMENT_REQUEST_NOTIFICATION' => ['mailable.paymentRequest.name', 'emails.paymentRequestNotification.subject', 'emails.paymentRequestNotification.body'],
];
