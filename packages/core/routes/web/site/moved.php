<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
| Addresses of version 3 that every application had. They are on other sites, in emails and in search engines. index.php and
| the language in an address are the business of the middleware RewriteUrl and SetLocale.
*/

// From the path below the context to that of the page that took its place. The query stays.
foreach ([
    'about/index' => 'about',
    'about/history' => 'about',
    'about/siteMap' => 'about',
    'about/editorialTeamBio/{id}' => 'about/editorialMasthead',
    'gateway' => '',
    'gateway/index' => '',
    'invitation/confirmDecline' => 'invitation/decline',
    'invitation/create/userRoleAssignment' => 'management/settings/access/invite',
    'invitation/edit/{id}' => 'management/settings/access',
    'login/index' => 'login',
    'login/signIn' => 'login',
    'login/requestResetPassword' => 'login/lostPassword',
    'login/signOutAsUser' => 'login',
    'oai/index' => 'oai',
    'reviewResponse/requestAuthorResponse' => 'submissions',
    'search/index' => 'search',
    'search/search' => 'search',
    'search/similarDocuments' => 'search',
    'sitemap/index' => 'sitemap',
    'user' => 'user/profile',
    'user/index' => 'user/profile',
    'user/registerUser' => 'user/register',
    // The keys in such emails are not valid any more. After signing in a new one can be sent.
    'user/activateUser/{username}/{key}' => 'login',
] as $old => $new) {
    Route::get("{contextOrSite}/$old", fn (Request $request, string $contextOrSite) => redirect()->to(
        url(rtrim("$contextOrSite/$new", '/')).($request->getQueryString() ? "?{$request->getQueryString()}" : ''),
        301,
    ));
}

// A tab of the profile
Route::get('{contextOrSite}/user/profile/{tab}', fn (string $contextOrSite, string $tab) => redirect()->to(
    url("$contextOrSite/user/profile")."#$tab",
    301,
))->whereAlpha('tab');
