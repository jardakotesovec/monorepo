<?php

namespace Datacite;

use App\Identifiers\KindsOfJournals;
use Pkp\Core\Dois\DepositReceipt;
use Pkp\Core\Dois\DepositRefused;
use Pkp\Core\Dois\DoiDeposit;
use Pkp\Core\Dois\ExportFile;
use Pkp\Core\Extensions\Contracts\DoiRegistrationAgency;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Doi;

/** Registers articles, their files and issues with DataCite, each by itself. */
final readonly class DataciteAgency implements DoiRegistrationAgency
{
    public function name(): string
    {
        return 'dataciteplugin';
    }

    public function title(): string
    {
        return __('plugins.generic.datacite.registrationAgency.name');
    }

    public function problems(Journal $journal): array
    {
        return blank($journal->doi_prefix) ? [__('doi.exceptions.missingPrefix')] : [];
    }

    public function types(): array
    {
        return [IdentifiedKind::WORK, IdentifiedKind::REPRESENTATION, KindsOfJournals::ISSUE];
    }

    public function deposit(DoiDeposit $deposit): DepositReceipt
    {
        $account = Account::of($deposit->context);

        // Without an account the journal can still export and upload the files by itself.
        if (! $account->canSignIn()) {
            throw new DepositRefused(__('plugins.generic.datacite.error.unauthorized'));
        }

        $client = new DataciteClient($account);

        foreach (Item::of($deposit) as $item) {
            $client->register($account->doi($item->doi), $account->address($item->address()), Record::of($item, $account));
        }

        return DepositReceipt::registered($account->isTest ? __('plugins.generic.datacite.registeredForTest') : null);
    }

    public function export(array $deposits): ExportFile
    {
        $account = Account::of($deposits[0]->context);
        $documents = [];

        foreach ($deposits as $deposit) {
            foreach (Item::of($deposit) as $item) {
                $documents["datacite-{$item->name()}"] = Record::of($item, $account);
            }
        }

        return ExportFile::ofXml('datacite-'.now()->format('Ymd-His'), $documents);
    }

    public function recordUrl(Doi $doi, Journal $journal): ?string
    {
        // What was sent for a test is not public.
        return Account::of($journal)->isTest ? null : "https://commons.datacite.org/doi.org/$doi->doi";
    }
}
