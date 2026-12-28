<?php

namespace App\Http\Controllers\Api\Publications;

use App\Enums\ContributorType;
use App\Enums\CreditDegree;
use App\Enums\DataIdentifierType;
use App\Enums\DataRelationship;
use App\Http\Requests\Publications\SuggestTermsRequest;
use App\Models\ContributorRole;
use App\Models\CreditRole;
use App\Models\Journal;
use App\Queries\TermSuggestions;
use BackedEnum;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

/** What the forms of a publication offer to choose from. */
final class LookupController
{
    public function contributorOptions(Journal $journal): JsonResponse
    {
        return response()->json(['data' => [
            'types' => $this->words(ContributorType::class),
            'roles' => $journal->contributorRoles()->orderBy('contributor_role_id')->get()->map(fn (ContributorRole $role) => [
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
            'requiresCompetingInterests' => $journal->require_author_competing_interests,
        ]]);
    }

    public function dataCitationOptions(Journal $journal): JsonResponse
    {
        return response()->json(['data' => [
            'relationshipTypes' => $this->words(DataRelationship::class),
            'identifierTypes' => $this->words(DataIdentifierType::class),
        ]]);
    }

    /** Terms that articles of the journal have already. */
    public function terms(SuggestTermsRequest $request, Journal $journal, TermSuggestions $suggestions): JsonResponse
    {
        return response()->json(['data' => $suggestions->find(
            $journal,
            $request->vocabulary(),
            $request->validated('locale', app()->getLocale()),
            $request->validated('search') ?? '',
        )]);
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
