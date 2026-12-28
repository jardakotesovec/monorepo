<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\EmailResource;
use App\Mail\Mailables;
use App\Models\Journal;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** What the application sends, to whom, and what the texts can contain. */
final readonly class EmailController
{
    public function __construct(private Mailables $mailables) {}

    /** Without those that are switched off in the settings of the journal. */
    public function index(Journal $journal): AnonymousResourceCollection
    {
        return EmailResource::collection($this->mailables->in($journal)->values());
    }

    public function show(Journal $journal, string $key): EmailResource
    {
        return new EmailResource($this->mailables->in($journal)[$key] ?? abort(404));
    }
}
