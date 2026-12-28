<?php

namespace App\Http\Controllers\Api;

use App\Actions\Mail\SaveEmailTemplate;
use App\Http\Requests\ListEmailTemplatesRequest;
use App\Http\Requests\ResetEmailTemplatesRequest;
use App\Http\Requests\SaveEmailTemplateRequest;
use App\Http\Resources\EmailTemplateResource;
use App\Models\Journal;
use App\Queries\EmailTemplateList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/** The texts of the emails that the application sends. A journal can change them and add more to choose from. */
final readonly class EmailTemplateController
{
    public function __construct(private EmailTemplateList $templates) {}

    /** The ones to choose from for an email: `?email=REVIEW_REQUEST`. */
    public function index(ListEmailTemplatesRequest $request, Journal $journal): AnonymousResourceCollection
    {
        return EmailTemplateResource::collection($request->filter($this->templates->usableBy($request->user(), $journal)));
    }

    public function show(Request $request, Journal $journal, string $key): EmailTemplateResource
    {
        return new EmailTemplateResource($this->templates->usableBy($request->user(), $journal)[$key] ?? abort(404));
    }

    /** One more text for an email. */
    public function store(SaveEmailTemplateRequest $request, Journal $journal, SaveEmailTemplate $save): JsonResponse
    {
        return new EmailTemplateResource($save->handle($journal, $journal->emailTemplates()->make(), $request->changes()))->response()->setStatusCode(201);
    }

    /** Changing an installed text makes a version of the journal. */
    public function update(SaveEmailTemplateRequest $request, Journal $journal, string $key, SaveEmailTemplate $save): EmailTemplateResource
    {
        return new EmailTemplateResource($save->handle($journal, $this->templates->all($journal)[$key] ?? abort(404), $request->changes()));
    }

    /** Deletes an additional template, or goes back to the installed text. */
    public function destroy(Journal $journal, string $key): Response
    {
        $journal->emailTemplates()->where('email_key', $key)->firstOrFail()->delete();

        return response()->noContent();
    }

    /** Goes back to all installed texts. */
    public function reset(ResetEmailTemplatesRequest $request, Journal $journal): JsonResponse
    {
        $templates = $journal->emailTemplates()
            ->when(! $request->boolean('deleteAdditional'), fn ($query) => $query->whereNull('alternate_to'))
            ->get();

        DB::transaction(fn () => $templates->each->delete());

        return response()->json(['data' => [/** @var list<string> */ 'keys' => $templates->pluck('email_key')]]);
    }
}
