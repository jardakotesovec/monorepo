<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Pkp\Core\Http\Resources\EmailResource;
use Pkp\Core\Mail\Mailables;
use Pkp\Core\Models\Context;

/** What the application sends, to whom, and what the texts can contain. */
final readonly class EmailController
{
    public function __construct(private Mailables $mailables) {}

    /** Without those that are switched off in the settings of the context. */
    public function index(Context $context): AnonymousResourceCollection
    {
        return EmailResource::collection($this->mailables->in($context)->values());
    }

    public function show(Context $context, string $key): EmailResource
    {
        return new EmailResource($this->mailables->in($context)[$key] ?? abort(404));
    }
}
