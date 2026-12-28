<?php

use App\Http\Controllers\Site\MovedController;
use App\Models\Journal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
 * Addresses of versions 2 and 3 that are on other sites, in emails and in search engines. Included by routes/web/site.php.
 * index.php and the language in an address are the business of the middleware RewriteUrl and SetLocale. What has moved
 * within one kind of page is in the file of that kind.
 */

Route::controller(MovedController::class)->prefix('{journal}')->group(function () {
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
Route::get('{journal}/api/v1/submissions/{submission}/publications/{publication}/jats/download', fn (Journal $journal, int $submission, int $publication) => redirect()->to(
    url("$journal->path/article/jats/$submission/$publication"),
    301,
))->whereNumber(['submission', 'publication']);

// From the path below the journal to that of the page that took its place. The query stays.
foreach ([
    'about/index' => 'about',
    'about/editorialPolicies' => 'about',
    'about/history' => 'about',
    'about/journalSponsorship' => 'about',
    'about/siteMap' => 'about',
    'about/editorialTeamBio/{id}' => 'about/editorialMasthead',
    'gateway' => '',
    'gateway/index' => '',
    'invitation/confirmDecline' => 'invitation/decline',
    'login/index' => 'login',
    'login/signIn' => 'login',
    'login/requestResetPassword' => 'login/lostPassword',
    'login/signOutAsUser' => '',
    'reviewResponse/requestAuthorResponse' => 'submissions',
    'search/titles' => 'issue/archive',
    'search/categories' => 'search',
    'search/categories/{id}' => 'search',
    'search/advanced' => 'search',
    'search/results' => 'search',
    'search/advancedResults' => 'search',
    'user' => 'user/profile',
    'user/index' => 'user/profile',
    'user/registerUser' => 'user/register',
    // The keys in such emails are not valid any more. After signing in a new one can be sent.
    'user/activateUser/{username}/{key}' => 'login',
] as $old => $new) {
    Route::get("{journalOrSite}/$old", fn (Request $request, string $journalOrSite) => redirect()->to(
        url(rtrim("$journalOrSite/$new", '/')).($request->getQueryString() ? "?{$request->getQueryString()}" : ''),
        301,
    ));
}

// A tab of the profile
Route::get('{journalOrSite}/user/profile/{tab}', fn (string $journalOrSite, string $tab) => redirect()->to(
    url("$journalOrSite/user/profile")."#$tab",
    301,
))->whereAlpha('tab');
