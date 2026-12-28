<?php

namespace App\Dois;

use App\Exceptions\StateConflict;
use App\Extensions\Contracts\DoiRegistrationAgency;
use App\Extensions\Extensions;
use App\Models\Doi;
use App\Models\Journal;
use App\Support\CurrentJournal;

/** The agencies that the active plugins bring. */
final readonly class RegistrationAgencies
{
    public function __construct(private Extensions $extensions, private CurrentJournal $current) {}

    /** @return list<DoiRegistrationAgency> */
    public function all(Journal $journal): array
    {
        return $this->current->run($journal, fn () => $this->extensions->all(DoiRegistrationAgency::class));
    }

    /** The one the journal has chosen, whether it is ready for use or not. */
    public function chosen(Journal $journal): ?DoiRegistrationAgency
    {
        return array_find($this->all($journal), fn (DoiRegistrationAgency $agency) => $agency->name() === $journal->registration_agency);
    }

    /** The one that deposits can go to. */
    public function of(Journal $journal): ?DoiRegistrationAgency
    {
        $agency = $this->chosen($journal);

        return $agency?->problems($journal) === [] ? $agency : null;
    }

    /** Where a DOI was sent, even if the journal has changed its agency since. Null if it was marked by hand, or the plugin is off. */
    public function registrarOf(Doi $doi, Journal $journal): ?DoiRegistrationAgency
    {
        return $doi->registration_agency === null
            ? null
            : array_find($this->all($journal), fn (DoiRegistrationAgency $agency) => $agency->name() === $doi->registration_agency);
    }

    public function ofOrFail(Journal $journal): DoiRegistrationAgency
    {
        return $this->of($journal)
            ?? throw new StateConflict('no_registration_agency', __('api.dois.400.noRegistrationAgencyConfigured'));
    }
}
