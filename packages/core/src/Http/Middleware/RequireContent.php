<?php

namespace Pkp\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Files\EmbeddedFileKey;
use Pkp\Core\Support\CurrentContext;
use Symfony\Component\HttpFoundation\Response;

/**
 * For issues and articles. Some contexts use the application for their editorial work only and publish elsewhere.
 * Their editors still can look at them, also at the pictures in a full text, which come with a key.
 */
final readonly class RequireContent
{
    public function __construct(private CurrentContext $context, private EmbeddedFileKey $key) {}

    public function handle(Request $request, Closure $next): Response
    {
        $context = $this->context->get();

        abort_if(
            $context?->publishing_mode === PublishingMode::None && ! $request->user()?->can('viewUnpublished', $context) && ! $this->key->isValid($request),
            403,
            __('site.contentNotOnline'),
        );

        return $next($request);
    }
}
