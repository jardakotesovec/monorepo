<?php

namespace App\Website;

use App\Auth\Impersonation;
use App\Auth\StartPage;
use App\Enums\NavigationMenuItemType as Type;
use App\Enums\PublishingMode;
use App\Models\Journal;
use App\Models\NavigationMenu;
use App\Models\NavigationMenuItem;
use App\Models\NavigationMenuItemAssignment;
use App\Models\Site;
use App\Models\User;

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
    public function in(string $area, Journal|Site $owner, ?User $reader): array
    {
        $menu = NavigationMenu::query()->ofOwner($owner)->where('area_name', $area)->with('assignments.item')->first();

        return $menu === null ? [] : $this->entries($menu, null, $owner, $reader);
    }

    /**
     * All menus at once, with the same number of queries as one.
     *
     * @return array<string, list<MenuEntry>> by area
     */
    public function all(Journal|Site $owner, ?User $reader): array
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
    private function entries(NavigationMenu $menu, ?NavigationMenuItemAssignment $below, Journal|Site $owner, ?User $reader): array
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
    private function url(NavigationMenuItem $item, Journal|Site $owner, ?User $reader): ?string
    {
        $type = $item->builtInType();

        if ($type === null) {
            return $this->types->ofPlugin((string) $item->type)?->url($item, $owner, $reader);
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

    private function isShown(Type $type, Journal|Site $owner, ?User $reader): bool
    {
        $journal = $owner instanceof Journal ? $owner : null;

        return match ($type) {
            Type::Announcements => $owner->enable_announcements,
            Type::Privacy => ! PrivacyStatement::of($owner)->isEmpty(),
            Type::Contact => filled($journal?->mailing_address) || filled($journal?->contact_name),
            Type::CurrentIssue, Type::Archives => $journal !== null && $journal->publishing_mode !== PublishingMode::None,
            Type::Subscriptions => $journal?->publishing_mode === PublishingMode::Subscription,
            Type::MySubscriptions => $reader !== null && $journal?->publishing_mode === PublishingMode::Subscription,
            Type::Login => $reader === null,
            Type::Register => $reader === null && ! $journal?->disable_user_reg,
            Type::Logout, Type::Profile, Type::Dashboard => $reader !== null,
            Type::Administration => $reader?->isSiteAdmin() ?? false,
            default => $journal !== null || $type->isForSite(),
        };
    }

    /** For people without work in the journal, and for all on the pages of the site, it is their profile. */
    private function dashboard(Journal|Site $owner, User $reader): string
    {
        return $owner instanceof Journal && StartPage::dashboard($reader, $owner) !== null
            ? StartPage::of($reader, $owner)
            : $this->page($owner, 'user/profile');
    }

    private function page(Journal|Site $owner, string $path, string $query = ''): string
    {
        $address = $owner instanceof Site && $path === '' ? url('/') : url(rtrim(($owner instanceof Journal ? $owner->path : 'index')."/$path", '/'));
        parse_str(ltrim($query, '?&'), $parameters);

        return $parameters === [] ? $address : "$address?".http_build_query($parameters);
    }
}
