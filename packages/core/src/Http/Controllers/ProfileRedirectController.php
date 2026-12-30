<?php

namespace Pkp\Core\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;

/** The site has no profile of its own: opens the one in a context of the user, or else in the first context. */
final class ProfileRedirectController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $contexts = Context::query()->orderBy('seq')->orderBy(ApplicationDefinition::current()->context()->key)->get()->filter(fn (Context $context) => $request->user()->can('view', $context));
        $context = $contexts->first(fn (Context $context) => $request->user()->accessIn($context)->roles !== []) ?? $contexts->first() ?? abort(404);

        return redirect("$context->path/user/profile");
    }
}
