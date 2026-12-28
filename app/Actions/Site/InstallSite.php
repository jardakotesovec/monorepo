<?php

namespace App\Actions\Site;

use App\Enums\Role;
use App\Exceptions\StateConflict;
use App\Installation\ApplicationVersion;
use App\Installation\DefaultText;
use App\Installation\EmailTexts;
use App\Installation\NavigationDefaults;
use App\Models\Site;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Fills an empty database: the site, its administrator and the texts of the emails. */
final readonly class InstallSite
{
    public function __construct(
        private ApplicationVersion $version,
        private EmailTexts $emails,
        private NavigationDefaults $navigation,
    ) {}

    /** @param list<string> $languages besides the primary one */
    public function handle(string $primaryLocale, array $languages, string $username, string $email, #[\SensitiveParameter] string $password): Site
    {
        if (Site::query()->exists()) {
            throw new StateConflict('already_installed', 'This database already has a site.');
        }

        $locales = array_values(array_unique([$primaryLocale, ...$languages]));

        return DB::transaction(function () use ($primaryLocale, $locales, $username, $email, $password) {
            $site = Site::create([
                'primary_locale' => $primaryLocale,
                'installed_locales' => $locales,
                'supported_locales' => $locales,
                'title' => array_fill_keys($locales, __('common.software')),
                'contact_name' => [$primaryLocale => __('common.software')],
                'contact_email' => [$primaryLocale => $email],
                'min_password_length' => 8,
                'unique_site_id' => (string) Str::uuid(),
            ]);

            $this->createAdministrator($locales, $username, $email, $password);
            $this->navigation->create(null);
            $this->emails->install($locales);
            $this->version->record();

            return $site;
        });
    }

    /** @param list<string> $locales */
    private function createAdministrator(array $locales, string $username, string $email, #[\SensitiveParameter] string $password): void
    {
        $user = User::create([
            'username' => $username,
            'password' => $password,
            'email' => $email,
            'date_registered' => now(),
            'date_validated' => now(),
            'given_name' => [$locales[0] => $username],
            'family_name' => [$locales[0] => $username],
        ]);

        $group = UserGroup::create([
            'context_id' => null,
            'role_id' => Role::SiteAdmin,
            'is_default' => true,
            'permit_settings' => true,
            'name' => DefaultText::in($locales, 'default.groups.name.siteAdmin'),
            'name_plural' => DefaultText::in($locales, 'default.groups.plural.siteAdmin'),
        ]);

        $group->memberships()->create(['user_id' => $user->id, 'date_start' => now()]);
    }
}
