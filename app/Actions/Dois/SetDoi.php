<?php

namespace App\Actions\Dois;

use App\Dois\DoiAssigner;
use App\Dois\DoiSettings;
use App\Enums\DoiStatus;
use App\Enums\DoiType;
use App\Exceptions\StateConflict;
use App\Models\Doi;
use App\Models\Galley;
use App\Models\Issue;
use App\Models\Publication;
use App\Models\ReviewAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Type in a DOI, change or remove it. What shares it, i.e. other versions, changes too. */
final readonly class SetDoi
{
    public function __construct(private DoiAssigner $assigner) {}

    public function handle(Publication|Galley|Issue|ReviewAssignment $item, DoiSettings $settings, ?string $name, User $actor): ?Doi
    {
        return DB::transaction(function () use ($item, $settings, $name, $actor): ?Doi {
            $this->assigner->lock();
            $item->refresh();
            $doi = $item->doi_id === null ? null : Doi::query()->lockForUpdate()->find($item->doi_id);

            if ($doi?->doi === $name) {
                return $doi;
            }

            if ($doi !== null && in_array($doi->status, [DoiStatus::Submitted, DoiStatus::Registered], true)) {
                throw new StateConflict('doi_registered', __('doi.error.registered'));
            }

            if ($name === null) {
                // The database takes it away from everything that had it.
                $doi->delete();
                $item->setAttribute('doi_id', null)->syncOriginalAttribute('doi_id');

                return null;
            }

            if (! $settings->has(DoiType::of($item))) {
                throw new StateConflict('doi_type_disabled', __('api.dois.403.editItemDoiCantBeAssigned'));
            }

            if (! $this->assigner->isFree($name)) {
                throw new StateConflict('doi_in_use', __('doi.editor.doiSuffixCustomIdentifierNotUnique'));
            }

            if ($doi === null) {
                $doi = $this->assigner->create($settings, $name);
                $this->assigner->attach($item, $doi, $settings, $actor);

                return $doi;
            }

            // A new name is unknown to the agency.
            $doi->forceFill([
                'doi' => $name, 'status' => DoiStatus::Unregistered, 'registration_agency' => null, 'registration_message' => null, 'registration_reference' => null,
            ])->save();

            return $doi;
        });
    }
}
