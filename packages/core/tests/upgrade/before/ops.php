<?php

use Pkp\Core\Tests\Upgrade\Before\Rows;

/*
| Preprint 2 has everything, 3 has two versions, 4 was published by a journal, 1 has a date in the future. Preprints 4 to 7
| are in a section of their own.
*/

return function (Rows $rows): void {
    $rows->context([
        'enableAuthorScreening' => 1,
        'itemsPerPage' => 10,
        'enabledDoiTypes' => ['publication', 'representation'],
        'enablePublisherId' => ['publication', 'galley'],
        'sidebar' => ['browseblockplugin', 'languagetoggleblockplugin', 'webfeedplugin'],
        'sponsoringOrganization' => ['en' => 'Library of Vancouver'],
    ]);
    $rows->plugin('defaultthemeplugin', [
        'baseColour' => '#2F6B3A',
        'displayStats' => 'line',
        'showDescriptionInServerIndex' => 'true',
        'typography' => 'notoSerif',
    ]);

    $section = $rows->insert('sections', 'section_id', ['server_id' => Rows::CONTEXT, 'seq' => 1, 'meta_indexed' => 1]);
    $rows->settings('section_settings', $section, [
        'abbrev' => ['en' => 'BIO'], 'description' => ['en' => '<p>Preprints about life.</p>'], 'path' => 'life', 'policy' => ['en' => '<p>Only with data.</p>'], 'title' => ['en' => 'Life Sciences', 'fr_CA' => 'Sciences de la vie'],
    ]);
    $rows->table('publications')->whereIn('submission_id', [4, 5, 6, 7])->update(['section_id' => $section]);

    // All of them are of the same day, and nobody could say which is the newest.
    foreach ($rows->table('publications')->where('status', Rows::PUBLISHED)->pluck('publication_id') as $publication) {
        $rows->table('publications')->where('publication_id', $publication)->update(['date_published' => sprintf('2023-05-%02d', $publication)]);
    }

    // Preprint 2 is version 2 of the table publications as well.
    $rows->table('publications')->where('publication_id', 2)->update(['url_path' => 'rich', 'date_published' => '2026-02-10']);
    $rows->picture('rich.png', 300, 400);
    $rows->settings('publication_settings', 2, [
        'coverImage' => ['en' => ['uploadName' => 'rich.png', 'dateUploaded' => '2026-01-05 10:00:00', 'altText' => 'A drawing']],
        'dataAvailability' => ['en' => '<p>On request.</p>'],
        'licenseUrl' => 'https://creativecommons.org/licenses/by/4.0',
        'pub-id::publisher-id' => 'preprint-2',
        'relationStatus' => 1,
        'title' => ['fr_CA' => 'Un titre en français'],
    ]);
    $rows->table('publication_categories')->insert([['publication_id' => 2, 'category_id' => 1], ['publication_id' => 5, 'category_id' => 5]]);
    $rows->vocabulary('submissionKeyword', 2, ['en' => ['governance', 'teams'], 'fr_CA' => ['gouvernance']]);
    $rows->table('citations')->insert([
        ['publication_id' => 2, 'raw_citation' => 'Adams, B. (2020). About Teams. https://doi.org/10.1234/teams', 'seq' => 1],
        ['publication_id' => 2, 'raw_citation' => 'Baker, C. (2021). More About Teams.', 'seq' => 2],
    ]);
    $author = $rows->table('authors')->where('publication_id', 2)->orderBy('seq')->value('author_id');
    $rows->settings('author_settings', $author, ['biography' => ['en' => '<p>Teaches in Vancouver.</p>'], 'country' => 'CA', 'orcid' => 'https://orcid.org/0000-0002-1825-0097', 'orcidIsVerified' => 1]);
    $affiliation = $rows->insert('author_affiliations', 'author_affiliation_id', ['author_id' => $author]);
    $rows->settings('author_affiliation_settings', $affiliation, ['name' => ['en' => 'University of British Columbia']]);
    $rows->insert('publication_galleys', 'galley_id', ['publication_id' => 2, 'locale' => 'en', 'label' => 'Data', 'seq' => 2, 'remote_url' => 'https://example.org/data', 'is_approved' => 1]);

    // A DOI for each version of preprint 3, as a server does unless it says otherwise.
    foreach ([2 => 'pub.2', 3 => 'pub.3.1', 4 => 'pub.3.2', 5 => 'pub.4'] as $publication => $suffix) {
        $rows->doi('publications', 'publication_id', $publication, $suffix, $publication === 2 ? 3 : 1);
    }
    $rows->doi('publication_galleys', 'galley_id', 2, 'pub.2.g2');

    // Published in a journal since.
    $rows->settings('publication_settings', 5, ['relationStatus' => 3, 'vorDoi' => 'https://doi.org/10.5555/journal.4']);

    // One that goes online by itself, in 2030.
    $rows->table('publications')->where('publication_id', 1)->update(['status' => Rows::SCHEDULED, 'date_published' => '2030-01-01']);
    $rows->table('submissions')->where('submission_id', 1)->update(['status' => Rows::SCHEDULED]);

    $gone = $rows->insert('data_object_tombstones', 'tombstone_id', ['data_object_id' => 999, 'date_deleted' => '2026-05-01 12:00:00', 'set_spec' => 'publicknowledge:PRE', 'set_name' => 'Preprints', 'oai_identifier' => 'oai:ops.localhost:preprint/999']);
    $rows->table('data_object_tombstone_oai_set_objects')->insert([
        ['tombstone_id' => $gone, 'assoc_type' => 0x0000100, 'assoc_id' => Rows::CONTEXT],
        ['tombstone_id' => $gone, 'assoc_type' => 0x0000212, 'assoc_id' => 1],
    ]);

    $rows->usage(
        [['submission' => 2, 'representation' => 2, 'file' => 2], ['submission' => 3, 'representation' => 4, 'file' => 3], ['submission' => 4, 'representation' => 5, 'file' => 4]],
        ['metric_investigations', 'metric_investigations_unique'],
        ['metric_requests', 'metric_requests_unique'],
    );
};
