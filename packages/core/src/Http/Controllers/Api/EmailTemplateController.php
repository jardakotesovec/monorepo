<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Mail\SaveEmailTemplate;
use Pkp\Core\Http\Requests\ListEmailTemplatesRequest;
use Pkp\Core\Http\Requests\ResetEmailTemplatesRequest;
use Pkp\Core\Http\Requests\SaveEmailTemplateRequest;
use Pkp\Core\Http\Resources\EmailTemplateResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Queries\EmailTemplateList;

/** The texts of the emails that the application sends. A context can change them and add more to choose from. */
final readonly class EmailTemplateController
{
    public function __construct(private EmailTemplateList $templates) {}

    /** The ones to choose from for an email: `?email=REVIEW_REQUEST`. */
    public function index(ListEmailTemplatesRequest $request, Context $context): AnonymousResourceCollection
    {
        return EmailTemplateResource::collection($request->filter($this->templates->usableBy($request->user(), $context)));
    }

    public function show(Request $request, Context $context, string $key): EmailTemplateResource
    {
        return new EmailTemplateResource($this->templates->usableBy($request->user(), $context)[$key] ?? abort(404));
    }

    /** One more text for an email. */
    public function store(SaveEmailTemplateRequest $request, Context $context, SaveEmailTemplate $save): JsonResponse
    {
        return new EmailTemplateResource($save->handle($context, $context->emailTemplates()->make(), $request->changes()))->response()->setStatusCode(201);
    }

    /** Changing an installed text makes a version of the context. */
    public function update(SaveEmailTemplateRequest $request, Context $context, string $key, SaveEmailTemplate $save): EmailTemplateResource
    {
        return new EmailTemplateResource($save->handle($context, $this->templates->all($context)[$key] ?? abort(404), $request->changes()));
    }

    /** Deletes an additional template, or goes back to the installed text. */
    public function destroy(Context $context, string $key): Response
    {
        $context->emailTemplates()->where('email_key', $key)->firstOrFail()->delete();

        return response()->noContent();
    }

    /** Goes back to all installed texts. */
    public function reset(ResetEmailTemplatesRequest $request, Context $context): JsonResponse
    {
        $templates = $context->emailTemplates()
            ->when(! $request->boolean('deleteAdditional'), fn ($query) => $query->whereNull('alternate_to'))
            ->get();

        DB::transaction(fn () => $templates->each->delete());

        return response()->json(['data' => [/** @var list<string> */ 'keys' => $templates->pluck('email_key')]]);
    }
}
