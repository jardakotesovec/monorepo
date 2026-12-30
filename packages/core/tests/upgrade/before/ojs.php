<?php

use Pkp\Core\Tests\Upgrade\Before\Rows;

/* Article 17 has everything, 1 has two versions and a comment, 5 waits for an issue that is not published. */

return function (Rows $rows): void {
    $rows->context([
        'enableArticleNumber' => 1,
        'enabledDoiTypes' => ['publication', 'issue', 'representation'],
        'enablePublicComments' => 1,
        'enablePublisherId' => ['publication', 'galley', 'issue'],
        'sidebar' => ['browseblockplugin', 'informationblockplugin', 'languagetoggleblockplugin', 'subscriptionblockplugin', 'webfeedplugin'],
    ]);
    $rows->plugin('defaultthemeplugin', [
        'baseColour' => '#5B3A8C',
        'displayStats' => 'bar',
        'showDescriptionInJournalIndex' => 'true',
        'typography' => 'lato',
    ]);

    $category = $rows->insert('categories', 'category_id', ['context_id' => Rows::CONTEXT, 'path' => 'science']);
    $rows->settings('category_settings', $category, ['title' => ['en' => 'Science', 'fr_CA' => 'Sciences'], 'description' => ['en' => '<p>All of science.</p>'], 'sortOption' => 'title-ASC']);

    $rows->table('issues')->where('issue_id', 1)->update(['url_path' => 'first', 'show_title' => 1]);
    $rows->picture('cover_issue_1_en.png', 300, 400);
    $rows->settings('issue_settings', 1, [
        'coverImage' => ['en' => 'cover_issue_1_en.png'],
        'coverImageAltText' => ['en' => 'The first cover'],
        'description' => ['en' => '<p>Where it began.</p>'],
        'pub-id::publisher-id' => 'issue-1',
        'title' => ['en' => 'The First Issue'],
    ]);
    $rows->doi('issues', 'issue_id', 1, 'jpk.v1i2');

    // The second version of article 1 was not published in the demo.
    $rows->table('publications')->where('publication_id', 2)->update(['status' => Rows::PUBLISHED, 'date_published' => '2026-02-10', 'version_stage' => 'VoR', 'version_major' => 2, 'version_minor' => 0]);
    $rows->table('submissions')->where('submission_id', 1)->update(['current_publication_id' => 2]);

    // Article 17 has version 18.
    $rows->table('publications')->where('publication_id', 18)->update(['url_path' => 'rich']);
    $rows->picture('rich.png', 300, 400);
    $rows->settings('publication_settings', 18, [
        'coverImage' => ['en' => ['uploadName' => 'rich.png', 'dateUploaded' => '2026-01-05 10:00:00', 'altText' => 'A drawing']],
        'dataAvailability' => ['en' => '<p>On request.</p>'],
        'licenseUrl' => 'https://creativecommons.org/licenses/by/4.0',
        'plainLanguageSummary' => ['en' => '<p>In short words.</p>'],
        'pub-id::publisher-id' => 'article-17',
        'subtitle' => ['en' => 'With a Subtitle'],
        'title' => ['fr_CA' => 'Un titre en français'],
    ]);
    $rows->table('publication_categories')->insert(['publication_id' => 18, 'category_id' => $category]);
    $rows->vocabulary('submissionKeyword', 18, ['en' => ['governance', 'teams'], 'fr_CA' => ['gouvernance']]);
    $rows->vocabulary('submissionSubject', 18, ['en' => ['Economics']]);
    $rows->table('citations')->insert([
        ['publication_id' => 18, 'raw_citation' => 'Adams, B. (2020). About Teams. https://doi.org/10.1234/teams', 'seq' => 1],
        ['publication_id' => 18, 'raw_citation' => 'Baker, C. (2021). More About Teams.', 'seq' => 2],
    ]);
    $author = $rows->table('authors')->where('publication_id', 18)->orderBy('seq')->value('author_id');
    $rows->settings('author_settings', $author, ['biography' => ['en' => '<p>Teaches in Vancouver.</p>'], 'country' => 'CA', 'orcid' => 'https://orcid.org/0000-0002-1825-0097', 'orcidIsVerified' => 1]);
    $affiliation = $rows->insert('author_affiliations', 'author_affiliation_id', ['author_id' => $author]);
    $rows->settings('author_affiliation_settings', $affiliation, ['name' => ['en' => 'University of British Columbia']]);
    $rows->insert('publication_galleys', 'galley_id', ['publication_id' => 18, 'locale' => 'en', 'label' => 'HTML', 'seq' => 2, 'remote_url' => 'https://example.org/html', 'is_approved' => 1]);
    $rows->doi('publications', 'publication_id', 18, 'jpk.17', 3);
    $rows->doi('publications', 'publication_id', 2, 'jpk.1');
    $rows->doi('publication_galleys', 'galley_id', 3, 'jpk.17.g3');

    $rows->table('user_comments')->insert([
        'user_id' => 1, 'context_id' => Rows::CONTEXT, 'publication_id' => 2, 'comment_text' => 'What a fine article.', 'is_approved' => true, 'created_at' => '2026-03-01 12:00:00', 'updated_at' => '2026-03-01 12:00:00',
    ]);

    // Issue 2 is not published, and this article goes online with it.
    $rows->table('publications')->where('submission_id', 5)->update(['status' => Rows::SCHEDULED, 'issue_id' => 2]);
    $rows->table('submissions')->where('submission_id', 5)->update(['status' => Rows::SCHEDULED]);

    $gone = $rows->insert('data_object_tombstones', 'tombstone_id', ['data_object_id' => 999, 'date_deleted' => '2026-05-01 12:00:00', 'set_spec' => 'publicknowledge:ART', 'set_name' => 'Articles', 'oai_identifier' => 'oai:ojs.localhost:article/999']);
    $rows->table('data_object_tombstone_oai_set_objects')->insert([
        ['tombstone_id' => $gone, 'assoc_type' => 0x0000100, 'assoc_id' => Rows::CONTEXT],
        ['tombstone_id' => $gone, 'assoc_type' => 0x0000212, 'assoc_id' => 1],
    ]);

    $rows->usage(
        [['submission' => 1, 'representation' => 2, 'file' => 2], ['submission' => 17, 'representation' => 3, 'file' => 21]],
        ['metric_investigations', 'metric_investigations_unique'],
        ['metric_requests', 'metric_requests_unique'],
    );
    $rows->table('metrics_issue')->insert(['load_id' => 'usage_events_20261003.log', 'context_id' => Rows::CONTEXT, 'issue_id' => 1, 'date' => '2026-10-03', 'metric' => 12]);
};
