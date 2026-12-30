<?php

use App\Http\Controllers\Site\MovedController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Pkp\Core\Models\Context as Journal;

/*
 * Addresses of versions 2 and 3 that are on other sites, in emails and in search engines. Included by routes/web/site.php.
 * index.php and the language in an address are the business of the middleware RewriteUrl and SetLocale. What has moved
 * within one kind of page is in the file of that kind.
 */

Route::controller(MovedController::class)->prefix('{context}')->group(function () {
    Route::get('article/{operation}/{address}/{galley?}', 'article')
        ->whereIn('operation', ['viewArticle', 'viewPDFInterstitial', 'viewDownloadInterstitial', 'viewSuppFile', 'viewRST'])->where('galley', '[^/]+');
    // The reading tools beside an article: how to cite, print, about the author.
    Route::get('rt/{topic}/{address}/{rest?}', 'aside')->where('rest', '.*');
    Route::get('comment/{operation}/{address}/{rest?}', 'aside')->where('rest', '.*');

    Route::get('issue/{operation}/{address}/{galley?}', 'issue')
        ->whereIn('operation', ['viewIssue', 'viewFile', 'viewDownloadInterstitial'])->where('galley', '[^/]+');

    Route::get('search/authors/{view?}', 'authors')->where('view', 'view');
});

// The JATS XML of an article, which its page had a link to.
Route::get('{context}/api/v1/submissions/{submission}/publications/{publication}/jats/download', fn (Journal $journal, int $submission, int $publication) => redirect()->to(
    url("$journal->path/article/jats/$submission/$publication"),
    301,
))->whereNumber(['submission', 'publication']);

// Of version 2. The query stays. Those that OMP and OPS have, too, are in routes/web/site/moved.php of the core.
foreach ([
    'about/editorialPolicies' => 'about',
    'about/journalSponsorship' => 'about',
    'search/titles' => 'issue/archive',
    'search/categories' => 'search',
    'search/categories/{id}' => 'search',
    'search/advanced' => 'search',
    'search/results' => 'search',
    'search/advancedResults' => 'search',
] as $old => $new) {
    Route::get("{contextOrSite}/$old", fn (Request $request, string $contextOrSite) => redirect()->to(
        url("$contextOrSite/$new").($request->getQueryString() ? "?{$request->getQueryString()}" : ''),
        301,
    ));
}
