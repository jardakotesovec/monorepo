<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Files\WebsiteFiles;
use Pkp\Core\Models\Site;

/** @mixin Site */
final class SiteResource extends Resource
{
    /** What administrators can change. The theme and the languages have addresses of their own. */
    public const array FIELDS = [
        'title', 'about', 'contact_name', 'contact_email', 'privacy_statement', 'page_footer', 'sidebar',
        'enable_announcements', 'announcements_introduction', 'num_announcements_homepage',
        'enable_bulk_emails', 'disable_shared_reviewer_statistics',
        'compress_stats_logs', 'enable_geo_usage_stats', 'enable_institution_usage_stats', 'keep_daily_usage_stats',
        'is_site_sushi_platform', 'sushi_platform_id', 'is_sushi_api_public',
        'password_uncompromised_enabled', 'rate_limit_enabled', 'rate_limit_max_attempts', 'rate_limit_decay_seconds',
        'orcid_enabled', 'orcid_api_type', 'orcid_client_id', 'orcid_custom_redirect_base_url',
    ];

    public function toArray(Request $request): array
    {
        $files = app(WebsiteFiles::class);

        return [
            ...$this->fields(self::FIELDS),
            'pageHeaderTitleImage' => (object) $files->describe($this->resource, 'page_header_title_image'),
            'styleSheet' => $files->describe($this->resource, WebsiteFiles::STYLE_SHEET),
            'minPasswordLength' => $this->min_password_length,
            'redirectContextId' => $this->redirect_context_id,
            'hasOrcidClientSecret' => filled($this->orcid_client_secret),
            'primaryLocale' => $this->primary_locale,
            'locales' => $this->locales(),
        ];
    }
}
