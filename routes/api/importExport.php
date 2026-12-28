<?php

use App\Http\Controllers\Api\ImportExport\ToolController;
use App\Http\Controllers\Api\ImportExport\ToolRunController;
use App\Models\ToolRun;
use Illuminate\Support\Facades\Route;

/* Included by routes/api.php inside journals/{journal}. The tools are plugins, see ImportExportTool. */

Route::controller(ToolController::class)->prefix('tools')->name('tools.')->group(function () {
    Route::get('/', 'index')->can('viewAny', [ToolRun::class, 'journal'])->name('index');
    Route::get('{tool}', 'show')->can('create', [ToolRun::class, 'journal', 'tool'])->name('show');
    Route::get('{tool}/operations/{operation}/choices', 'choices')->can('create', [ToolRun::class, 'journal', 'tool'])->name('choices');
});

Route::controller(ToolRunController::class)->name('toolRuns.')->group(function () {
    Route::post('tools/{tool}/runs', 'store')->can('create', [ToolRun::class, 'journal', 'tool'])->name('store');

    Route::prefix('toolRuns')->group(function () {
        Route::get('/', 'index')->can('viewAny', [ToolRun::class, 'journal'])->name('index');
        Route::get('{toolRun}', 'show')->can('view', 'toolRun')->name('show');
        Route::delete('{toolRun}', 'destroy')->can('delete', 'toolRun')->name('destroy');
        Route::get('{toolRun}/file', 'file')->can('view', 'toolRun')->name('file');
    });
});
