<?php

namespace Pkp\Core\Actions\Publications;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Concerns\LocksSubmission;
use Pkp\Core\Enums\ContributorType;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;

/** Adds somebody to the contributors of a version, or changes them. The first one becomes the primary contact. */
final readonly class SaveContributor
{
    use LocksSubmission;

    /** What a type of contributor cannot have. */
    private const array NOT = [
        ContributorType::Person->value => ['organization_name', 'ror'],
        ContributorType::Organization->value => ['given_name', 'family_name', 'preferred_public_name'],
        ContributorType::Anonymous->value => [
            'given_name', 'family_name', 'preferred_public_name', 'organization_name', 'ror', 'url', 'biography', 'competing_interests',
        ],
    ];

    public function __construct(private MarkPublicationChanged $mark) {}

    /**
     * @param  array<string, mixed>  $changes  by attribute name, and
     *                                         affiliations: list<array{ror?: string|null, name?: array<string, string>|null}>,
     *                                         role_ids: list<int> of the context,
     *                                         credit_roles: array<int, CreditDegree|null> degree by id of the role
     */
    public function handle(Publication $publication, Contributor $contributor, array $changes, ?User $actor): Contributor
    {
        return DB::transaction(function () use ($publication, $contributor, $changes, $actor) {
            $this->lockVersions($publication);

            $contributor->patch(Arr::except($changes, ['affiliations', 'role_ids', 'credit_roles']));
            $this->clearOtherTypes($contributor);
            $contributor->publication()->associate($publication)->save();

            if ($contributor->contributor_type === ContributorType::Anonymous) {
                $changes['affiliations'] = [];
            }

            if (isset($changes['affiliations'])) {
                $contributor->affiliations()->delete();
                $contributor->affiliations()->createMany($changes['affiliations']);
            }

            if (isset($changes['role_ids'])) {
                $contributor->roles()->sync($changes['role_ids']);
            }

            if (isset($changes['credit_roles'])) {
                $contributor->creditRoles()->sync(Arr::map($changes['credit_roles'], fn ($degree) => ['credit_degree' => $degree]));
            }

            if ($publication->primary_contact_id === null) {
                $publication->update(['primary_contact_id' => $contributor->id]);
            }

            $this->mark->handle($publication, $actor, isMetadata: false);

            return $contributor;
        });
    }

    private function clearOtherTypes(Contributor $contributor): void
    {
        $contributor->fill(array_fill_keys(self::NOT[$contributor->contributor_type->value], null));

        // A link that waits for the person must not give an iD to something else.
        if ($contributor->contributor_type !== ContributorType::Person) {
            $contributor->clearOrcid();
        }
    }
}
