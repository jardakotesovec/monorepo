<?php

namespace Pkp\Core\Context;

/**
 * The groups of settings that all applications have. One that has more fields in them or further groups adds these:
 *
 *     array_merge_recursive(CommonSettings::fields(), ['masthead' => ['online_issn'], 'archiving' => ['enable_lockss']])
 */
final class CommonSettings
{
    /** @return array<string, list<string>> as SettingsGroups::fields() */
    public static function fields(): array
    {
        return [
            'masthead' => ['name', 'acronym', 'country', 'description', 'about', 'editorial_history'],
            'contact' => [
                'contact_name', 'contact_email', 'contact_phone', 'contact_affiliation', 'mailing_address',
                'support_name', 'support_email', 'support_phone',
            ],
            'appearance' => [
                'page_header_logo_image', 'homepage_image', 'favicon', 'context_thumbnail', 'style_sheet',
                'sidebar', 'page_footer', 'additional_home_content',
            ],
            'editorialMasthead' => ['masthead_user_group_ids', 'enable_enrollment_masthead', 'enable_enrollment_masthead_reviewers'],
            'information' => ['reader_information', 'author_information', 'librarian_information'],
            'privacy' => ['privacy_statement'],
            'lists' => ['items_per_page'],
            'dates' => ['date_format_short', 'date_format_long', 'time_format', 'datetime_format_short', 'datetime_format_long'],
            'announcements' => ['enable_announcements', 'announcements_introduction', 'num_announcements_homepage'],
            'comments' => ['enable_public_comments'],
            'submission' => [
                'disable_submissions', 'author_guidelines', 'submission_checklist', 'copyright_notice', 'begin_submission_help',
                'upload_files_help', 'contributors_help', 'details_help', 'for_the_editors_help', 'review_help',
            ],
            'metadata' => [
                'keywords', 'subjects', 'disciplines', 'agencies', 'citations', 'data_citations', 'funders', 'coverage', 'rights',
                'source', 'type', 'data_availability', 'funding_statement', 'plain_language_summary', 'citations_metadata_lookup',
                'funder_grant_validation', 'enable_publisher_id', 'submit_with_categories', 'require_author_competing_interests',
            ],
            'review' => [
                'default_review_mode', 'default_review_public_visibility', 'num_weeks_per_response', 'num_weeks_per_review',
                'num_reviews_per_submission', 'num_days_before_review_response_reminder_due', 'num_days_after_review_response_reminder_due',
                'num_days_before_review_submit_reminder_due', 'num_days_after_review_submit_reminder_due', 'review_guidelines',
                'competing_interests', 'restrict_reviewer_file_access', 'reviewer_access_keys_enabled',
                'show_ensuring_link', 'reviewer_suggestion_enabled',
            ],
            'emails' => [
                'email_signature', 'envelope_sender', 'submission_acknowledgement', 'copy_submission_ack_primary_contact',
                'copy_submission_ack_address', 'notify_all_authors', 'editorial_stats_email', 'disable_bulk_email_user_groups',
            ],
            'license' => ['copyright_holder_type', 'copyright_holder_other', 'license_url', 'license_terms'],
            'dois' => [
                'enable_dois', 'doi_prefix', 'doi_suffix_type', 'doi_publication_suffix_pattern', 'doi_representation_suffix_pattern',
                'doi_creation_time', 'enabled_doi_types', 'doi_versioning', 'registration_agency', 'automatic_doi_deposit',
            ],
            'indexing' => ['search_description', 'custom_headers'],
            'access' => ['disable_user_reg', 'restrict_site_access', 'open_access_policy'],
            'payments' => ['currency'],
            'statistics' => ['enable_geo_usage_stats', 'enable_institution_usage_stats', 'is_sushi_api_public'],
            'orcid' => [
                'orcid_enabled', 'orcid_api_type', 'orcid_client_id', 'orcid_client_secret', 'orcid_city',
                'orcid_log_level', 'orcid_send_mail_to_authors_on_publication',
            ],
            SettingsGroup::PLUGINS => [],
        ];
    }
}
