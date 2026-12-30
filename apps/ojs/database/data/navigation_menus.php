<?php

use App\Website\MenuItems\ArchiveItem;
use App\Website\MenuItems\CurrentIssueItem;
use Pkp\Core\Enums\NavigationMenuItemType as Type;

/*
| The menus of the site and of a new journal, by the area of the theme they
| appear in, and the items that are in no menu at first.
|
| An item is a type, or the name of a MenuItemType of the application, and the key of its title. The menu of the area "user" is
| the only one of the site.
*/

return [
    'menus' => [
        'user' => [
            'title' => 'User Navigation Menu',
            'items' => [
                [Type::Register, 'navigation.register'],
                [Type::Login, 'navigation.login'],
                [Type::Dashboard, '{$loggedInUsername}', [
                    [Type::Dashboard, 'navigation.dashboard'],
                    [Type::Profile, 'common.viewProfile'],
                    [Type::Administration, 'navigation.admin'],
                    [Type::Logout, 'user.logOut'],
                ]],
            ],
        ],
        'primary' => [
            'title' => 'Primary Navigation Menu',
            'items' => [
                [Type::Home, 'navigation.home'],
                [CurrentIssueItem::NAME, 'navigation.current'],
                [ArchiveItem::NAME, 'navigation.archives'],
                [Type::Announcements, 'manager.announcements'],
                [Type::About, 'navigation.about', [
                    [Type::About, 'about.aboutContext'],
                    [Type::Submissions, 'about.submissions'],
                    [Type::Masthead, 'common.editorialMasthead'],
                    [Type::Privacy, 'manager.setup.privacyStatement'],
                    [Type::Contact, 'about.contact'],
                ]],
            ],
        ],
    ],

    'unused' => [
        [Type::Search, 'common.search'],
    ],
];
