<?php

namespace Crossref\Ops;

use Crossref\CrossrefAgency as SharedAgency;
use Illuminate\Database\Eloquent\Collection as Models;
use Illuminate\Support\Collection;
use Pkp\Core\Dois\DoiDeposit;
use Pkp\Core\Dois\DoiInventory;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Models\Context as Server;
use Pkp\Core\Models\Submission;
use Pkp\Core\Xml\XmlBuilder;

/** Registers preprints with Crossref. */
final readonly class CrossrefAgency extends SharedAgency
{
    public function types(): array
    {
        return [IdentifiedKind::WORK];
    }

    protected function registrant(Server $server): string
    {
        return (string) $server->name->best($server->primary_locale);
    }

    protected function records(Server $server, Collection $deposits): array
    {
        new Models($deposits->pluck('subject')->whereInstanceOf(Submission::class)->all())
            ->load([...DoiInventory::relations(), ...PreprintXml::RELATIONS])
            ->each->setRelation('context', $server);

        return ['records' => fn (XmlBuilder $xml) => $deposits->each(
            fn (DoiDeposit $deposit) => $deposit->subject instanceof Submission ? new PreprintXml($deposit->subject, $xml)->write($deposit->dois) : null,
        )];
    }
}
