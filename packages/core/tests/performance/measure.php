<?php

/*
| Asks for the pages and the answers of the API that read the most, and says how many queries each needs and how long it takes:
|
|   DB_DATABASE={a filled database} php ../../packages/core/tests/performance/measure.php [times] [a part of the addresses]
|
| Run it in the directory of the application, see docs/refactor/performance.md for the database. Each address is asked for in
| an application of its own, as a server would do it. The time is the median. Statements over 100 ms are printed below.
*/

use Illuminate\Contracts\Console\Kernel as Console;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\Component;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

const SLOW = 100;
// Each application leaves something behind.
ini_set('memory_limit', -1);

require getcwd().'/vendor/autoload.php';

function start(): Application
{
    // What the last request has left in static properties.
    Component::flushCache();
    Component::forgetComponentsResolver();
    Component::forgetFactory();
    Model::clearBootedModels();

    $app = require getcwd().'/bootstrap/app.php';
    $app->make(Console::class)->bootstrap();
    config(['app.debug' => false, 'session.driver' => 'array', 'cache.default' => 'array', 'logging.default' => 'null']);

    return $app;
}

/** @return array{int, float, list<QueryExecuted>, float} status, milliseconds, queries and the milliseconds of all queries */
function ask(string $address, ?int $userId): array
{
    $app = start();
    $userId === null || Auth::guard('web')->setUser(User::findOrFail($userId));
    $queries = [];
    DB::listen(function (QueryExecuted $query) use (&$queries) {
        $queries[] = $query;
    });
    $host = 'http://127.0.0.1';
    $request = Request::create($host.$address, server: str_starts_with($address, '/api/')
        ? ['HTTP_ACCEPT' => 'application/json', 'HTTP_REFERER' => "$host/"]
        : ['HTTP_ACCEPT' => 'text/html']);

    $began = hrtime(true);
    $response = $app->make(Kernel::class)->handle($request);
    // Some answers are written while they are sent.
    ob_start(fn () => '', 65536);
    $response->sendContent();
    ob_end_clean();
    $milliseconds = (hrtime(true) - $began) / 1e6;
    $app->flush();

    return [$response->getStatusCode(), $milliseconds, $queries, array_sum(array_column($queries, 'time'))];
}

start();
[, $times, $part] = $argv + [1 => 5, 2 => ''];
$application = config('pkp.app');
$context = Context::query()->orderByDesc('enabled')->firstOrFail();
$path = $context->getAttribute('path');
$published = Submission::query()->where('context_id', $context->id)->where('status', 3)->orderByDesc('submission_id')->firstOrFail();
$inReview = Submission::query()->inReview()->where('context_id', $context->id)->has('currentReviewRound')->orderByDesc('submission_id')->first();
$manager = User::query()->whereHas('memberships.userGroup', fn ($groups) => $groups->where('context_id', $context->id)->where('role_id', Role::Manager))->min('user_id');
$category = DB::table('categories')->where('context_id', $context->id)->max('path');
$work = "submissions/$published->id";
$version = "$work/publications/$published->current_publication_id";
$candidates = $inReview === null ? null : "submissions/$inReview->id/reviewerCandidates?reviewRoundId={$inReview->currentReviewRound->id}";

$pages = [
    '',
    ...match ($application) {
        'ojs' => ['/issue/archive', '/issue/view/'.DB::table('publications')->where('publication_id', $published->current_publication_id)->value('issue_id'), "/article/view/$published->id"],
        'omp' => ['/catalog', '/catalog?page=200', '/catalog/series/'.DB::table('series')->min('path'), "/catalog/book/$published->id"],
        default => ['/preprints', '/preprints?page=200', "/preprint/view/$published->id"],
    },
    ($application === 'ops' ? '/preprints' : '/catalog')."/category/$category", '/search?query=theory', '/search?query=large+data',
    '/oai?verb=ListRecords&metadataPrefix=oai_dc', '/sitemap', '/sitemap/1', '/gateway/plugin/WebFeedGatewayPlugin/atom',
];
$answers = [
    'submissions', 'submissions?page=200', 'submissions?view=active', 'submissions?view=published', 'submissions?search=theory', 'submissionViews', 'me/submissions',
    $work, "$work/files", "$work/activity", "$work/participants", $version, "$version/publishing", "$version/contributors",
    ...$candidates === null ? [] : [$candidates, "$candidates&search=ma"],
    ...$application === 'omp' ? ['catalog', 'catalog?search=theory'] : [],
    'users', 'users?search=ma', 'users?sort=-registeredAt', 'dois/submissions', 'dois/submissions?filter=needsDoi', 'dois/submissions?filter=unregistered', 'dois/submissions?search=theory',
    ...array_map(fn (string $numbers) => "statistics/publications$numbers", [
        '?startDate=2025-05-01&endDate=2025-05-31', '', '?search=theory', '/timeline?interval=month', '/countries', '/cities', '/files',
    ]),
    'statistics/context', 'statistics/editorial', 'statistics/users', 'comments', 'me/notifications', 'search?query=theory',
    'sushi/reports/pr?customer_id=0&begin_date=2025-01&end_date=2025-12', 'sushi/reports/'.($application === 'omp' ? 'tr' : 'ir').'?customer_id=0&begin_date=2025-01&end_date=2025-12',
];
$addresses = [
    ...array_fill_keys(array_map(fn (string $page) => "/$path/en$page", $pages), null),
    ...array_fill_keys(array_map(fn (string $answer) => "/api/v2/{$context->getTable()}/$path/$answer", $answers), $manager),
];

echo " Status  Queries       ms  of these the database\n";

foreach (array_filter($addresses, fn (string $address) => str_contains($address, $part), ARRAY_FILTER_USE_KEY) as $address => $userId) {
    $results = array_map(fn () => ask($address, $userId), range(1, $times));
    usort($results, fn (array $a, array $b) => $a[1] <=> $b[1]);
    [$status, $time, $queries, $ofDatabase] = $results[intdiv(count($results), 2)];
    printf("%7d %8d %8d %8d  %s\n", $status, count($queries), $time, $ofDatabase, $address);

    foreach ($queries as $query) {
        $query->time < SLOW || printf("%25d ms: %s\n", $query->time, $query->toRawSql());
    }
}
