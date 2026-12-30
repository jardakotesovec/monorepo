<?php

namespace Pkp\Core\Dois;

use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Extensions\Contracts\DoiRegistrationAgency;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Doi;
use Pkp\Core\Support\CurrentContext;

/** The agencies that the active plugins bring. */
final readonly class RegistrationAgencies
{
    public function __construct(private Extensions $extensions, private CurrentContext $current) {}

    /** @return list<DoiRegistrationAgency> */
    public function all(Context $context): array
    {
        return $this->current->run($context, fn () => $this->extensions->all(DoiRegistrationAgency::class));
    }

    /** The one the context has chosen, whether it is ready for use or not. */
    public function chosen(Context $context): ?DoiRegistrationAgency
    {
        return array_find($this->all($context), fn (DoiRegistrationAgency $agency) => $agency->name() === $context->registration_agency);
    }

    /** An agency that is chosen takes some types of DOIs only. The others get none any more. */
    public function limitTypes(Context $context): void
    {
        $agency = $this->chosen($context);

        if ($agency !== null) {
            $context->enabled_doi_types = array_values(array_intersect($context->enabled_doi_types, $agency->types()));
        }
    }

    /** The one that deposits can go to. */
    public function of(Context $context): ?DoiRegistrationAgency
    {
        $agency = $this->chosen($context);

        return $agency?->problems($context) === [] ? $agency : null;
    }

    /** Where a DOI was sent, even if the context has changed its agency since. Null if it was marked by hand, or the plugin is off. */
    public function registrarOf(Doi $doi, Context $context): ?DoiRegistrationAgency
    {
        return $doi->registration_agency === null
            ? null
            : array_find($this->all($context), fn (DoiRegistrationAgency $agency) => $agency->name() === $doi->registration_agency);
    }

    public function ofOrFail(Context $context): DoiRegistrationAgency
    {
        return $this->of($context)
            ?? throw new StateConflict('no_registration_agency', __('api.dois.400.noRegistrationAgencyConfigured'));
    }
}
