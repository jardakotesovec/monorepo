<?php

use Pkp\Core\Tests\Upgrade\Before\Rows;

/* What a journal, a press and a server have alike. */

return function (Rows $rows): void {
    $rows->context([
        'about' => ['en' => '<p>About us, with a <a href="https://pkp.sfu.ca">link</a>.</p>', 'fr_CA' => '<p>À propos de nous.</p>'],
        'additionalHomeContent' => ['en' => '<p>More on the home page.</p>', 'fr_CA' => '<p>Encore plus.</p>'],
        'announcementsIntroduction' => ['en' => '<p>What is new.</p>'],
        'contactPhone' => '604 555 0100',
        'contactAffiliation' => ['en' => 'Public Knowledge Project'],
        'contactTitle' => ['en' => 'Editor in chief'],
        'copyrightNotice' => ['en' => '<p>Authors keep the copyright.</p>'],
        'country' => 'CA',
        'currency' => 'CAD',
        'description' => ['en' => '<p>A description in <em>two</em> languages.</p>', 'fr_CA' => '<p>Une description.</p>'],
        'doiPrefix' => '10.1234',
        'doiSuffixType' => 'default',
        'editorialHistory' => ['en' => '<p>Founded in 1998.</p>'],
        'enableAnnouncements' => 1,
        'enableDois' => 1,
        'enableInstitutionUsageStats' => 1,
        'homepageImage' => ['en' => ['name' => 'home.png', 'uploadName' => 'homepageImage_en.png', 'width' => 600, 'height' => 200, 'dateUploaded' => '2026-01-05 10:00:00', 'altText' => 'The library']],
        'licenseUrl' => 'https://creativecommons.org/licenses/by/4.0',
        'numAnnouncementsHomepage' => 2,
        'pageFooter' => ['en' => '<p>The end of <strong>every</strong> page.</p>'],
        'supportPhone' => '604 555 0101',
    ]);
    $rows->picture('homepageImage_en.png', 600, 200);

    // Fixed, as the upgrade writes today's date.
    $rows->table('site_settings')->where('setting_name', 'counterR5StartDate')->update(['setting_value' => '2026-01-01']);
    $rows->table('site_settings')->where('setting_name', 'enableInstitutionUsageStats')->update(['setting_value' => '1']);
    $rows->table('site_settings')->insert(['setting_name' => 'title', 'locale' => 'en', 'setting_value' => 'Site of PKP']);
    $rows->table('site_settings')->insert(['setting_name' => 'about', 'locale' => 'en', 'setting_value' => '<p>About the site.</p>']);

    $type = $rows->insert('announcement_types', 'type_id', ['context_id' => Rows::CONTEXT]);
    $rows->settings('announcement_type_settings', $type, ['name' => ['en' => 'Calls']]);

    foreach ([
        ['2026-02-01 09:00:00', null, ['en' => 'We are open', 'fr_CA' => 'Nous sommes ouverts'], ['en' => '<p>Send us your work.</p>']],
        ['2026-03-01 09:00:00', null, ['en' => 'Call for papers'], ['en' => '<p>Until the summer.</p>']],
        ['2026-01-01 09:00:00', '2026-01-31', ['en' => 'This is over'], ['en' => '<p>Nobody sees it.</p>']],
    ] as [$posted, $expires, $title, $text]) {
        $announcement = $rows->insert('announcements', 'announcement_id', [
            'assoc_type' => $rows->contextType(), 'assoc_id' => Rows::CONTEXT, 'type_id' => $type, 'date_expire' => $expires, 'date_posted' => $posted,
        ]);
        $rows->settings('announcement_settings', $announcement, ['title' => $title, 'descriptionShort' => $text, 'description' => $text]);
    }

    $highlight = $rows->insert('highlights', 'highlight_id', ['context_id' => Rows::CONTEXT, 'sequence' => 1, 'url' => 'https://pkp.sfu.ca']);
    $rows->settings('highlight_settings', $highlight, [
        'title' => ['en' => 'A highlight'], 'description' => ['en' => '<p>Look at this.</p>'], 'urlText' => ['en' => 'Read more'],
    ]);

    $page = $rows->insert('navigation_menu_items', 'navigation_menu_item_id', ['context_id' => Rows::CONTEXT, 'path' => 'our-page', 'type' => 'NMI_TYPE_CUSTOM']);
    $rows->settings('navigation_menu_item_settings', $page, ['title' => ['en' => 'Our page', 'fr_CA' => 'Notre page'], 'content' => ['en' => '<p>A page of our own.</p>', 'fr_CA' => '<p>Notre page.</p>']]);
    $rows->table('navigation_menu_item_assignments')->insert([
        'navigation_menu_id' => $rows->table('navigation_menus')->where(['context_id' => Rows::CONTEXT, 'area_name' => 'primary'])->value('navigation_menu_id'),
        'navigation_menu_item_id' => $page,
        'seq' => 20,
    ]);

    // With the same number for two, each database names them in an order of its own.
    foreach ($rows->table('authors')->orderBy('publication_id')->orderBy('seq')->orderBy('author_id')->get()->groupBy('publication_id') as $authors) {
        foreach ($authors->values() as $number => $author) {
            $rows->table('authors')->where('author_id', $author->author_id)->update(['seq' => $number]);
        }
    }
};
