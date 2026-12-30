<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\EditorialController;
use Pkp\Core\Http\Controllers\ProfileRedirectController;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;

/*
| The pages of the editorial interface. All of them are the same page for the
| server; the browser decides what to show (resources/js/editorial/routes.js).
| What a user may see and do is checked by the API. Only the administration is not
| even shown to others. An application sets $pages: the first parts of the addresses
| of its own pages.
*/

/** @var list<string> $pages */
Route::get('{context}/{page}/{path?}', [EditorialController::class, 'context'])
    ->whereIn('page', [
        'authorDashboard', 'dashboard', 'decision', 'management', 'plugins', 'submission', 'submissions', 'workflow', ...$pages,
    ])
    ->where('path', '.*')
    ->middleware('auth')
    ->name('editorial');

// The administration of the site. The settings wizard works in a context, so it is one of its pages.
Route::middleware('auth')->can('manage', Site::class)->group(function () {
    Route::get('index/admin/wizard/{id}', fn (string $id) => redirect()->to(
        url(Context::query()->findOrFail($id)->path.'/management/settings/wizard'),
    ))->where('id', '[0-9]{1,9}');
    Route::get('index/admin/{path?}', [EditorialController::class, 'site'])->where('path', '.*')->name('administration');
});

// The own profile belongs to a context, because roles and notifications do.
Route::get('index/user/profile', ProfileRedirectController::class)->middleware('auth')->name('site.profile');
Route::get('{context}/user/profile', [EditorialController::class, 'context'])->middleware('auth')->name('profile');
