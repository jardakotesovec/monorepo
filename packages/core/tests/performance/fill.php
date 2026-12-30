<?php

/*
| Makes a database that upgrade/run.sh has grown look like one that is in use, so that the pages of the three applications
| can be compared: two of three works are published, each with a file, over ten years, in issues, series and categories,
| with DOIs, in the index of the search, and with their usage of a year. See docs/refactor/performance.md. In the
| directory of the application:
|
|   DB_DATABASE={the grown database} php ../../packages/core/tests/performance/fill.php [rows of usage]
|
| It writes with a few large statements, for PostgreSQL and MySQL, and can run once.
*/

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;

const WORKS = 'submissions s join publications p on p.publication_id = s.current_publication_id';
const PUBLISHED = 3;
const FILE = 515;
const REPRESENTATION = 521;
const PAGE = 1048585;

require getcwd().'/vendor/autoload.php';
(require getcwd().'/bootstrap/app.php')->make(Kernel::class)->bootstrap();

$usage = (int) ($argv[1] ?? 2000000);
$application = config('pkp.app');
$isMySql = DB::getDriverName() !== 'pgsql';
$run = fn (string $sql) => DB::statement($sql);
$text = fn (string $sql) => $isMySql ? "cast($sql as char)" : "cast($sql as varchar)";
$div = fn (string $a, int|string $b) => $isMySql ? "($a div $b)" : "($a / $b)";
$day = fn (string $first, string $days) => $isMySql ? "date_add('$first', interval $days day)" : "(date '$first' + cast($days as integer))";
[$representations, $representationKey] = $application === 'omp' ? ['publication_formats', 'publication_format_id'] : ['publication_galleys', 'galley_id'];
$home = Context::query()->where('enabled', true)->orderBy(new Context()->getKeyName())->firstOrFail()->id;

$run('create temporary table numbers (n integer not null primary key)');
foreach (array_chunk(range(1, 5000), 1000) as $numbers) {
    DB::table('numbers')->insert(array_map(fn (int $n) => ['n' => $n], $numbers));
}

echo "published works\n";
$stage = 'coalesce((select max(r.stage_id) from review_rounds r where r.submission_id = submissions.submission_id), 1)';
$run("update submissions set status = 1, stage_id = $stage where submission_id % 3 = 0 and submission_id > 100 and context_id = $home and status = 3");
$run('update publications set status = 1, date_published = null where submission_id % 3 = 0 and submission_id > 100');
$run("update submissions set status = 3, stage_id = 5, submission_progress = '' where submission_id % 3 <> 0 and submission_id > 100 and context_id = $home");
$ids = 'select current_publication_id from submissions where status = 3 and submission_id > 100';
$run("update publications set status = 3, date_published = {$day('2016-01-01', 'submission_id % 3650')} where publication_id in ($ids)");
$run("update publication_settings set setting_value = concat(setting_value, ' ', {$text('publication_id')}) where setting_name = 'title' and setting_value <> '' and publication_id > 100");

if ($application === 'ojs') {
    $run("update issues set published = 1, date_published = {$day('2016-01-01', 'issue_id % 3650')} where issue_id > 100 and journal_id = $home");
    DB::table('issues')->where('issue_id', '>', 100)->orderBy('issue_id')->skip(500)->limit(100000)->pluck('issue_id')->chunk(1000)
        ->each(fn ($issues) => DB::table('issues')->whereIn('issue_id', $issues)->update(['published' => 0, 'date_published' => null]));
    $run('create temporary table numbered as select issue_id, row_number() over (order by issue_id) - 1 as n from issues where published = 1');
    // By their number, as those that were grown have ids with large gaps.
    $run('create temporary table works as select submission_id, row_number() over (order by submission_id) % 500 as n from submissions where submission_id > 100');
    $run('create index works_id on works (submission_id)');
    $of = 'select i.issue_id from numbered i join works w on w.n = i.n where w.submission_id = publications.submission_id';
    $run("update publications set issue_id = ($of) where status = 3 and submission_id > 100");
}

if ($application === 'omp') {
    $run('create temporary table numbered as select series_id, row_number() over (order by series_id) - 1 as n from series');
    $of = 'select i.series_id from numbered i where i.n = publications.submission_id % 6';
    $run("update publications set series_id = ($of), series_position = concat('Book ', {$text('submission_id')}) where submission_id > 100");
}

