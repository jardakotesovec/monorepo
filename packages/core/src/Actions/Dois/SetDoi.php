<?php

namespace Pkp\Core\Actions\Dois;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Dois\DoiAssigner;
use Pkp\Core\Dois\DoiEntry;
use Pkp\Core\Dois\DoiSettings;
use Pkp\Core\Enums\DoiStatus;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;

/** Type in a DOI, change or remove it. What shares it, i.e. other versions, changes too. */
final readonly class SetDoi
{
    public function __construct(private DoiAssigner $assigner, private ActivityLog $log) {}

    public function handle(DoiEntry $entry, DoiSettings $settings, ?string $name, User $actor): ?Doi
    {
        return DB::transaction(function () use ($entry, $settings, $name, $actor): ?Doi {
            $item = $entry->item;
            $this->assigner->lock();
            $item->refresh();
            $doi = Doi::query()->lockForUpdate()->find($item->getAttribute('doi_id'));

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
                $this->record($entry, $actor);

                return null;
            }

            if (! $settings->has($entry->type)) {
                throw new StateConflict('doi_type_disabled', __('api.dois.403.editItemDoiCantBeAssigned'));
            }

            if (! $this->assigner->isFree($name)) {
                throw new StateConflict('doi_in_use', __('doi.editor.doiSuffixCustomIdentifierNotUnique'));
            }

            if ($doi === null) {
                $doi = $this->assigner->create($settings, $name);
                $this->assigner->attach($entry, $doi, $settings, $actor);

                return $doi;
            }

            // A new name is unknown to the agency.
            $doi->forceFill([
                'doi' => $name, 'status' => DoiStatus::Unregistered, 'registration_agency' => null, 'registration_message' => null, 'registration_reference' => null,
            ])->save();
            $this->record($entry, $actor);

            return $doi;
        });
    }

    /** A first DOI is recorded by the assigner. */
    private function record(DoiEntry $entry, User $actor): void
    {
        if ($entry->item instanceof Publication) {
            $this->log->record($entry->item->submission, SubmissionLogEvent::MetadataUpdated, $actor);
        }
    }
}
