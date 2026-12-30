<?php

namespace Pkp\Core\Http\Resources\Publications;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Pkp\Core\Fields\Field;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\Affiliation;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ContributorRole;
use Pkp\Core\Models\CreditRole;

/**
 * Only for those who may know who wrote it, see PublicationPolicy::viewAuthors().
 * A reviewer gets what readers will see.
 *
 * @mixin Contributor
 */
final class ContributorResource extends Resource
{
    public const array RELATIONS = ['affiliations', 'roles', 'creditRoles'];

    private const array PRIVATE = ['competing_interests', 'orcid_verification_requested'];

    public function toArray(Request $request): array
    {
        $isComplete = Gate::allows('viewDetails', $this->publication);

        return [
            'id' => $this->id,
            'type' => $this->enum($this->contributor_type),
            // As readers see it.
            'name' => $this->resource->name(),
            ...$this->fields(fn (Field $field) => $isComplete || (! in_array($field->name, self::PRIVATE, true) && $field->plugin === null)),
            ...$isComplete ? [
                'email' => $this->email,
                // The names of a response to the reviews are lost with the contributor.
                'hasAuthorResponse' => (bool) $this->resource->getAttribute('author_responses_exists'),
            ] : [],
            'includeInBrowse' => $this->include_in_browse,
            'isPrimaryContact' => $this->id === $this->publication->primary_contact_id,
            'roles' => $this->roles->map(fn (ContributorRole $role) => ['id' => $role->id, 'name' => $role->name])->values(),
            'creditRoles' => $this->creditRoles->map(fn (CreditRole $role) => [
                'creditRoleId' => $role->id,
                'name' => $role->name(),
                'degree' => $this->enum($role->credit->credit_degree),
            ])->values(),
            'affiliations' => $this->affiliations->map(fn (Affiliation $affiliation) => [
                'ror' => $affiliation->ror,
                'name' => $affiliation->ror === null ? $affiliation->name : null,
                'displayName' => $affiliation->displayName(),
            ])->values(),
        ];
    }
}
