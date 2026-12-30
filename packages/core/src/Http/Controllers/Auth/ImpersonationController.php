<?php

namespace Pkp\Core\Http\Controllers\Auth;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pkp\Core\Actions\Accounts\StopImpersonation;
use Pkp\Core\Auth\StartPage;
use Pkp\Core\Support\CurrentContext;

/** The way back to the own account from the menu of every page. */
final readonly class ImpersonationController
{
    public function destroy(Request $request, StopImpersonation $stop, CurrentContext $context): RedirectResponse
    {
        $user = $stop->handle($request->user()) ?? $request->user();

        return redirect()->to(StartPage::of($user, $context->get()));
    }
}
