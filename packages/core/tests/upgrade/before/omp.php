<?php

use Pkp\Core\Tests\Upgrade\Before\Rows;

/*
| A book with everything that can be sold: submission 14 with codes, markets, rights, dates, DOIs of all kinds, files for
| sale and a second version. Beside it a plain one (5), one with a date in the future (4), series, and what the press shows
| first. The codes are those of ONIX.
*/

return function (Rows $rows): void {
    $rows->context([
        'catalogSortOption' => 'title-ASC',
        'codeType' => '01',
        'codeValue' => 'PKP-CA',
        'displayFeaturedBooks' => 1,
        'displayNewReleases' => 1,
        'enabledDoiTypes' => ['publication', 'chapter', 'representation', 'file'],
        'enablePublisherId' => ['publication', 'chapter', 'representation', 'file'],
        'location' => 'Vancouver',
        'paymentPluginName' => 'ManualPayment',
        'paymentsEnabled' => 1,
        'publisher' => 'Public Knowledge Project',
        'sidebar' => ['browseblockplugin', 'informationblockplugin', 'languagetoggleblockplugin'],
    ]);
    $rows->plugin('manualpayment', ['manualInstructions' => 'Send the money to 123 456th Street.']);
    $rows->plugin('defaultthemeplugin', [
        'baseColour' => '#8C1D40',
        'displayStats' => 'bar',
        'showCatalogSeriesListing' => 'true',
        'showDescriptionInPressIndex' => 'true',
        'typography' => 'lora',
    ]);

    $category = $rows->insert('categories', 'category_id', ['context_id' => Rows::CONTEXT, 'path' => 'science']);
    $rows->settings('category_settings', $category, ['title' => ['en' => 'Science', 'fr_CA' => 'Sciences'], 'description' => ['en' => '<p>All of science.</p>'], 'sortOption' => 'title-ASC']);
    $below = $rows->insert('categories', 'category_id', ['context_id' => Rows::CONTEXT, 'path' => 'robots', 'parent_id' => $category]);
    $rows->settings('category_settings', $below, ['title' => ['en' => 'Robots'], 'sortOption' => 'title-ASC']);

    // Series 5 is Psychology, 3 is History.
    $rows->table('series')->where('series_id', 5)->update(['featured' => 1]);
    $rows->settings('series_settings', 5, [
        'description' => ['en' => '<p>Books about the mind.</p>'], 'prefix' => ['en' => 'The'], 'subtitle' => ['en' => 'Mind and Machine'],
        'onlineIssn' => '0378-5955', 'printIssn' => '0317-8471', 'sortOption' => 'seriesPosition-DESC',
    ]);
    $rows->table('series_categories')->insert(['series_id' => 5, 'category_id' => $category]);

    // The rich book, before it is copied into its second version.
    $rows->table('publications')->where('publication_id', 14)->update(['series_position' => 'Volume 2', 'url_path' => 'bricks', 'date_published' => '2026-02-10']);
    $rows->picture('bricks.png', 300, 400);
    $rows->picture('bricks_t.png', 75, 100);
    $rows->settings('publication_settings', 14, [
        'chapterLicenseUrl' => 'https://creativecommons.org/licenses/by-nc/4.0',
        'coverImage' => ['en' => ['uploadName' => 'bricks.png', 'dateUploaded' => '2026-01-05 10:00:00', 'altText' => 'A robot made of bricks']],
        'coverage' => ['en' => 'Canada'],
        'licenseUrl' => 'https://creativecommons.org/licenses/by/4.0',
        'pub-id::publisher-id' => 'book-14',
        'rights' => ['en' => 'All rights of the authors'],
        'subtitle' => ['en' => 'With 40 Pictures'],
        'title' => ['fr_CA' => 'Des briques aux cerveaux'],
    ]);
    $rows->settings('submission_settings', 14, [
        'audience' => '05', 'audienceRangeQualifier' => '11', 'audienceRangeFrom' => '15', 'audienceRangeTo' => '18', 'audienceRangeExact' => '',
        'enableChapterPublicationDates' => 1,
    ]);
    $rows->table('publication_categories')->insert(['publication_id' => 14, 'category_id' => $below]);
    $rows->vocabulary('submissionKeyword', 14, ['en' => ['robots', 'cognition'], 'fr_CA' => ['robots']]);
    $rows->vocabulary('submissionSubject', 14, ['en' => ['Psychology']]);
    $rows->table('citations')->insert([
        ['publication_id' => 14, 'raw_citation' => 'Braitenberg, V. (1984). Vehicles. MIT Press. https://doi.org/10.1234/vehicles', 'seq' => 1],
        ['publication_id' => 14, 'raw_citation' => 'Clark, A. (1997). Being There. MIT Press.', 'seq' => 2],
    ]);
    $rows->settings('author_settings', 45, [
        'biography' => ['en' => '<p>Teaches in Athabasca.</p>'], 'country' => 'CA', 'orcid' => 'https://orcid.org/0000-0002-1825-0097', 'orcidIsVerified' => 1, 'url' => 'https://example.org/mdawson',
    ]);
    $affiliation = $rows->insert('author_affiliations', 'author_affiliation_id', ['author_id' => 45]);
    $rows->settings('author_affiliation_settings', $affiliation, ['name' => ['en' => 'Athabasca University']]);

    // Chapters 54 to 57: one with an address, a DOI and a licence of its own.
    $rows->settings('submission_chapter_settings', 54, [
        'abstract' => ['en' => '<p>Who controls whom?</p>'], 'datePublished' => '2026-01-20', 'isPageEnabled' => 1,
        'licenseUrl' => 'https://creativecommons.org/licenses/by-nc-nd/4.0', 'pages' => '1-32', 'pub-id::publisher-id' => 'chapter-54', 'subtitle' => ['en' => 'A Question'],
    ]);
    $rows->settings('submission_chapter_settings', 55, ['pages' => '33-60']);

    $rows->table('publication_formats')->where('publication_format_id', 2)->update([
        'product_composition_code' => '00', 'product_form_detail_code' => 'E107', 'product_availability_code' => '20', 'technical_protection_code' => '00',
        'file_size' => '12', 'front_matter' => '10', 'back_matter' => '24', 'country_manufacture_code' => 'CA', 'imprint' => 'PKP Books', 'url_path' => 'pdf',
    ]);
    $rows->settings('publication_format_settings', 2, ['name' => ['fr_CA' => 'PDF en français'], 'pub-id::publisher-id' => 'format-2']);
    $paper = $rows->insert('publication_formats', 'publication_format_id', [
        'publication_id' => 14, 'physical_format' => 1, 'entry_key' => 'BC', 'seq' => 2, 'is_approved' => 1, 'is_available' => 1,
        'height' => '229', 'height_unit_code' => 'mm', 'width' => '152', 'width_unit_code' => 'mm', 'thickness' => '18', 'thickness_unit_code' => 'mm', 'weight' => '450', 'weight_unit_code' => 'gr',
        'product_composition_code' => '00', 'product_availability_code' => '21', 'returnable_indicator_code' => 'Y', 'front_matter' => '10', 'back_matter' => '24',
    ]);
    $rows->settings('publication_format_settings', $paper, ['name' => ['en' => 'Paperback']]);
    $elsewhere = $rows->insert('publication_formats', 'publication_format_id', [
        'publication_id' => 14, 'physical_format' => 0, 'entry_key' => 'DA', 'seq' => 3, 'is_approved' => 1, 'is_available' => 1, 'remote_url' => 'https://example.org/bricks',
    ]);
    $rows->settings('publication_format_settings', $elsewhere, ['name' => ['en' => 'At a partner']]);

    $agent = $rows->insert('representatives', 'representative_id', [
        'submission_id' => 14, 'role' => '08', 'representative_id_type' => '06', 'representative_id_value' => '0614141000012',
        'name' => 'Agents of Vancouver', 'phone' => '604 555 0110', 'email' => 'agent@mailinator.com', 'url' => 'https://example.org/agent', 'is_supplier' => 0,
    ]);
    $supplier = $rows->insert('representatives', 'representative_id', [
        'submission_id' => 14, 'role' => '02', 'name' => 'Books by Bicycle', 'phone' => '604 555 0111', 'email' => 'supplier@mailinator.com', 'is_supplier' => 1,
    ]);

    foreach ([2 => '9780306406157', $paper => '9781861972712'] as $format => $isbn) {
        $rows->table('identification_codes')->insert([
            ['publication_format_id' => $format, 'code' => '15', 'value' => $isbn],
            ['publication_format_id' => $format, 'code' => '01', 'value' => "PKP-$format"],
        ]);
        $rows->table('publication_dates')->insert([
            ['publication_format_id' => $format, 'role' => '01', 'date_format' => '00', 'date' => '20260210'],
            ['publication_format_id' => $format, 'role' => '11', 'date_format' => '05', 'date' => '2025'],
        ]);
        $rows->table('sales_rights')->insert([
            ['publication_format_id' => $format, 'type' => '01', 'row_setting' => 0, 'countries_included' => serialize(['CA', 'US']), 'countries_excluded' => serialize([]), 'regions_included' => serialize([]), 'regions_excluded' => serialize(['CA-QC'])],
            ['publication_format_id' => $format, 'type' => '03', 'row_setting' => 1, 'countries_included' => serialize([]), 'countries_excluded' => serialize([]), 'regions_included' => serialize([]), 'regions_excluded' => serialize([])],
        ]);
        $market = ['publication_format_id' => $format, 'market_date_role' => '01', 'market_date_format' => '00', 'market_date' => '20260210', 'price_type_code' => '02', 'tax_rate_code' => 'S', 'tax_type_code' => '02', 'regions_included' => serialize([]), 'regions_excluded' => serialize([])];
        $rows->table('markets')->insert([
            [...$market, 'countries_included' => serialize(['CA']), 'countries_excluded' => serialize([]), 'price' => '29.95', 'discount' => '10', 'currency_code' => 'CAD', 'agent_id' => $agent, 'supplier_id' => $supplier],
            [...$market, 'countries_included' => serialize(['DE', 'FR']), 'countries_excluded' => serialize(['CH']), 'price' => '24.00', 'discount' => null, 'currency_code' => 'EUR', 'agent_id' => 0, 'supplier_id' => $supplier],
        ]);
    }

    // File 75 costs something and was bought by "gfavio", 76 is there and cannot be had, the others are free.
    $rows->table('submission_files')->where('submission_file_id', 75)->update(['sales_type' => 'directSales', 'direct_sales_price' => '9.99']);
    $rows->table('submission_files')->where('submission_file_id', 76)->update(['sales_type' => 'notAvailable', 'direct_sales_price' => null]);
    $rows->table('completed_payments')->insert([
        'timestamp' => '2026-03-04 12:00:00', 'payment_type' => 1, 'context_id' => Rows::CONTEXT, 'assoc_id' => '75', 'amount' => 9.99, 'currency_code_alpha' => 'CAD', 'payment_method_plugin_name' => 'ManualPayment',
        'user_id' => $rows->table('users')->where('username', 'gfavio')->value('user_id'),
    ]);

    $rows->doi('publications', 'publication_id', 14, 'jpk.14', 3);
    $rows->doi('submission_chapters', 'chapter_id', 54, 'jpk.14.c54');
    $rows->doi('publication_formats', 'publication_format_id', 2, 'jpk.14.2');
    $rows->doi('submission_files', 'submission_file_id', 73, 'jpk.14.2.73');

    // Its second version, as 3.6 makes it: copies of everything, which know what they were copied from.
    $version = $rows->copy('publications', 'publication_id', 14, [
        'version_major' => 2, 'source_publication_id' => 14, 'created_at' => '2026-04-01 08:00:00', 'date_published' => '2026-04-15', 'last_modified' => '2026-04-15 08:00:00',
    ], 'publication_settings');
    $rows->settings('publication_settings', $version, ['title' => ['en' => 'From Bricks to Brains, Revised'], 'summaryOfChanges' => ['en' => '<p>Two chapters were corrected.</p>']]);
    $rows->table('publication_categories')->insert(['publication_id' => $version, 'category_id' => $below]);
    $rows->vocabulary('submissionKeyword', $version, ['en' => ['robots', 'cognition'], 'fr_CA' => ['robots']]);
    $rows->table('citations')->insert(['publication_id' => $version, 'raw_citation' => 'Clark, A. (1997). Being There. MIT Press.', 'seq' => 1]);
    $authors = $chapters = [];

    foreach ([45, 46, 47] as $author) {
        $authors[$author] = $rows->copy('authors', 'author_id', $author, ['publication_id' => $version], 'author_settings');

        foreach ($rows->table('credit_contributor_roles')->where('contributor_id', $author)->pluck('credit_contributor_role_id')->all() as $role) {
            $rows->copy('credit_contributor_roles', 'credit_contributor_role_id', $role, ['contributor_id' => $authors[$author]]);
        }
    }
    $rows->copy('author_affiliations', 'author_affiliation_id', $affiliation, ['author_id' => $authors[45]], 'author_affiliation_settings');
    $rows->table('publications')->where('publication_id', $version)->update(['primary_contact_id' => $authors[45]]);

    foreach ([54, 55, 56, 57] as $chapter) {
        $chapters[$chapter] = $rows->copy('submission_chapters', 'chapter_id', $chapter, ['publication_id' => $version, 'source_chapter_id' => $chapter], 'submission_chapter_settings');

        foreach ($rows->table('submission_chapter_authors')->where('chapter_id', $chapter)->get() as $link) {
            $rows->table('submission_chapter_authors')->insert([...(array) $link, 'chapter_id' => $chapters[$chapter], 'author_id' => $authors[$link->author_id]]);
        }
    }

    foreach ([2, $paper, $elsewhere] as $format) {
        $copy = $rows->copy('publication_formats', 'publication_format_id', $format, ['publication_id' => $version], 'publication_format_settings');

        foreach (['identification_codes' => 'identification_code_id', 'markets' => 'market_id', 'publication_dates' => 'publication_date_id', 'sales_rights' => 'sales_rights_id'] as $table => $key) {
            foreach ($rows->table($table)->where('publication_format_id', $format)->orderBy($key)->pluck($key)->all() as $id) {
                $rows->copy($table, $key, $id, ['publication_format_id' => $copy]);
            }
        }

        foreach ($rows->table('submission_files')->where(['assoc_type' => 0x0000209, 'assoc_id' => $format])->orderBy('submission_file_id')->pluck('submission_file_id')->all() as $id) {
            $file = $rows->copy('submission_files', 'submission_file_id', $id, ['assoc_id' => $copy, 'source_submission_file_id' => $id], 'submission_file_settings');
            $chapter = $rows->table('submission_file_settings')->where(['submission_file_id' => $id, 'setting_name' => 'chapterId'])->value('setting_value');
            $chapter === null || $rows->settings('submission_file_settings', $file, ['chapterId' => $chapters[$chapter]]);
        }
    }
    $rows->table('submissions')->where('submission_id', 14)->update(['current_publication_id' => $version]);

    // The plain one, in another series.
    $rows->table('publications')->where('publication_id', 5)->update(['series_id' => 3, 'series_position' => '1']);
    $rows->table('publication_categories')->insert(['publication_id' => 5, 'category_id' => $category]);
    $rows->doi('publications', 'publication_id', 5, 'jpk.5');

    // One that goes online by itself, in 2030.
    $rows->table('publications')->where('publication_id', 4)->update(['status' => Rows::SCHEDULED, 'date_published' => '2030-01-01', 'series_id' => 3]);
    $rows->table('submissions')->where('submission_id', 4)->update(['status' => Rows::SCHEDULED]);

    // What the press, the series and the category show first.
    foreach ([[0x0000200, Rows::CONTEXT], [0x0000212, 5], [0x000020D, $below]] as [$type, $id]) {
        $rows->table('features')->insert(['submission_id' => 14, 'assoc_type' => $type, 'assoc_id' => $id, 'seq' => 1]);
        $rows->table('new_releases')->insert(['submission_id' => 14, 'assoc_type' => $type, 'assoc_id' => $id]);
    }

    // A format that is gone, for harvesters.
    $gone = $rows->insert('data_object_tombstones', 'tombstone_id', ['data_object_id' => 999, 'date_deleted' => '2026-05-01 12:00:00', 'set_spec' => 'publicknowledge:his', 'set_name' => 'History', 'oai_identifier' => 'oai:omp.localhost:publicationFormat/999']);
    $rows->table('data_object_tombstone_oai_set_objects')->insert([
        ['tombstone_id' => $gone, 'assoc_type' => 0x0000200, 'assoc_id' => Rows::CONTEXT],
        ['tombstone_id' => $gone, 'assoc_type' => 0x0000212, 'assoc_id' => 3],
    ]);

    $rows->usage(
        [['submission' => 5, 'representation' => 1, 'file' => 17], ['submission' => 14, 'representation' => 2, 'file' => 73, 'chapter' => 54]],
        ['metric_book_investigations', 'metric_book_investigations_unique', 'metric_chapter_investigations', 'metric_chapter_investigations_unique', 'metric_title_investigations_unique'],
        ['metric_book_requests', 'metric_book_requests_unique', 'metric_chapter_requests', 'metric_chapter_requests_unique', 'metric_title_requests_unique'],
    );
    $rows->table('metrics_series')->insert(['load_id' => 'usage_events_20261003.log', 'context_id' => Rows::CONTEXT, 'series_id' => 5, 'date' => '2026-10-03', 'metric' => 12]);
};
