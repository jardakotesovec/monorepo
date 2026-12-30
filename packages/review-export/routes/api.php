<?php

use Illuminate\Support\Facades\Route;
use Pkp\ReviewExport\ReviewExportController;

/* Included by routes/api.php of an application, inside its contexts. */

Route::get('submissions/{submission}/reviewAssignments/{reviewAssignment}/export', ReviewExportController::class)
    ->can('view', 'reviewAssignment')->name('submissions.reviewAssignments.export');
