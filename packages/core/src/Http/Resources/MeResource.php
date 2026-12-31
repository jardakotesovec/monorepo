<?php

namespace Pkp\Core\Http\Resources;

use BackedEnum;
use Illuminate\Http\Request;
use Pkp\Core\Access\ContextAccess;
use Pkp\Core\Access\ContextPermission;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Auth\Impersonation;
use Pkp\Core\Auth\PasswordConfirmation;
use Pkp\Core\Context\ContextFeatures;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Files\Uploads;
use Pkp\Core\Localization\DateFormats;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use Pkp\Core\Support\CurrentContext;
use Pkp\Core\Website\PrivacyStatement;

/** @mixin User */
final class MeResource extends Resource
{
    public function toArray(Request $request): array
    {
        $context = app(CurrentContext::class)->get();
        $access = $this->resource->accessIn($context);
        $impersonator = app(Impersonation::class)->impersonator();

        return [
            'id' => $this->id,
            'username' => $this->username,
            'name' => $this->resource->name(),
            'email' => $this->email,
            'initials' => $this->resource->initials(),
            /** @var list<string> */
            'locales' => $this->locales ?? [],
            // Whether the administration asks for the password before it lets the user in.
            'mustConfirmPassword' => ! app(PasswordConfirmation::class)->isValid(),
            'mustChangePassword' => (bool) $this->must_change_password,
            'impersonator' => $impersonator ? ['id' => $impersonator->id, 'name' => $impersonator->name(), 'initials' => $impersonator->initials()] : null,
            // Of this context only. The interface decides by permissions; roles are for choosing a start page.
            'isSiteAdmin' => $access->isSiteAdmin,
            /** @var list<string> */
            'roles' => array_map($this->enum(...), $access->roles),
            'permissions' => $this->permissions($access, $context),
            'site' => $this->site(),
            'context' => $context ? $this->context($context) : null,
            'contexts' => $this->contexts()->map(fn (Context $context) => [
                'id' => $context->id,
                'path' => $context->path,
                'name' => (string) $context->name,
                'isEnabled' => $context->enabled,
            ])->values(),
        ];
    }

    /**
     * Accounts are the same in all contexts. Names are written in the languages of the site.
     */
    private function site(): array
    {
        $site = Site::current();

        return [
            'name' => (string) $site->title,
            'url' => url('/'),
            'primaryLocale' => $site->primary_locale,
            'locales' => $languages = $this->languages($site->locales()),
            'formLocales' => $languages,
            'timeZone' => config('app.timezone'),
            'minPasswordLength' => $site->min_password_length,
            'maxUploadSize' => Uploads::maxSize(),
            // The way of a submission. What an application calls its stages is up to it.
            'stages' => array_map(fn (WorkflowStage $stage) => [
                'stage' => $this->enum($stage),
                'label' => $stage->label(),
                'isReview' => $stage->isReview(),
            ], WorkflowStage::configurable()),
            ...$this->dateFormats(DateFormats::of(null)),
        ];
    }

    private function context(Context $context): array
    {
        return [
            'id' => $context->id,
            'path' => $context->path,
            'name' => (string) $context->name,
            'url' => url($context->path),
            'privacyUrl' => PrivacyStatement::of($context)->isEmpty() ? null : url("$context->path/about/privacy"),
            'primaryLocale' => $context->primary_locale,
            'locales' => $this->languages($context->locales()),
            'formLocales' => $this->languages($context->formLocales()),
            'timeZone' => config('app.timezone'),
            ...$this->dateFormats(DateFormats::of($context)),
            // What the forms show in a language for which the context chose none.
            'usualDateFormats' => collect($context->formLocales())->mapWithKeys(fn (string $locale) => [$locale => $this->dateFormats(DateFormats::usual($locale))]),
            'features' => app(ContextFeatures::class)->of($context),
        ];
    }

    /**
     * @param  array{date_short: string, date_long: string, time: string, datetime_short: string, datetime_long: string}  $formats
     * @return array<string, string>
     */
    private function dateFormats(array $formats): array
    {
        return [
            'dateFormatShort' => $formats['date_short'],
            'dateFormatLong' => $formats['date_long'],
            'timeFormat' => $formats['time'],
            'datetimeFormatShort' => $formats['datetime_short'],
            'datetimeFormatLong' => $formats['datetime_long'],
        ];
    }

    /** @return list<string> */
    private function permissions(ContextAccess $access, ?Context $context): array
    {
        $permissions = array_map(fn (BackedEnum $permission) => $permission->value, $access->permissions());

        // Everybody can have them then. The page with the form is a part of the statistics.
        if ($context?->hasPublicCounterReports() && $access->has(ContextPermission::ViewStatistics)) {
            $permissions[] = ContextPermission::ViewCounterReports->value;
        }

        return array_values(array_unique($permissions));
    }

    /**
     * @param  list<string>  $codes
     * @return list<array{code: string, name: string, isRightToLeft: bool}>
     */
    private function languages(array $codes): array
    {
        return array_map(fn (string $code) => [
            'code' => $code,
            'name' => Languages::name($code),
            'isRightToLeft' => Languages::isRightToLeft($code),
        ], $codes);
    }

    /** Contexts to switch to: all for site administrators, else those where the user has a role. */
    private function contexts()
    {
        return Context::query()
            ->unless($this->resource->isSiteAdmin(), fn ($query) => $query->whereIn(ApplicationDefinition::current()->context()->key, $this->resource
                ->memberships()->active()
                ->join('user_groups', 'user_groups.user_group_id', '=', 'user_user_groups.user_group_id')
                ->select('user_groups.context_id')))
            // Every page asks for this list, and a site can have hundreds of them: only their names are read.
            ->with(['settingRows' => fn ($rows) => $rows->where('setting_name', 'name')])
            ->orderBy('seq')
            ->orderBy(ApplicationDefinition::current()->context()->key)
            ->get();
    }
}
