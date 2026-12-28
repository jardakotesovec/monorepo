<?php

use App\Http\Controllers\EditorialController;
use App\Http\Controllers\ProfileRedirectController;
use App\Models\Journal;
use App\Models\Site;
use Illuminate\Support\Facades\Route;

/*
| The pages of the editorial interface. All of them are the same page for the
| server; the browser decides what to show (resources/js/editorial/router.js).
| What a user may see and do is checked by the API. Only the administration is not
| even shown to others.
*/

Route::get('{journal}/{page}/{path?}', [EditorialController::class, 'journal'])
    ->whereIn('page', [
        'authorDashboard', 'dashboard', 'decision', 'dois', 'manageIssues', 'management', 'payments', 'plugins',
        'reviewer', 'stats', 'submission', 'submissions', 'workflow',
    ])
    ->where('path', '.*')
    ->middleware('auth')
    ->name('editorial');

// The administration of the site. The settings wizard works in a journal, so it is one of its pages.
Route::middleware('auth')->can('manage', Site::class)->group(function () {
    Route::get('index/admin/wizard/{id}', fn (string $id) => redirect()->to(
        url(Journal::query()->findOrFail($id)->path.'/management/settings/wizard'),
    ))->where('id', '[0-9]{1,9}');
    Route::get('index/admin/{path?}', [EditorialController::class, 'site'])->where('path', '.*')->name('administration');
});

// The own profile belongs to a journal, because roles and notifications do.
Route::get('index/user/profile', ProfileRedirectController::class)->middleware('auth')->name('site.profile');
Route::get('{journal}/user/profile', [EditorialController::class, 'journal'])->middleware('auth')->name('profile');
