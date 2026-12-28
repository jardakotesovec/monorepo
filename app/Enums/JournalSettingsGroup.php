<?php

namespace App\Enums;

use App\Fields\Field;

/**
 * The settings of a journal as people look for them, and as the API offers them:
 * /settings/{group}. Not here: languages, the theme, the registration agency and
 * the payment method, which come with rules and addresses of their own.
 */
enum JournalSettingsGroup: string
{
    case Masthead = 'masthead';
    case Contact = 'contact';
    case Appearance = 'appearance';
    case EditorialMasthead = 'editorialMasthead';
    case Information = 'information';
    case Privacy = 'privacy';
    case Lists = 'lists';
    case Dates = 'dates';
    case Announcements = 'announcements';
    case Comments = 'comments';
    case Submission = 'submission';
    case Metadata = 'metadata';
    case Review = 'review';
    case Emails = 'emails';
    case License = 'license';
    case Dois = 'dois';
    case Indexing = 'indexing';
    case Access = 'access';
    case Payments = 'payments';
    case Subscriptions = 'subscriptions';
    case Statistics = 'statistics';
    case Archiving = 'archiving';
    case Orcid = 'orcid';

    /** What active plugins added to the settings of a journal. */
    case Plugins = 'plugins';

    public function has(Field $field): bool
    {
        return $field->plugin !== null
            ? $this === self::Plugins
            : in_array($field->name, $this->fields(), true);
    }

    /** @return list<string> */
    public function fields(): array
    {
        return match ($this) {
            self::Masthead => [
                'name', 'acronym', 'abbreviation', 'publisher_institution', 'publisher_url', 'online_issn', 'print_issn',
                'country', 'description', 'about', 'editorial_history',
            ],
            self::Contact => [
                'contact_name', 'contact_email', 'contact_phone', 'contact_affiliation', 'mailing_address',
                'support_name', 'support_email', 'support_phone',
            ],
            self::Appearance => [
                'page_header_logo_image', 'homepage_image', 'favicon', 'journal_thumbnail', 'style_sheet',
                'sidebar', 'page_footer', 'additional_home_content',
            ],
            self::EditorialMasthead => ['masthead_user_group_ids', 'enable_enrollment_masthead', 'enable_enrollment_masthead_reviewers'],
            self::Information => ['reader_information', 'author_information', 'librarian_information'],
            self::Privacy => ['privacy_statement'],
            self::Lists => ['items_per_page'],
            self::Dates => ['date_format_short', 'date_format_long', 'time_format', 'datetime_format_short', 'datetime_format_long'],
            self::Announcements => ['enable_announcements', 'announcements_introduction', 'num_announcements_homepage'],
            self::Comments => ['enable_public_comments'],
            self::Submission => [
                'disable_submissions', 'author_guidelines', 'submission_checklist', 'copyright_notice', 'begin_submission_help',
                'upload_files_help', 'contributors_help', 'details_help', 'for_the_editors_help', 'review_help', 'reviewer_suggestions_help',
            ],
            self::Metadata => [
                'keywords', 'subjects', 'disciplines', 'agencies', 'citations', 'data_citations', 'funders', 'coverage', 'rights',
                'source', 'type', 'data_availability', 'funding_statement', 'plain_language_summary', 'citations_metadata_lookup',
                'funder_grant_validation', 'enable_article_number', 'enable_publisher_id', 'submit_with_categories',
                'require_author_competing_interests',
            ],
            self::Review => [
                'default_review_mode', 'default_review_public_visibility', 'num_weeks_per_response', 'num_weeks_per_review',
                'num_reviews_per_submission', 'num_days_before_review_response_reminder_due', 'num_days_after_review_response_reminder_due',
                'num_days_before_review_submit_reminder_due', 'num_days_after_review_submit_reminder_due', 'review_guidelines',
                'competing_interests', 'restrict_reviewer_file_access', 'reviewer_access_keys_enabled',
                'show_ensuring_link', 'reviewer_suggestion_enabled',
            ],
            self::Emails => [
                'email_signature', 'envelope_sender', 'submission_acknowledgement', 'copy_submission_ack_primary_contact',
                'copy_submission_ack_address', 'notify_all_authors', 'editorial_stats_email', 'disable_bulk_email_user_groups',
            ],
            self::License => ['copyright_holder_type', 'copyright_holder_other', 'copyright_year_basis', 'license_url', 'license_terms'],
            self::Dois => [
                'enable_dois', 'doi_prefix', 'doi_suffix_type', 'doi_publication_suffix_pattern', 'doi_representation_suffix_pattern',
                'doi_issue_suffix_pattern', 'doi_creation_time', 'enabled_doi_types', 'doi_versioning',
                'registration_agency', 'automatic_doi_deposit',
            ],
            self::Indexing => ['search_description', 'custom_headers'],
            self::Access => [
                'publishing_mode', 'delayed_open_access_duration', 'open_access_policy', 'enable_oai',
                'disable_user_reg', 'restrict_site_access', 'restrict_article_access', 'restrict_only_pdf',
            ],
            self::Payments => [
                'payments_enabled', 'payment_plugin_name', 'manual_payment_instructions', 'currency',
                'publication_fee', 'purchase_article_fee', 'purchase_issue_fee',
            ],
            self::Subscriptions => [
                'subscription_name', 'subscription_email', 'subscription_phone', 'subscription_mailing_address',
                'subscription_additional_information', 'subscription_expiry_partial', 'enable_open_access_notification',
                'enable_subscription_online_payment_notification_purchase_individual',
                'enable_subscription_online_payment_notification_purchase_institutional',
                'enable_subscription_online_payment_notification_renew_individual',
                'enable_subscription_online_payment_notification_renew_institutional',
                'num_months_before_subscription_expiry_reminder', 'num_weeks_before_subscription_expiry_reminder',
                'num_months_after_subscription_expiry_reminder', 'num_weeks_after_subscription_expiry_reminder',
            ],
            self::Statistics => ['enable_geo_usage_stats', 'enable_institution_usage_stats', 'is_sushi_api_public'],
            self::Archiving => ['enable_lockss', 'lockss_license', 'enable_clockss', 'clockss_license'],
            self::Orcid => [
                'orcid_enabled', 'orcid_api_type', 'orcid_client_id', 'orcid_client_secret', 'orcid_city',
                'orcid_log_level', 'orcid_send_mail_to_authors_on_publication',
            ],
            self::Plugins => [],
        };
    }
}
