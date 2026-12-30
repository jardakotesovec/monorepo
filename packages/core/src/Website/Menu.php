<?php

namespace Pkp\Core\Website;

use Pkp\Core\Auth\Impersonation;
use Pkp\Core\Auth\StartPage;
use Pkp\Core\Enums\NavigationMenuItemType as Type;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\NavigationMenu;
use Pkp\Core\Models\NavigationMenuItem;
use Pkp\Core\Models\NavigationMenuItemAssignment;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;

/** The menus of the website for one reader: only what leads somewhere for them. */
final readonly class Menu
{
    public function __construct(
        private MenuItemTypes $types,
        private Impersonation $impersonation,
    ) {}

    /**
     * @param  string  $area  of the theme, e.g. "primary"
     * @return list<MenuEntry> the first level
     */
    public function in(string $area, Context|Site $owner, ?User $reader): array
    {
        $menu = NavigationMenu::query()->ofOwner($owner)->where('area_name', $area)->with('assignments.item')->first();

        return $menu === null ? [] : $this->entries($menu, null, $owner, $reader);
    }

    /**
     * All menus at once, with the same number of queries as one.
     *
     * @return array<string, list<MenuEntry>> by area
     */
    public function all(Context|Site $owner, ?User $reader): array
    {
        return NavigationMenu::query()
            ->ofOwner($owner)
            ->where('area_name', '!=', '')
            ->with('assignments.item')
            ->get()
            ->mapWithKeys(fn (NavigationMenu $menu) => [$menu->area_name => $this->entries($menu, null, $owner, $reader)])
            ->all();
    }

    /** @return list<MenuEntry> */
    private function entries(NavigationMenu $menu, ?NavigationMenuItemAssignment $below, Context|Site $owner, ?User $reader): array
    {
        $entries = [];

        foreach ($menu->entries($below) as $assignment) {
            if (($url = $this->url($assignment->item, $owner, $reader)) !== null) {
                $entries[] = new MenuEntry(
                    $this->title($assignment->item, $reader),
                    $url,
                    $assignment->item->type,
                    // Menus have two levels. An item can be below itself, so there is no going deeper.
                    $below === null ? $this->entries($menu, $assignment, $owner, $reader) : [],
                );
            }
        }

        return $entries;
    }

    private function title(NavigationMenuItem $item, ?User $reader): string
    {
        return $item->builtInType() === Type::Logout && $this->impersonation->impersonatorId() !== null
            ? __('user.logOutAs', ['username' => $reader?->username])
            : $item->displayTitle($reader);
    }

    /** Null if the item is not for this reader, or leads nowhere at present. */
    private function url(NavigationMenuItem $item, Context|Site $owner, ?User $reader): ?string
    {
        $type = $item->builtInType();

        if ($type === null) {
            $address = $this->types->named((string) $item->type)?->url($item, $owner, $reader);

            return $address === null ? null : $this->withQuery($address, (string) $item->query_params->best());
        }

        if (! $this->isShown($type, $owner, $reader)) {
            return null;
        }

        return match ($type) {
            Type::RemoteUrl => $item->remote_url->best(),
            Type::Custom => filled($item->path) ? $this->page($owner, $item->path) : null,
            Type::Administration => url('index/admin'),
            Type::Dashboard => $this->dashboard($owner, $reader),
            Type::Logout => $this->page($owner, $this->impersonation->impersonatorId() === null ? 'logout' : 'login/signOutAsUser'),
            default => $this->page($owner, (string) $type->path(), (string) $item->query_params->best()),
        };
    }

    private function isShown(Type $type, Context|Site $owner, ?User $reader): bool
    {
        $context = $owner instanceof Context ? $owner : null;

        return match ($type) {
            Type::Announcements => $owner->enable_announcements,
            Type::Privacy => ! PrivacyStatement::of($owner)->isEmpty(),
            Type::Contact => filled($context?->mailing_address) || filled($context?->contact_name),
            Type::Login => $reader === null,
            Type::Register => $reader === null && ! $context?->disable_user_reg,
            Type::Logout, Type::Profile, Type::Dashboard => $reader !== null,
            Type::Administration => $reader?->isSiteAdmin() ?? false,
            default => $context !== null || $type->isForSite(),
        };
    }

    /** For people without work in the context, and for all on the pages of the site, it is their profile. */
    private function dashboard(Context|Site $owner, User $reader): string
    {
        return $owner instanceof Context && StartPage::dashboard($reader, $owner) !== null
            ? StartPage::of($reader, $owner)
            : $this->page($owner, 'user/profile');
    }

    private function page(Context|Site $owner, string $path, string $query = ''): string
    {
        $address = $owner instanceof Site && $path === '' ? url('/') : url(rtrim(($owner instanceof Context ? $owner->path : 'index')."/$path", '/'));

        return $this->withQuery($address, $query);
    }

    private function withQuery(string $address, string $query): string
    {
        parse_str(ltrim($query, '?&'), $parameters);

        return $parameters === [] ? $address : "$address?".http_build_query($parameters);
    }
}
