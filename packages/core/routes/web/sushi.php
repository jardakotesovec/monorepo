<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Models\Context;

/* Included by routes/web.php. Harvesters of COUNTER_SUSHI know this address from version 3. */

Route::get('{context}/api/v1/stats/sushi/{path}', fn (Request $request, ApplicationDefinition $application, Context $context, string $path) => redirect()->to(
    "/api/v2/{$application->context()->api}/$context->path/sushi/$path".($request->getQueryString() ? '?'.$request->getQueryString() : ''),
    308,
))->where('path', '(status|members|reports(/[a-z0-9_]+)?)')->name('sushi.old');
