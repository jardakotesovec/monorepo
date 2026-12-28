<?php

use App\Http\Controllers\Api\DecisionController;
use App\Http\Controllers\Api\ParticipantController;
use App\Http\Controllers\Api\Submissions\EditorialSubmissionController;
use App\Http\Controllers\Api\Submissions\SubmissionFilterController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\TaskTemplateController;
use App\Models\Decision;
use App\Models\EditorialTask;
use App\Models\EditorialTaskTemplate;
use App\Models\StageAssignment;
use Illuminate\Support\Facades\Route;

/* Included by routes/api.php inside journals/{journal}. */

// Also for authors, whose list has the same filters.
Route::get('submissionFilters', SubmissionFilterController::class)->can('view', 'journal')->name('submissionFilters');

Route::controller(EditorialSubmissionController::class)->group(function () {
    Route::get('submissions', 'index')->can('useEditorialTools', 'journal')->name('submissions.index');
    Route::get('submissionViews', 'views')->can('useEditorialTools', 'journal')->name('submissionViews.index');
    // Authors can do this too. The request asks for each of them.
    Route::delete('submissions', 'destroyDrafts')->middleware('own')->name('submissions.destroyDrafts');
});

Route::prefix('submissions/{submission}')->name('submissions.')->group(function () {
    Route::controller(DecisionController::class)->group(function () {
        Route::get('decisions', 'index')->can('viewAny', [Decision::class, 'submission'])->name('decisions.index');
        Route::post('decisions', 'store')->can('create', [Decision::class, 'submission'])->name('decisions.store');
        Route::get('possibleDecisions', 'possible')->can('viewAny', [Decision::class, 'submission'])->name('possibleDecisions.index');
        Route::get('possibleDecisions/{type}', 'steps')->can('create', [Decision::class, 'submission'])->name('possibleDecisions.show');
    });

    Route::controller(ParticipantController::class)->group(function () {
        Route::get('participants', 'index')->can('viewAny', [StageAssignment::class, 'submission'])->name('participants.index');
        Route::post('participants', 'store')->can('create', [StageAssignment::class, 'submission'])->name('participants.store');
        Route::patch('participants/{stageAssignment}', 'update')->can('update', 'stageAssignment')->name('participants.update');
        Route::delete('participants/{stageAssignment}', 'destroy')->can('delete', 'stageAssignment')->name('participants.destroy');
        Route::get('participantCandidates', 'candidates')->can('create', [StageAssignment::class, 'submission'])->name('participantCandidates');
    });

    Route::controller(TaskController::class)->prefix('tasks')->name('tasks.')->group(function () {
        Route::get('/', 'index')->can('viewAny', [EditorialTask::class, 'submission'])->name('index');
        Route::post('/', 'store')->can('create', [EditorialTask::class, 'submission'])->name('store');
        Route::get('{task}', 'show')->can('view', 'task')->name('show');
        Route::patch('{task}', 'update')->can('update', 'task')->name('update');
        Route::delete('{task}', 'destroy')->can('delete', 'task')->name('destroy');
        Route::post('{task}/start', 'start')->can('update', 'task')->name('start');
        Route::post('{task}/close', 'close')->can('update', 'task')->name('close');
        Route::post('{task}/reopen', 'reopen')->can('reopen', 'task')->name('reopen');
        Route::get('{task}/activity', 'activity')->can('update', 'task')->name('activity');
        Route::post('{task}/messages', 'addMessage')->can('reply', 'task')->name('messages.store');
        Route::delete('{task}/messages/{note}', 'destroyMessage')->can('deleteMessage', ['task', 'note'])->name('messages.destroy');
    });
    Route::get('taskCandidates', [TaskController::class, 'candidates'])->can('create', [EditorialTask::class, 'submission'])->name('taskCandidates');
    Route::get('taskTemplates', [TaskTemplateController::class, 'usable'])->can('create', [EditorialTask::class, 'submission'])->name('taskTemplates');
});

Route::controller(TaskTemplateController::class)->prefix('taskTemplates')->name('taskTemplates.')->group(function () {
    Route::get('/', 'index')->can('viewAny', [EditorialTaskTemplate::class, 'journal'])->name('index');
    Route::post('/', 'store')->can('create', [EditorialTaskTemplate::class, 'journal'])->name('store');
    Route::get('variables', 'variables')->can('viewAny', [EditorialTaskTemplate::class, 'journal'])->name('variables');
    Route::get('{taskTemplate}', 'show')->can('view', 'taskTemplate')->name('show');
    Route::patch('{taskTemplate}', 'update')->can('update', 'taskTemplate')->name('update');
    Route::delete('{taskTemplate}', 'destroy')->can('delete', 'taskTemplate')->name('destroy');
});
