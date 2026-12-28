<?php

namespace App\Enums;

/** What an item of a menu leads to, stored in navigation_menu_items.type. */
enum NavigationMenuItemType: string
{
    case Home = 'NMI_TYPE_HOME';
    case About = 'NMI_TYPE_ABOUT';
    case Submissions = 'NMI_TYPE_SUBMISSIONS';
    case Masthead = 'NMI_TYPE_MASTHEAD';
    case Contact = 'NMI_TYPE_CONTACT';
    case Announcements = 'NMI_TYPE_ANNOUNCEMENTS';
    case Privacy = 'NMI_TYPE_PRIVACY';
    case Search = 'NMI_TYPE_SEARCH';
    case CurrentIssue = 'NMI_TYPE_CURRENT';
    case Archives = 'NMI_TYPE_ARCHIVES';
    case Subscriptions = 'NMI_TYPE_SUBSCRIPTIONS';

    /** A page written by the managers, at the path of the item. */
    case Custom = 'NMI_TYPE_CUSTOM';

    /** An address on another website. */
    case RemoteUrl = 'NMI_TYPE_REMOTE_URL';

    case Register = 'NMI_TYPE_USER_REGISTER';
    case Login = 'NMI_TYPE_USER_LOGIN';
    case Logout = 'NMI_TYPE_USER_LOGOUT';
    case Dashboard = 'NMI_TYPE_USER_DASHBOARD';
    case Profile = 'NMI_TYPE_USER_PROFILE';
    case MySubscriptions = 'NMI_TYPE_MY_SUBSCRIPTIONS';
    case Administration = 'NMI_TYPE_ADMINISTRATION';

    /** Translation key of the title that an item has if the managers gave none. */
    public function title(): string
    {
        return match ($this) {
            self::Home => 'navigation.home',
            self::About => 'navigation.about',
            self::Submissions => 'about.submissions',
            self::Masthead => 'common.editorialMasthead',
            self::Contact => 'about.contact',
            self::Announcements => 'announcement.announcements',
            self::Privacy => 'manager.setup.privacyStatement',
            self::Search => 'common.search',
            self::CurrentIssue => 'editor.issues.currentIssue',
            self::Archives => 'navigation.archives',
            self::Subscriptions => 'navigation.subscriptions',
            self::Custom => 'manager.navigationMenus.customPage',
            self::RemoteUrl => 'manager.navigationMenus.remoteUrl',
            self::Register => 'navigation.register',
            self::Login => 'navigation.login',
            self::Logout => 'user.logOut',
            self::Dashboard => 'navigation.dashboard',
            self::Profile => 'common.viewProfile',
            self::MySubscriptions => 'user.subscriptions.mySubscriptions',
            self::Administration => 'navigation.admin',
        };
    }

    /** Translation key. */
    public function description(): string
    {
        return 'manager.navigationMenus.'.match ($this) {
            self::Masthead => 'editorialMasthead',
            self::CurrentIssue => 'current',
            self::Privacy => 'privacyStatement',
            self::Custom => 'customPage',
            self::Logout => 'logOut',
            default => lcfirst($this->name),
        }.'.description';
    }

    /** Translation key of when readers see the item. Null if always. */
    public function condition(): ?string
    {
        $condition = match ($this) {
            self::Contact => 'contact',
            self::Announcements => 'announcements',
            self::Privacy => 'privacyStatement',
            self::Subscriptions => 'subscriptions',
            self::MySubscriptions => 'mySubscriptions',
            self::Administration => 'administration',
            self::Login, self::Register => 'loggedIn',
            self::Logout, self::Dashboard, self::Profile => 'loggedOut',
            default => null,
        };

        return $condition === null ? null : "manager.navigationMenus.$condition.conditionalWarning";
    }

    /** Whether the site has it too, not only journals. */
    public function isForSite(): bool
    {
        return ! in_array($this, [
            self::About, self::Submissions, self::Masthead, self::Contact,
            self::CurrentIssue, self::Archives, self::Subscriptions, self::MySubscriptions,
        ], true);
    }

    /** The page below the address of the journal or the site. Null if it depends on the item or the reader. */
    public function path(): ?string
    {
        return match ($this) {
            self::Home => '',
            self::About => 'about',
            self::Submissions => 'about/submissions',
            self::Masthead => 'about/editorialMasthead',
            self::Contact => 'about/contact',
            self::Announcements => 'announcement',
            self::Privacy => 'about/privacy',
            self::Search => 'search',
            self::CurrentIssue => 'issue/current',
            self::Archives => 'issue/archive',
            self::Subscriptions => 'about/subscriptions',
            self::Register => 'user/register',
            self::Login => 'login',
            self::Logout => 'logout',
            self::Profile => 'user/profile',
            self::MySubscriptions => 'user/subscriptions',
            self::Administration, self::Dashboard, self::Custom, self::RemoteUrl => null,
        };
    }
}
