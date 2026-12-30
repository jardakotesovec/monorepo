<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Auth\Audit;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\User;
use Pkp\Core\Support\SystemInformation;

/** Tools for administrators. */
final readonly class SystemController
{
    public function __construct(private Audit $audit) {}

    /** Versions, limits, queue and schedule of the server. Without passwords and keys. */
    public function show(SystemInformation $information): JsonResponse
    {
        return response()->json(['data' => $information->all()]);
    }

    /** Everything in the cache is made anew when it is needed. */
    public function clearCache(Kernel $console): Response
    {
        $console->call('cache:clear');
        $console->call('view:clear');
        $console->call('lang:clear');
        $this->audit->record(AuditEvent::CacheCleared);

        return response()->noContent();
    }

    /** Sign out everybody, including the administrator who asks for it. */
    public function endAllSessions(Request $request): Response
    {
        if (config('session.driver') !== 'database') {
            throw new StateConflict('sessions_not_in_database', __('admin.expireSessions.notInDatabase'));
        }

        $this->audit->record(AuditEvent::AllSessionsEnded);

        DB::transaction(function () {
            User::query()->whereNotNull('remember_token')->toBase()->update(['remember_token' => null]);
            DB::table(config('session.table'))->delete();
        });

        // Or this one would be written again at the end of the request.
        $request->session()->invalidate();

        return response()->noContent();
    }
}
