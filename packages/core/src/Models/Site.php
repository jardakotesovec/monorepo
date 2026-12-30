<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\HasSettings;

/** The installation. There is exactly one row. */
final class Site extends Model
{
    use HasSettings;

    protected $table = 'site';

    protected $primaryKey = 'site_id';

    protected function casts(): array
    {
        return [
            'installed_locales' => 'array',
            'supported_locales' => 'array',
            'min_password_length' => 'integer',
        ];
    }

    public static function fields(): array
    {
        return [
            Field::string('title')->localized()->rules('required'),
            Field::html('about')->trusted()->localized(),
            Field::string('contact_name')->localized()->rules('required'),
            Field::string('contact_email')->localized()->rules('required', 'email'),
            Field::html('page_footer')->trusted()->localized(),
            Field::html('privacy_statement')->trusted()->localized(),
            Field::object('page_header_title_image')->localized(),
            Field::object('style_sheet'),
            Field::string('theme_plugin_path')->default(config('pkp.theme')),
            Field::list('sidebar', ['string', 'max:255'])->default([]),
            Field::boolean('enable_announcements')->default(false),
            Field::html('announcements_introduction')->trusted()->localized(),
            Field::integer('num_announcements_homepage')->rules('min:0'),
            Field::list('enable_bulk_emails', ['integer'])->default([])->description('Journals that may send a message to all users of a role.'),

            // Statistics
            Field::boolean('compress_stats_logs')->default(false),
            Field::string('enable_geo_usage_stats')->rules('in:disabled,country,country+region,country+region+city')->default('disabled'),
            Field::boolean('enable_institution_usage_stats')->default(false),
            Field::boolean('keep_daily_usage_stats')->default(false),
            Field::boolean('is_site_sushi_platform')->default(false),
            Field::string('sushi_platform_id')->storedAs('sushiPlatformID')->rules('regex:#^[a-zA-Z0-9._/]{1,17}$#D'),
            Field::boolean('is_sushi_api_public')->default(true),
            Field::string('counter_r5_start_date')->storedAs('counterR5StartDate'),

            // Security
            Field::boolean('password_uncompromised_enabled')->default(false),
            Field::boolean('rate_limit_enabled')->default(true),
            Field::integer('rate_limit_max_attempts')->rules('min:1')->default(5),
            Field::integer('rate_limit_decay_seconds')->rules('min:60')->default(300),

            Field::boolean('disable_shared_reviewer_statistics')->default(false),

            // ORCID
            Field::boolean('orcid_enabled')->default(false),
            Field::string('orcid_api_type')->rules('in:publicProduction,publicSandbox,memberProduction,memberSandbox'),
            Field::string('orcid_client_id'),
            Field::string('orcid_client_secret')->encrypted()->hidden(),
            Field::string('orcid_custom_redirect_base_url')->rules('url:http,https'),

            Field::string('unique_site_id')->hidden(),
        ];
    }

    /**
     * The home page of the site leads to this context, if there is one.
     *
     * @return BelongsTo<Context, $this>
     */
    public function redirectContext(): BelongsTo
    {
        return $this->belongsTo(Context::class, 'redirect_context_id');
    }

    /** Where the address of the site leads at once: to the only context, or to the one that the administrators chose. */
    public function landingContext(): ?Context
    {
        $enabled = Context::query()->where('enabled', true)->limit(2)->get();

        return $enabled->count() === 1
            ? $enabled->first()
            : $this->redirectContext()->where('enabled', true)->first();
    }

    /** For readers. Administrators may not have named the site yet. */
    public function name(): string
    {
        return $this->title->best() ?? __('common.software');
    }

    public static function current(): self
    {
        return app(self::class);
    }

    /** The first day whose usage can be reported to libraries: OJS counts by the rules of COUNTER 5 since 3.4. */
    public function counterStart(): ?string
    {
        return filled($this->counter_r5_start_date) ? $this->counter_r5_start_date : InstalledVersion::firstSince(3, 4)?->date_installed?->toDateString();
    }

    /** @return list<string> how exactly the contexts may record where readers come from */
    public function geoLevels(): array
    {
        return array_values(array_filter(
            ['disabled', 'country', 'country+region', 'country+region+city'],
            fn (string $level) => $level === 'disabled' || str_starts_with($this->enable_geo_usage_stats, $level),
        ));
    }

    /** @return list<string> languages of the pages that belong to no context */
    public function locales(): array
    {
        return array_values(array_unique([$this->primary_locale, ...($this->supported_locales ?? [])]));
    }
}
