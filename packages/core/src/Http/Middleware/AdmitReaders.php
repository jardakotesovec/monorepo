<?php

namespace Pkp\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Pkp\Core\Enums\Role;
use Pkp\Core\Files\EmbeddedFileKey;
use Pkp\Core\Models\Context;
use Pkp\Core\Routing\Page;
use Pkp\Core\Support\CurrentContext;
use Symfony\Component\HttpFoundation\Response;

/**
 * Who can see the public pages: everybody, unless the context is not enabled,
 * which is for its people only, or wants readers to sign in. The key of a
 * picture in a full text stands for the reader who got the text.
 */
final readonly class AdmitReaders
{
    public function __construct(private CurrentContext $context, private EmbeddedFileKey $key) {}

    public function handle(Request $request, Closure $next): Response
    {
        $context = $this->context->get();

        if ($context === null || ($context->enabled && ! $context->restrict_site_access) || $this->key->isValid($request)) {
            return $next($request);
        }

        if ($request->user() === null) {
            return $request->expectsJson() ? abort(401) : redirect()->guest(Page::of($context, 'login'));
        }

        abort_unless($context->enabled || $this->belongsTo($request, $context), 403, __('site.journalNotEnabled'));

        return $next($request);
    }

    private function belongsTo(Request $request, Context $context): bool
    {
        $access = $request->user()->accessIn($context);

        return $access->isSiteAdmin || $access->hasRole(...Role::cases());
    }
}
