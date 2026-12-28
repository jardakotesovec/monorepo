<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Accounts\StopImpersonation;
use App\Auth\StartPage;
use App\Support\CurrentJournal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The way back to the own account from the menu of every page. */
final readonly class ImpersonationController
{
    public function destroy(Request $request, StopImpersonation $stop, CurrentJournal $journal): RedirectResponse
    {
        $user = $stop->handle($request->user()) ?? $request->user();

        return redirect()->to(StartPage::of($user, $journal->get()));
    }
}
