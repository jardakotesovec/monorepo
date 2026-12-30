<?php

namespace App\Journal;

use Pkp\Core\Context\CommonSettings;
use Pkp\Core\Context\SettingsGroups;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Payments\PaymentMethods;

/** What the settings of a journal have besides those that all applications share. */
final readonly class SettingsOfJournals implements SettingsGroups
{
    public function __construct(private PaymentMethods $methods) {}

    public function fields(): array
    {
        return array_merge_recursive(CommonSettings::fields(), [
            'masthead' => ['abbreviation', 'publisher_institution', 'publisher_url', 'online_issn', 'print_issn'],
            'submission' => ['reviewer_suggestions_help'],
            'metadata' => ['enable_article_number'],
            'license' => ['copyright_year_basis'],
            'dois' => ['doi_issue_suffix_pattern'],
            'access' => ['publishing_mode', 'enable_oai', 'delayed_open_access_duration', 'restrict_work_access', 'restrict_only_pdf'],
            'payments' => [
                'payments_enabled', 'payment_plugin_name', 'manual_payment_instructions',
                'publication_fee', 'purchase_article_fee', 'purchase_issue_fee',
            ],
            'subscriptions' => [
                'subscription_name', 'subscription_email', 'subscription_phone', 'subscription_mailing_address',
                'subscription_additional_information', 'subscription_expiry_partial', 'enable_open_access_notification',
                'enable_subscription_online_payment_notification_purchase_individual',
                'enable_subscription_online_payment_notification_purchase_institutional',
                'enable_subscription_online_payment_notification_renew_individual',
                'enable_subscription_online_payment_notification_renew_institutional',
                'num_months_before_subscription_expiry_reminder', 'num_weeks_before_subscription_expiry_reminder',
                'num_months_after_subscription_expiry_reminder', 'num_weeks_after_subscription_expiry_reminder',
            ],
            'archiving' => ['enable_lockss', 'lockss_license', 'enable_clockss', 'clockss_license'],
        ]);
    }

    public function choices(string $group, Journal $journal): array
    {
        return match ($group) {
            'archiving' => [
                // The programs of the networks cannot sign in.
                'isClosedToVisitors' => ! $journal->enabled || $journal->restrict_site_access,
            ],
            'subscriptions' => [
                // Otherwise nobody hears of online payments.
                'isPaymentPossible' => $this->methods->of($journal) !== null,
            ],
            default => [],
        };
    }
}