echo "categories\n";
foreach (range(1, 10) as $n) {
    $category = DB::table('categories')->insertGetId(['context_id' => $home, 'path' => "large-$n", 'image' => null], 'category_id');
    DB::table('category_settings')->insert(['category_id' => $category, 'locale' => 'en', 'setting_name' => 'title', 'setting_value' => "Large category $n"]);
    $run("insert into publication_categories (publication_id, category_id) select publication_id, $category from publications where submission_id > 100 and submission_id % 10 = $n - 1");
}

echo "files\n";
$file = '(select min(f.submission_file_id) from submission_files f where f.submission_id = p.submission_id)';
$without = "from publications p where p.status = 3 and $file is not null and not exists (select 1 from $representations r where r.publication_id = p.publication_id)";
$application === 'omp'
    ? $run("insert into publication_formats (publication_id, physical_format, entry_key, seq, is_approved, is_available) select p.publication_id, 0, 'DA', 0, 1, 1 $without")
    : $run("insert into publication_galleys (publication_id, locale, label, seq, is_approved, submission_file_id) select p.publication_id, 'en', 'PDF', 0, 0, $file $without");
if ($application === 'omp') {
    $run("insert into publication_format_settings (publication_format_id, locale, setting_name, setting_value, setting_type) select publication_format_id, 'en', 'name', 'PDF', 'string' from publication_formats r
        where not exists (select 1 from publication_format_settings t where t.publication_format_id = r.publication_format_id)");
}
// MySQL cannot read a temporary table twice in one statement.
$run("create table proofs as select $file as id, min(r.$representationKey) as representation from publications p join $representations r on r.publication_id = p.publication_id
    where p.status = 3 and p.submission_id > 100 group by p.submission_id");
$run('create index proofs_id on proofs (id)');
$run('update submission_files set file_stage = 10, assoc_type = '.REPRESENTATION.", viewable = 1, sales_type = 'openAccess', direct_sales_price = 0,
    assoc_id = (select representation from proofs where proofs.id = submission_files.submission_file_id) where submission_file_id in (select id from proofs)");

echo "DOIs and settings\n";
$types = ['ojs' => ['publication', 'issue', 'representation', 'peerReview'], 'omp' => ['publication', 'chapter', 'representation', 'file'], 'ops' => ['publication', 'representation']][$application];
Context::findOrFail($home)->update([
    'enable_dois' => true, 'doi_prefix' => '10.1234', 'enabled_doi_types' => $types, 'is_sushi_api_public' => true, 'enable_public_comments' => true,
]);
Site::current()->update(['counter_r5_start_date' => '2023-12-01']);
$run("insert into dois (context_id, doi, status) select $home, concat('10.1234/', {$text('p.publication_id')}), case when p.publication_id % 3 = 0 then 1 else 3 end from publications p where p.status = 3 and p.doi_id is null and p.publication_id > 100");
$run("create table given as select p.publication_id, d.doi_id from publications p join dois d on d.doi = concat('10.1234/', {$text('p.publication_id')})");
$run('create index given_id on given (publication_id)');
$run('update publications set doi_id = (select doi_id from given where given.publication_id = publications.publication_id) where publication_id in (select publication_id from given)');

echo "search\n";
$setting = fn (string $name) => "coalesce((select min(setting_value) from publication_settings t where t.publication_id = p.publication_id and t.setting_name = '$name' and t.locale = 'en'), '')";
$names = $isMySql ? "group_concat(n.setting_value separator ' ')" : "string_agg(n.setting_value, ' ')";
$run("insert into submissions_fulltext (submission_id, publication_id, locale, title, abstract, body, authors)
    select s.submission_id, p.publication_id, 'en', {$setting('title')}, {$setting('abstract')}, concat({$setting('title')}, ' ', repeat({$setting('abstract')}, 5)),
        coalesce((select $names from authors a join author_settings n on n.author_id = a.author_id and n.setting_name in ('givenName', 'familyName') where a.publication_id = p.publication_id), '')
    from ".WORKS.' where p.status = 3 and not exists (select 1 from submissions_fulltext x where x.submission_id = s.submission_id)');

echo "usage\n";
foreach (['metrics_submission', 'metrics_submission_geo_daily', 'metrics_submission_geo_monthly', 'metrics_counter_submission_daily', 'metrics_counter_submission_monthly', 'metrics_context'] as $table) {
    DB::table($table)->delete();
}
$works = 'from '.WORKS." cross join numbers where s.status = 3 and s.context_id = $home";
$published = DB::table('submissions')->where(['status' => PUBLISHED, 'context_id' => $home])->count();
$days = max(1, intdiv($usage, 2 * $published));
// Every work on some days of the last three years.
$date = $day('2023-12-01', '((n * 37 + s.submission_id) % 1000)');
$month = fn (string $date) => $isMySql ? "cast(date_format($date, '%Y%m') as unsigned)" : "cast(to_char($date, 'YYYYMM') as integer)";
$opened = "(select min(r.$representationKey) from $representations r where r.publication_id = p.publication_id)";
$columns = 'load_id, context_id, submission_id, representation_id, submission_file_id, file_type, assoc_type, date, metric';
$run("insert into metrics_submission ($columns) select 'filled', $home, s.submission_id, null, null, null, ".PAGE.", $date, 1 + n % 7 $works and n <= $days");
$run("insert into metrics_submission ($columns) select 'filled', $home, s.submission_id, $opened, $file, 2, ".FILE.", $date, 1 + n % 5 $works and n <= $days");
$place = "case n % 4 when 0 then 'CA' when 1 then 'CA' when 2 then 'BR' else 'DE' end, case n % 4 when 0 then 'BC' when 1 then 'QC' when 2 then '27' else '' end, case n % 4 when 0 then 'Vancouver' when 1 then 'Montréal' when 2 then 'São Paulo' else '' end";
$run("insert into metrics_submission_geo_daily (load_id, context_id, submission_id, country, region, city, date, metric, metric_unique) select 'filled', $home, s.submission_id, $place, $date, 1 + n % 7, 1 $works and n <= ".intdiv($days, 2));
$run('insert into metrics_submission_geo_monthly (context_id, submission_id, country, region, city, month, metric, metric_unique)
    select context_id, submission_id, country, region, city, '.$month('date').' as month, sum(metric), sum(metric_unique) from metrics_submission_geo_daily group by context_id, submission_id, country, region, city, '.$month('date'));
$counts = $application === 'omp'
    ? ['metric_book_investigations' => '1 + n % 7', 'metric_book_investigations_unique' => '1', 'metric_book_requests' => 'n % 5', 'metric_book_requests_unique' => '1', 'metric_chapter_investigations' => '0', 'metric_chapter_investigations_unique' => '0',
        'metric_chapter_requests' => '0', 'metric_chapter_requests_unique' => '0', 'metric_title_investigations_unique' => '1', 'metric_title_requests_unique' => '1']
    : ['metric_investigations' => '1 + n % 7', 'metric_investigations_unique' => '1', 'metric_requests' => 'n % 5', 'metric_requests_unique' => '1'];
$names = implode(', ', array_keys($counts));
$sums = implode(', ', array_map(fn (string $name) => "sum($name)", array_keys($counts)));
$run("insert into metrics_counter_submission_daily (load_id, context_id, submission_id, date, $names) select 'filled', $home, s.submission_id, $date, ".implode(', ', $counts)." $works and n <= ".intdiv($days, 2));
$run("insert into metrics_counter_submission_monthly (context_id, submission_id, month, $names) select context_id, submission_id, {$month('date')} as month, $sums from metrics_counter_submission_daily group by context_id, submission_id, {$month('date')}");
$run("insert into metrics_context (load_id, context_id, date, metric) select 'filled', $home, {$day('2023-12-01', 'n')}, 100 + n % 50 from numbers where n <= 1000");

$run('drop table proofs');
$run('drop table given');

if ($isMySql) {
    $run('analyze table '.implode(', ', array_column(DB::select("select table_name as name from information_schema.tables where table_schema = database() and table_type = 'BASE TABLE'"), 'name')));
} else {
    $run('vacuum analyze');
}

echo "$published published works, ", DB::table('metrics_submission')->count(), " rows of usage\n";
