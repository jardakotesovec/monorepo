<?php

use Pkp\Core\Tests\Upgrade\Old\OldDatabase;

/*
| What twenty years leave behind: rows whose parent somebody has deleted, languages that were never installed, dates that
| are missing, lists that PHP has serialized, plugins and themes that are gone, files that nobody finds any more.
|
| Everything has a number from 990000 on, or belongs to submission 1 to 4, 17 or the context 1 of the datasets.
| RepairedDatabase looks at what became of it.
*/

return function (OldDatabase $old): void {
    $gone = OldDatabase::GONE;
    $context = $old->context();
    $contexts = ['journal' => 'journals', 'press' => 'presses', 'server' => 'servers'][$context];
    $settings = "{$context}_settings";
    $owner = ["{$context}_id" => 1];
    $language = $old->table($contexts)->value('primary_locale');
    $sections = $old->application === 'omp' ? 'series' : 'sections';
    $user = $old->table('users')->orderByDesc('user_id')->value('user_id');
    $authors = $old->table('user_groups')->where(['context_id' => 1, 'role_id' => 65536])->value('user_group_id');
    $publication = $old->table('submissions')->where('submission_id', 2)->value('current_publication_id');
    $published = $old->table('submissions')->where('status', 3)->min('submission_id');

    // Rows whose parent is gone.
    $old->put('publications', ['publication_id' => $gone + 1, 'submission_id' => $gone, 'status' => 3]);
    $old->setting('publication_settings', ['publication_id' => $gone], 'title', 'Of a version that is gone', $language);
    $old->put('authors', ['author_id' => $gone + 1, 'publication_id' => $gone, 'email' => 'gone@mailinator.com', 'user_group_id' => $authors]);
    $old->setting('author_settings', ['author_id' => $gone], 'givenName', 'Nobody', $language);
    $old->put('author_affiliations', ['author_affiliation_id' => $gone + 1, 'author_id' => $gone]);
    $old->put('publication_galleys', ['galley_id' => $gone + 1, 'publication_id' => $gone, 'label' => 'PDF']);
    // A galley and a format whose file is gone: they exist, and lead nowhere.
    $old->put('publication_galleys', ['galley_id' => $gone + 2, 'publication_id' => $publication, 'label' => 'PDF', 'locale' => $language, 'submission_file_id' => $gone, 'seq' => 9]);
    $old->put('submission_files', ['submission_file_id' => $gone + 1, 'submission_id' => $gone, 'file_id' => 1, 'file_stage' => 2, 'created_at' => '2015-01-05 10:00:00', 'updated_at' => '2015-01-05 10:00:00']);
    $old->put('submission_files', ['submission_file_id' => $gone + 2, 'submission_id' => 1, 'file_id' => $gone, 'file_stage' => 2, 'created_at' => '2015-01-05 10:00:00', 'updated_at' => '2015-01-05 10:00:00']);
    $old->put('review_rounds', ['review_round_id' => $gone + 1, 'submission_id' => $gone, 'stage_id' => 3, 'round' => 1, 'status' => 8]);
    $old->put('review_assignments', ['review_id' => $gone + 1, 'submission_id' => $gone, 'reviewer_id' => $user, 'review_round_id' => $gone + 1, 'stage_id' => 3]);
    $old->put('edit_decisions', ['edit_decision_id' => $gone + 1, 'submission_id' => 1, 'editor_id' => $gone, 'decision' => 1, 'date_decided' => '2015-01-05 10:00:00', 'stage_id' => 1]);
    $old->put('edit_decisions', ['edit_decision_id' => $gone + 2, 'submission_id' => $gone, 'editor_id' => $user, 'decision' => 1, 'date_decided' => '2015-01-05 10:00:00', 'stage_id' => 1]);
    $old->put('stage_assignments', ['stage_assignment_id' => $gone + 1, 'submission_id' => 1, 'user_group_id' => $authors, 'user_id' => $gone]);
    $old->put('user_user_groups', ['user_group_id' => $authors, 'user_id' => $gone]);
    $old->setting('user_settings', ['user_id' => $gone], 'givenName', 'Nobody', $language);
    $old->put('user_interests', ['user_id' => $gone, 'controlled_vocab_entry_id' => $gone]);
    $old->put('event_log', ['log_id' => $gone + 1, 'assoc_type' => 0x0100009, 'assoc_id' => 1, 'user_id' => $gone, 'date_logged' => '2015-01-05 10:00:00', 'event_type' => 0x10000001, 'message' => 'submission.event.submissionSubmitted']);
    $old->put('event_log', ['log_id' => $gone + 2, 'assoc_type' => 0x0100009, 'assoc_id' => $gone, 'user_id' => $user, 'date_logged' => '2015-01-05 10:00:00', 'event_type' => 0x10000001, 'message' => 'submission.event.submissionSubmitted']);
    $old->put('email_log', ['log_id' => $gone + 1, 'assoc_type' => 0x0100009, 'assoc_id' => 1, 'sender_id' => $gone, 'date_sent' => '2015-01-05 10:00:00', 'subject' => 'From somebody who is gone', 'event_type' => 0x30000001]);
    $old->put('email_log', ['log_id' => $gone + 2, 'assoc_type' => 0x0100009, 'assoc_id' => 1, 'sender_id' => 0, 'date_sent' => '2015-01-05 10:00:00', 'subject' => 'From the system', 'event_type' => 0]);
    $old->put('queries', ['query_id' => $gone + 1, 'assoc_type' => 0x0100009, 'assoc_id' => $gone, 'stage_id' => 1]);
    $old->put('notes', ['note_id' => $gone + 1, 'assoc_type' => 0x010000A, 'assoc_id' => $gone, 'user_id' => $user, 'date_created' => '2015-01-05 10:00:00', 'title' => 'Of a discussion that is gone', 'contents' => 'x']);
    $old->put('notifications', ['notification_id' => $gone + 1, 'context_id' => 1, 'user_id' => $gone, 'level' => 2, 'type' => 0x1000001, 'date_created' => '2015-01-05 10:00:00', 'assoc_type' => 0x0100009, 'assoc_id' => 1]);
    $old->put('notifications', ['notification_id' => $gone + 2, 'context_id' => 1, 'user_id' => $user, 'level' => 2, 'type' => 0x1000001, 'date_created' => '2015-01-05 10:00:00', 'assoc_type' => 0x0100009, 'assoc_id' => $gone]);
    $old->put('library_files', ['file_id' => $gone + 1, 'context_id' => $gone, 'file_name' => 'gone.pdf', 'original_file_name' => 'gone.pdf', 'file_type' => 'application/pdf', 'file_size' => 1, 'type' => 1, 'submission_id' => 0, 'date_uploaded' => '2015-01-05 10:00:00', 'date_modified' => '2015-01-05 10:00:00']);
    $old->put('library_files', ['file_id' => $gone + 2, 'context_id' => 1, 'file_name' => 'lost.pdf', 'original_file_name' => 'lost.pdf', 'file_type' => 'application/pdf', 'file_size' => 1, 'type' => 1, 'submission_id' => 0, 'date_uploaded' => '2015-01-05 10:00:00', 'date_modified' => '2015-01-05 10:00:00']);
    $old->put($sections, [substr($sections, 0, $sections === 'series' ? 6 : 7).'_id' => $gone + 1, "{$context}_id" => $gone, 'path' => 'gone']);
    $old->put('categories', ['category_id' => $gone + 1, 'context_id' => 1, 'parent_id' => $gone, 'path' => 'without-a-parent', 'seq' => 1]);
    $old->put('controlled_vocabs', ['controlled_vocab_id' => $gone + 1, 'symbolic' => 'submissionKeyword', 'assoc_type' => 0x010000C, 'assoc_id' => $gone]);
    $old->put('controlled_vocab_entries', ['controlled_vocab_entry_id' => $gone + 1, 'controlled_vocab_id' => $gone, 'seq' => 1]);
    $old->put('citations', ['citation_id' => $gone + 1, 'publication_id' => $gone, 'raw_citation' => 'Of a version that is gone', 'seq' => 1]);
    $old->put('submission_comments', ['comment_id' => $gone + 1, 'comment_type' => 1, 'role_id' => 4096, 'submission_id' => 1, 'assoc_id' => $gone, 'author_id' => $gone, 'comment_title' => '', 'comments' => 'Of nobody', 'date_posted' => '2015-01-05 10:00:00', 'viewable' => 1]);
    $old->put('completed_payments', ['completed_payment_id' => $gone + 1, 'timestamp' => '2015-01-05 10:00:00', 'payment_type' => 1, 'context_id' => 1, 'user_id' => $gone, 'assoc_id' => '1', 'amount' => 10, 'currency_code_alpha' => 'CAD', 'payment_method_plugin_name' => 'ManualPayment']);
    $old->put('queued_payments', ['queued_payment_id' => $gone + 1, 'date_created' => '2015-01-05 10:00:00', 'date_modified' => '2015-01-05 10:00:00', 'payment_data' => 'O:21:"PaymentThatIsNoMore":1:{s:1:"a";i:1;}']);
    $old->put('queued_payments', ['queued_payment_id' => $gone + 2, 'date_created' => '2015-01-05 10:00:00', 'date_modified' => '2015-01-05 10:00:00', 'payment_data' => 'O:12:"Queued']);
    $old->put('subscription_types', ['type_id' => $gone + 1, 'journal_id' => 1, 'cost' => 10, 'currency_code_alpha' => 'CAD', 'duration' => 12, 'format' => 1, 'disable_public_display' => 0, 'seq' => 1]);
    $old->put('subscriptions', ['subscription_id' => $gone + 1, 'journal_id' => 1, 'user_id' => $gone, 'type_id' => $gone + 1, 'date_start' => '2015-01-01', 'date_end' => '2016-01-01 00:00:00']);
    $old->put('subscriptions', ['subscription_id' => $gone + 2, 'journal_id' => 1, 'user_id' => $user, 'type_id' => $gone + 1]);
    $old->put('issues', ['issue_id' => $gone + 1, 'journal_id' => $gone, 'published' => 1]);
    $old->put('publication_formats', ['publication_format_id' => $gone + 1, 'publication_id' => $gone, 'entry_key' => 'DA']);
    $old->put('submission_chapters', ['chapter_id' => $gone + 1, 'publication_id' => $gone]);
    $old->put('features', ['submission_id' => $gone, 'assoc_type' => 0x0000200, 'assoc_id' => 1, 'seq' => 1]);
    $old->put('spotlights', ['spotlight_id' => $gone + 1, 'assoc_type' => 3, 'assoc_id' => 1, 'press_id' => 1]);
    $old->put('metrics', ['load_id' => 'usage_events_20150105.log', 'context_id' => 1, 'submission_id' => $gone, 'assoc_type' => 0x0100009, 'assoc_id' => $gone, 'day' => '20150105', 'month' => '201501', 'metric_type' => "{$old->application}::counter", 'metric' => 5]);
    // And some of a work that is there, from the state of São Paulo, which had the number 27 until 3.3.
    $old->put('metrics', ['load_id' => 'usage_events_20180105.log', 'context_id' => 1, 'submission_id' => $published, 'assoc_type' => 0x0100009, 'assoc_id' => $published, 'day' => '20180105', 'month' => '201801', 'country_id' => 'BR', 'region' => '27', 'city' => 'Campinas', 'metric_type' => "{$old->application}::counter", 'metric' => 7]);

    // Submissions that miss a part. The first of them has nothing at all.
    $old->put('submissions', ['submission_id' => $gone + 1, 'context_id' => 1, 'current_publication_id' => null, 'locale' => $language, 'stage_id' => 1, 'status' => 1]);
    $old->put('submissions', ['submission_id' => $gone + 2, 'context_id' => 1, 'current_publication_id' => $gone + 2, 'locale' => $language, 'stage_id' => 1, 'status' => 1]);
    $old->put('publications', ['publication_id' => $gone + 2, 'submission_id' => $gone + 2, 'status' => 1, 'version' => 1]);
    $old->put('submissions', ['submission_id' => $gone + 3, 'context_id' => 1, 'submission_progress' => 0, 'current_publication_id' => $gone + 3, 'locale' => $language, 'stage_id' => 5, 'status' => 3]);
    $old->put('publications', ['publication_id' => $gone + 3, 'submission_id' => $gone + 3, 'status' => 3, 'version' => 1, 'section_id' => $gone, 'primary_contact_id' => $gone, 'url_path' => '']);
    $old->setting('publication_settings', ['publication_id' => $gone + 3], 'title', 'Published on no day, in no section', $language);
    $old->application === 'ojs' && $old->setting('publication_settings', ['publication_id' => $gone + 3], 'issueId', (string) $gone);
    $old->change('submissions', ['submission_id' => 4], ['current_publication_id' => $gone]);
    $old->change('submissions', ['submission_id' => 3], ['locale' => '']);

    // Languages.
    $old->setting($settings, $owner, 'name', 'In a language that nobody has', 'xx_XX');
    $old->setting($settings, $owner, 'contactPhone', '604 555 0100', $language);
    $old->setting($settings, $owner, 'about', '<p>In no language</p>');
    $old->setting('publication_settings', ['publication_id' => $publication], 'abstract', '<p>In no language</p>');
    $old->setting('publication_settings', ['publication_id' => $publication], 'subtitle', 'In another one', 'xx_XX');
    $old->change('users', ['user_id' => $user], ['locales' => 'en_US:fr_CA']);
    $old->change('users', ['user_id' => $user - 1], ['locales' => '']);
    $old->put('users', ['user_id' => $gone + 1, 'username' => 'nameless', 'password' => 'x', 'email' => 'nameless@mailinator.com', 'date_registered' => '2005-01-05 10:00:00', 'country' => 'YU']);
    $old->put('user_user_groups', ['user_group_id' => $authors, 'user_id' => $gone + 1]);

    // Lists of PHP, broken JSON, values that a list does not have, numbers in words.
    $old->setting($settings, $owner, 'customHeaders', 'a:1:{s:5:"en_US";s:3:"old";}');
    $old->setting($settings, $owner, 'sidebar', 'a:1:{i:0;s:15:"userblockplugin";}');
    $old->setting($settings, $owner, 'homepageImage', '{"name":"cut off', $language);
    $old->setting($settings, $owner, 'itemsPerPage', 'twenty-five');
    $old->setting($settings, $owner, 'copyrightHolderType', 'nobody');
    $old->setting($settings, $owner, 'keywords', 'perhaps');
    $old->setting($settings, $owner, 'defaultReviewMode', '9');
    $old->setting($settings, $owner, 'supportedFormLocales', serialize([$language]));
    $old->table($settings)->where([...$owner, 'setting_name' => 'supportedSubmissionLocales'])->delete();
    $old->setting($settings, $owner, 'themePluginPath', 'classicRed');
    $old->setting('publication_settings', ['publication_id' => $publication], 'coverImage', 'a:1:{s:10:"uploadName";s:9:"cover.png";}', $language);
    $old->setting('publication_settings', ['publication_id' => $publication], 'copyrightYear', 'last year');
    $old->setting('user_settings', ['user_id' => $user], 'profileImage', '{"name":"face.png","uploadName":"profileImage-lost.png","width":10,"height":10,"dateUploaded":"2015-01-05"}');
    $old->setting('user_settings', ['user_id' => $user], 'orcid', 'ask me');
    $old->change('submissions', ['submission_id' => 1], ['work_type' => 9]);
    $old->change('review_assignments', ['submission_id' => 1], ['recommendation' => 99, 'review_method' => 0]);
    $old->change('user_groups', ['user_group_id' => $authors], ['show_title' => 5]);
    $old->change('authors', ['publication_id' => $publication], ['user_group_id' => $old->table('user_groups')->where(['context_id' => 1, 'role_id' => 16])->value('user_group_id')]);
    $old->put('user_groups', ['user_group_id' => $gone + 1, 'context_id' => 1, 'role_id' => 0x00000200, 'is_default' => 0]);
    $old->put('user_user_groups', ['user_group_id' => $gone + 1, 'user_id' => $user]);

    // Codes that version 3 has stored in place of a text, as it does for a second language.
    $genre = $old->table('genre_settings')->where('setting_name', 'name')->orderBy('genre_id')->value('genre_id');
    $old->setting('genre_settings', ['genre_id' => $genre], 'name', '##default.genres.article##', $old->application === 'ojs' ? 'fr_CA' : $language);
    $old->setting('user_group_settings', ['user_group_id' => $authors], 'name', '##default.groups.name.author##', 'fr_CA');

    // More than 64 KB, which the settings of a journal can hold in MySQL as well, and as much as a TEXT does.
    $old->application === 'ojs' && $old->setting($settings, $owner, 'privacyStatement', str_repeat('žluť ', 30000), $language);
    $old->put('submission_comments', ['comment_id' => $gone + 3, 'comment_type' => 1, 'submission_id' => 2, 'assoc_id' => $gone, 'author_id' => $user, 'role_id' => 4096, 'comment_title' => '', 'comments' => str_repeat('ž', 32767), 'viewable' => 0]);

    // Plugins and themes that are gone.
    foreach ([['plugins.generic', 'objectsForReview', 'ObjectsForReviewPlugin'], ['plugins.themes', 'classicRed', 'ClassicRedThemePlugin'], ['plugins.importexport', 'medra', 'MedraExportPlugin'], ['plugins.generic', '', '']] as [$type, $product, $class]) {
        $old->put('versions', ['major' => 1, 'minor' => 0, 'revision' => 0, 'build' => 0, 'date_installed' => '2012-01-05 10:00:00', 'current' => 1, 'product_type' => $type, 'product' => $product, 'product_class_name' => $class, 'lazy_load' => 1, 'sitewide' => 0]);
    }
    foreach ([['objectsforreviewplugin', 'enabled', '1'], ['objectsforreviewplugin', 'mode', 'a:2:{i:0;s:1:"x";'], ['webfeedplugin', 'enabled', 'true'], ['customblockmanagerplugin', 'blocks', 'a:1:{i:0;s:5:"hours";}'], ['defaultthemeplugin', 'baseColour', 'blue'], ['defaultthemeplugin', 'typography', 'comicSans'], ['classicredthemeplugin', 'enabled', '1']] as [$plugin, $name, $value]) {
        $old->table('plugin_settings')->where(['plugin_name' => $plugin, 'context_id' => 1, 'setting_name' => $name])->delete();
        $old->put('plugin_settings', ['plugin_name' => $plugin, 'context_id' => 1, 'setting_name' => $name, 'setting_value' => $value, 'setting_type' => 'string']);
    }
    $old->put('plugin_settings', ['plugin_name' => 'objectsforreviewplugin', 'context_id' => $gone, 'setting_name' => 'enabled', 'setting_value' => '1', 'setting_type' => 'bool']);

    // What the plugins store that came with 3.3 to 3.5. No dataset has these. 3.4 gave the agencies other names.
    $agency = fn (string $name) => $old->has('dois') ? "{$name}plugin" : "{$name}exportplugin";
    foreach ([
        'googleanalyticsplugin' => ['googleAnalyticsSiteId' => 'UA-1234-5'],
        ...($old->application === 'omp' ? [] : [
            'citationstylelanguageplugin' => ['primaryCitationStyle' => 'ieee', 'enabledCitationStyles' => '["ieee","vancouver"]', 'publisherLocation' => 'Vancouver'],
            $agency('crossref') => ['depositorName' => 'Rangiroa', 'depositorEmail' => 'crossref@mailinator.com', 'username' => 'rangi', 'password' => 'of crossref'],
        ]),
        ...($old->application === 'ops' ? [] : [
            'manualpayment' => ['manualInstructions' => 'By post, please.'],
            'paypalpayment' => ['accountName' => 'Nobody', 'clientId' => 'client', 'secret' => 'of paypal', 'testMode' => '1'],
        ]),
        ...($old->application !== 'ojs' ? [] : [
            'announcementfeedplugin' => ['displayPage' => 'all', 'recentItems' => '7', 'dateUpdated' => '2015-01-05T10:00:00+00:00'],
            $agency('datacite') => ['username' => 'data', 'password' => 'of datacite'],
            'doajexportplugin' => ['apiKey' => 'of doaj'],
            'driverplugin' => ['driver' => '1'],
            'pubmedexportplugin' => ['nlmTitle' => 'J Pub Knowl'],
        ]),
    ] as $plugin => $values) {
        // The plugins for exports had no switch.
        foreach ([...(str_ends_with($plugin, 'exportplugin') ? [] : ['enabled' => '1']), ...$values] as $name => $value) {
            $old->table('plugin_settings')->where(['plugin_name' => $plugin, 'context_id' => 1, 'setting_name' => $name])->delete();
            $old->put('plugin_settings', ['plugin_name' => $plugin, 'context_id' => 1, 'setting_name' => $name, 'setting_value' => $value, 'setting_type' => 'string']);
        }
    }

    if ($old->has('jobs')) {
        // An empty line in place of a job stops nobody: only the old version could run what waits.
        $old->put('failed_jobs', ['connection' => 'database', 'queue' => 'queue', 'payload' => '{"displayName":', 'exception' => 'Cut off', 'failed_at' => '2024-01-05 10:00:00']);
    }

    if ($old->isMySql()) {
        // PostgreSQL has no such day.
        $old->change('users', ['user_id' => $user - 2], ['date_validated' => '0000-00-00 00:00:00', 'date_last_login' => '0000-00-00 00:00:00']);
        $old->change('publications', ['publication_id' => $publication], ['date_published' => '0000-00-00']);
        $old->change('review_assignments', ['submission_id' => 2], ['date_acknowledged' => '0000-00-00 00:00:00']);
        $old->change('publications', ['publication_id' => 2], ['date_published' => '2015-00-00']);
        $old->change('users', ['user_id' => $user - 3], ['date_registered' => '0000-00-00 00:00:00']);
        $old->change('issues', ['issue_id' => 2], ['date_notified' => '0000-00-00 00:00:00']);
    }

    // The first file of the dump.
    $file = getenv('FILES_DIR').'/'.$old->table('files')->orderBy('file_id')->value('path');
    is_file($file) && unlink($file);
};
