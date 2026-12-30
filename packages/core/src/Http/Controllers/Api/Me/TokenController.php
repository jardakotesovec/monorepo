<?php

namespace Pkp\Core\Http\Controllers\Api\Me;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\PersonalAccessToken;
use Pkp\Core\Auth\Audit;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Http\Requests\Me\CreateTokenRequest;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;

/** Tokens with which programs use the API in the name of the user. */
final readonly class TokenController
{
    public function __construct(private Audit $audit) {}

    public function index(Request $request, Context $context): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'data' => $user->tokens()->orderBy('id')->get()->map($this->describe(...)),
            // A key of the first API still works until it is deleted.
            'meta' => ['hasLegacyKey' => filled($user->api_key) && $user->api_key_enabled === true],
        ]);
    }

    /** The token itself is in this answer only. */
    public function store(CreateTokenRequest $request, Context $context): JsonResponse
    {
        $expires = $request->validated('expiresAt');
        $token = $request->user()->createToken($request->validated('name'), expiresAt: $expires ? Carbon::parse($expires) : null);
        $this->audit->record(AuditEvent::ApiTokenCreated, ['tokenId' => $token->accessToken->id]);

        return response()->json(['data' => [...$this->describe($token->accessToken), 'token' => $token->plainTextToken]], 201);
    }

    public function destroy(Request $request, Context $context, int $accessToken): Response
    {
        $request->user()->tokens()->findOrFail($accessToken)->delete();
        $this->audit->record(AuditEvent::ApiTokenDeleted, ['tokenId' => $accessToken]);

        return response()->noContent();
    }

    public function destroyLegacyKey(Request $request, Context $context): Response
    {
        $request->user()->update(['api_key' => null, 'api_key_enabled' => false]);
        $this->audit->record(AuditEvent::ApiTokenDeleted, ['tokenId' => 'legacy']);

        return response()->noContent();
    }

    /** @return array<string, mixed> */
    private function describe(PersonalAccessToken $token): array
    {
        return [
            'id' => $token->id,
            'name' => $token->name,
            'createdAt' => $token->created_at?->toIso8601String(),
            'lastUsedAt' => $token->last_used_at?->toIso8601String(),
            'expiresAt' => $token->expires_at?->toIso8601String(),
        ];
    }
}
