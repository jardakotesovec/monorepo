<?php

namespace Pkp\Core\Http\Controllers\Api\Publications;

use BackedEnum;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Pkp\Core\Enums\ContributorType;
use Pkp\Core\Enums\CreditDegree;
use Pkp\Core\Enums\DataIdentifierType;
use Pkp\Core\Enums\DataRelationship;
use Pkp\Core\Http\Requests\Publications\SuggestTermsRequest;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ContributorRole;
use Pkp\Core\Models\CreditRole;
use Pkp\Core\Queries\TermSuggestions;
use Pkp\Core\Support\Term;

/** What the forms of a publication offer to choose from. */
final class LookupController
{
    public function contributorOptions(Context $context): JsonResponse
    {
        return response()->json(['data' => [
            'types' => $this->words(ContributorType::class),
            'roles' => $context->contributorRoles()->orderBy('contributor_role_id')->get()->map(fn (ContributorRole $role) => [
                'id' => $role->id,
                'name' => $role->name,
                'type' => Str::camel($role->contributor_role_identifier->name),
            ]),
            'creditRoles' => CreditRole::query()->orderBy('credit_role_id')->get()->map(fn (CreditRole $role) => [
                'id' => $role->id,
                'identifier' => $role->credit_role_identifier,
                'name' => $role->name(),
            ]),
            'creditDegrees' => $this->words(CreditDegree::class),
            'requiresCompetingInterests' => $context->require_author_competing_interests,
        ]]);
    }

    public function dataCitationOptions(Context $context): JsonResponse
    {
        return response()->json(['data' => [
            'relationshipTypes' => $this->words(DataRelationship::class),
            'identifierTypes' => $this->words(DataIdentifierType::class),
        ]]);
    }

    /** Terms that articles of the context have already, and those of a classification that it uses. */
    public function terms(SuggestTermsRequest $request, Context $context, TermSuggestions $suggestions): JsonResponse
    {
        return response()->json([
            /** @var list<Term> */
            'data' => $suggestions->find(
                $context,
                $request->vocabulary(),
                $request->validated('locale', app()->getLocale()),
                $request->validated('search') ?? '',
            ),
        ]);
    }

    /**
     * @param  class-string<BackedEnum>  $enum
     * @return list<string>
     */
    private function words(string $enum): array
    {
        return array_map(fn (BackedEnum $case) => Str::camel($case->name), $enum::cases());
    }
}
