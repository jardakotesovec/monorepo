<?php

use Pkp\Core\Tests\Upgrade\Old\OldDatabase;

/*
| Makes a large installation of 3.3 out of a small one, to see how long an upgrade takes and what it needs. Submissions are
| copied with everything that belongs to them, and so are the people. The usage is that of the published ones, day by day,
| with countries, regions and cities.
*/

return function (OldDatabase $old, int $submissions = 20000, int $usage = 3000000): void {
    $copies = intdiv($submissions, $old->table('submissions')->count());
    $days = 1500;
    $old->countTo(max($copies, $days));
    $copy = fn (string $table, array $ids, array $others = [], string $which = '1 = 1') => $old->multiply($table, $copies, $ids, $others, $which);
    $next = fn (string $column) => "old.$column + n * ".OldDatabase::STEP;

    $copy('users', ['user_id'], ['username' => "concat(old.username, '-', n)", 'email' => "concat(n, '-', old.email)"]);
    $copy('user_settings', ['user_id']);
    // Authors, reviewers and readers. No journal has thousands of editors.
    $copy('user_user_groups', ['user_id'], which: 'old.user_group_id in (select user_group_id from user_groups where role_id in (65536, 4096, 1048576))');
    $copy('issues', ['issue_id'], ['current' => '0', 'url_path' => 'null']);
    $copy('issue_settings', ['issue_id']);
    $copy('submissions', ['submission_id', 'current_publication_id']);
    $copy('submission_settings', ['submission_id']);
    // The files on disk are the same. 515 and 521 are galleys and formats.
    $copy('submission_files', ['submission_file_id', 'submission_id', 'source_submission_file_id'], ['assoc_id' => "case when old.assoc_type in (515, 521) then {$next('assoc_id')} else old.assoc_id end"]);
    $copy('submission_file_settings', ['submission_file_id']);
    $copy('submission_file_revisions', ['revision_id', 'submission_file_id']);
    // An address is there once.
    $copy('publications', ['publication_id', 'submission_id', 'primary_contact_id'], ['url_path' => 'null']);
    $number = $old->isMySql() ? 'unsigned' : 'bigint';
    $copy('publication_settings', ['publication_id'], ['setting_value' => "case when old.setting_name = 'issueId' then concat(cast(old.setting_value as $number) + n * ".OldDatabase::STEP.", '') else old.setting_value end"]);
    $copy('publication_categories', ['publication_id']);
    $copy('citations', ['citation_id', 'publication_id']);
    $copy('authors', ['author_id', 'publication_id']);
    $copy('author_settings', ['author_id']);
    $copy('publication_galleys', ['galley_id', 'publication_id', 'submission_file_id']);
    $copy('publication_galley_settings', ['galley_id']);
    $copy('publication_formats', ['publication_format_id', 'publication_id', 'submission_id'], ['url_path' => 'null']);
    $copy('publication_format_settings', ['publication_format_id']);
    $copy('publication_dates', ['publication_date_id', 'publication_format_id']);
    $copy('identification_codes', ['identification_code_id', 'publication_format_id']);
    $copy('markets', ['market_id', 'publication_format_id']);
    $copy('sales_rights', ['sales_rights_id', 'publication_format_id']);
    $copy('submission_chapters', ['chapter_id', 'publication_id', 'primary_contact_id', 'source_chapter_id']);
    $copy('submission_chapter_settings', ['chapter_id']);
    $copy('submission_chapter_authors', ['chapter_id', 'author_id']);
    $copy('stage_assignments', ['stage_assignment_id', 'submission_id']);
    $copy('review_rounds', ['review_round_id', 'submission_id']);
    $copy('review_round_files', ['submission_id', 'review_round_id', 'submission_file_id']);
    $copy('review_assignments', ['review_id', 'submission_id', 'review_round_id']);
    $copy('review_files', ['review_id', 'submission_file_id']);
    $copy('submission_comments', ['comment_id', 'submission_id', 'assoc_id']);
    $copy('edit_decisions', ['edit_decision_id', 'submission_id', 'review_round_id']);
    $copy('event_log', ['log_id', 'assoc_id']);
    $copy('event_log_settings', ['log_id']);
    $copy('email_log', ['log_id', 'assoc_id']);
    $copy('email_log_users', ['email_log_id']);
    $copy('notifications', ['notification_id'], ['assoc_id' => "case when old.assoc_type = 1048585 then {$next('assoc_id')} else old.assoc_id end"]);
    // Those of a publication. Interests are there once.
    $copy('controlled_vocabs', ['controlled_vocab_id'], ['assoc_id' => 'case when old.assoc_id = 0 then old.controlled_vocab_id + n * '.OldDatabase::STEP." else {$next('assoc_id')} end"]);
    $copy('controlled_vocab_entries', ['controlled_vocab_entry_id', 'controlled_vocab_id']);
    $copy('controlled_vocab_entry_settings', ['controlled_vocab_entry_id']);

    $published = $old->table('publications')->where('status', 3)->count();
    $days = min($days, max(1, intdiv($usage, $published * 2)));
    $day = $old->isMySql() ? "date_format(date_add('2018-01-01', interval n day), '%Y%m%d')" : "to_char(date '2018-01-01' + n, 'YYYYMMDD')";
    $place = "case n % 4 when 0 then 'CA' when 1 then 'CA' when 2 then 'BR' else 'DE' end, case n % 4 when 0 then 'BC' when 1 then 'QC' when 2 then '27' else '' end, case n % 4 when 0 then 'Vancouver' when 1 then 'Montréal' when 2 then 'São Paulo' else '' end";
    $files = $old->application === 'omp' ? 'publication_format_id' : 'galley_id';
    $galleys = $old->application === 'omp' ? 'publication_formats' : 'publication_galleys';

    // Each page of a work, and its first file.
    foreach ([
        ['1048585', 'p.submission_id', 'nullif(1, 1)', 'nullif(1, 1)'],
        ['515', "(select min(f.submission_file_id) from submission_files f join $galleys g on f.assoc_id = g.$files and f.assoc_type = 521 where g.publication_id = p.publication_id)", "(select min(g.$files) from $galleys g where g.publication_id = p.publication_id)", '2'],
    ] as [$type, $id, $representation, $kind]) {
        $old->connection->statement("insert into metrics (load_id, context_id, submission_id, representation_id, assoc_type, assoc_id, file_type, day, month, country_id, region, city, metric_type, metric)
            select concat('usage_events_', $day, '.log'), 1, submission_id, representation_id, assoc_type, assoc_id, file_type, $day, substr($day, 1, 6), $place, '{$old->application}::counter', 1 + n % 7
            from (select p.submission_id, $representation as representation_id, $type as assoc_type, $id as assoc_id, $kind as file_type from publications p where p.status = 3) works cross join numbers
            where n <= $days and assoc_id is not null");
    }

    $old->resetCounters();
    echo $old->table('submissions')->count(), ' submissions, ', $old->table('metrics')->count(), " rows of usage\n";
};
