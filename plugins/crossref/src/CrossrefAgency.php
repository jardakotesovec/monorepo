<?php

namespace Crossref;

use App\Dois\DepositReceipt;
use App\Dois\DepositRefused;
use App\Dois\DoiDeposit;
use App\Dois\DoiInventory;
use App\Dois\DoiSettings;
use App\Dois\ExportFile;
use App\Enums\DoiType;
use App\Extensions\Contracts\ChecksDeposits;
use App\Extensions\Contracts\DoiRegistrationAgency;
use App\Models\Doi;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\ReviewAssignment;
use App\Models\Submission;
use App\Support\Html;
use App\Xml\XmlBuilder;
use Crossref\Jobs\MatchReferences;
use Crossref\Xml\ArticleXml;
use Crossref\Xml\Batch;
use Crossref\Xml\JournalXml;
use Crossref\Xml\ReviewXml;
use Illuminate\Database\Eloquent\Collection as Models;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Registers articles, issues and reviews with Crossref. */
final readonly class CrossrefAgency implements ChecksDeposits, DoiRegistrationAgency
{
    public function name(): string
    {
        return 'crossrefplugin';
    }

    public function title(): string
    {
        return __('plugins.generic.crossref.registrationAgency.name');
    }

    public function problems(Journal $journal): array
    {
        $account = Account::of($journal);
        $settings = ['journalSettingsUrl' => url("$journal->path/management/settings/context")];

        return array_keys(array_filter([
            __('plugins.importexport.crossref.settings.form.depositorNameRequired') => $account->depositorName === '',
            __('plugins.importexport.crossref.settings.form.depositorEmailRequired') => $account->depositorEmail === '',
            __('doi.exceptions.missingPrefix') => blank($journal->doi_prefix),
            Html::text(__('plugins.importexport.crossref.error.publisherNotConfigured', $settings)) => blank($journal->publisher_institution),
            Html::text(__('plugins.importexport.crossref.error.issnNotConfigured', $settings)) => blank($journal->online_issn) && blank($journal->print_issn),
        ]));
    }

    public function types(): array
    {
        return [DoiType::Publication, DoiType::Issue, DoiType::Review];
    }

    public function deposit(DoiDeposit $deposit): DepositReceipt
    {
        $account = Account::of($deposit->journal);

        // Without an account the journal can still export and upload the file by itself.
        if (! $account->canSignIn()) {
            throw new DepositRefused(__('plugins.importexport.crossref.export.error.unauthorized'));
        }

        $client = new CrossrefClient($account);
        $batches = $this->batches($deposit->journal, [$deposit]);
        $this->ensureComplete($deposit);

        return $this->receipt($deposit, array_map(function (string $id, string $xml) use ($client) {
            $answer = $client->deposit($xml, $id);

            return $this->isPending($answer) ? $id : $answer;
        }, array_keys($batches), $batches));
    }

    public function check(DoiDeposit $deposit, string $reference): DepositReceipt
    {
        $client = new CrossrefClient(Account::of($deposit->journal));

        return $this->receipt($deposit, array_map(function (string $id) use ($client) {
            $answer = $client->result($id);

            return $this->isPending($answer) ? $id : $answer;
        }, explode(' ', $reference)));
    }

    public function export(array $deposits): ExportFile
    {
        $name = 'crossref-'.now()->format('Ymd-His');
        $batches = $this->batches($deposits[0]->journal, $deposits);
        $kinds = array_map(fn (string $id) => $name.'-'.Str::afterLast($id, '-'), array_keys($batches));

        return ExportFile::ofXml($name, array_combine($kinds, $batches));
    }

    public function recordUrl(Doi $doi, Journal $journal): ?string
    {
        // What was sent for a test is not public.
        return Account::of($journal)->isTest ? null : "https://api.crossref.org/works/$doi->doi";
    }

    /**
     * Crossref does not take records of articles or issues and of reviews in one file.
     *
     * @param  non-empty-list<DoiDeposit>  $deposits
     * @return non-empty-array<string, string> XML by the id of the batch
     */
    private function batches(Journal $journal, array $deposits): array
    {
        $account = Account::of($journal);
        $deposits = collect($deposits);
        $submissions = new Models($deposits->pluck('subject')->whereInstanceOf(Submission::class)->all())->load([...ArticleXml::RELATIONS, ...ReviewXml::RELATIONS]);
        new Models($deposits->pluck('subject')->whereInstanceOf(Issue::class)->all())->load('doi');
        $submissions->each->setRelation('journal', $journal);

        $published = $deposits->filter(fn (DoiDeposit $deposit) => $deposit->subject instanceof Issue || $this->articleDois($deposit)->isNotEmpty());
        $reviewed = $deposits->filter(fn (DoiDeposit $deposit) => $deposit->subject instanceof Submission
            && ReviewXml::reviews($deposit->subject, $deposit->dois)->isNotEmpty());

        if ($published->isEmpty() && $reviewed->isEmpty()) {
            throw new DepositRefused(__('plugins.generic.crossref.error.articleWithoutDoi'));
        }

        $id = (Str::slug((string) $journal->acronym->best($journal->primary_locale)) ?: 'journal').'-'.Str::lower((string) Str::ulid());
        $batches = [];

        if ($published->isNotEmpty()) {
            $batches["$id-records"] = Batch::write($journal, $account, "$id-records", fn (XmlBuilder $xml) => $published->each(
                fn (DoiDeposit $deposit) => $deposit->subject instanceof Issue
                    ? new JournalXml($journal, $xml)->issueRecord($deposit->subject)
                    : new ArticleXml($deposit->subject, $account, $xml)->write($deposit->dois),
            ));
        }

        if ($reviewed->isNotEmpty()) {
            $batches["$id-reviews"] = Batch::write($journal, $account, "$id-reviews", fn (XmlBuilder $xml) => $reviewed->each(
                fn (DoiDeposit $deposit) => new ReviewXml($deposit->subject, $xml)->write($deposit->dois),
            ));
        }

        return $batches;
    }

    /** Nothing may count as registered that was left out. */
    private function ensureComplete(DoiDeposit $deposit): void
    {
        if (! $deposit->subject instanceof Submission) {
            return;
        }

        $reviews = $deposit->subject->reviewAssignments->toBase()
            ->filter(fn (ReviewAssignment $review) => $deposit->dois->contains('doi_id', $review->doi_id));

        if ($reviews->count() > ReviewXml::reviews($deposit->subject, $deposit->dois)->count()) {
            throw new DepositRefused(__('plugins.generic.crossref.error.articleWithoutDoi'));
        }
    }

    /** @return Collection<int, Doi> */
    private function articleDois(DoiDeposit $deposit): Collection
    {
        $versions = $deposit->subject instanceof Submission
            ? new DoiInventory(new DoiSettings($deposit->journal))->publishedVersions($deposit->subject)
            : [];

        return $deposit->dois->whereIn('doi_id', array_column($versions, 'doi_id'));
    }

    private function isPending(?DepositAnswer $answer): bool
    {
        return $answer === null || ! $answer->isDone;
    }

    /**
     * @param  list<DepositAnswer|string>  $answers  the id of the batch where there is none yet
     *
     * @throws DepositRefused
     */
    private function receipt(DoiDeposit $deposit, array $answers): DepositReceipt
    {
        $done = array_filter($answers, fn (DepositAnswer|string $answer) => $answer instanceof DepositAnswer);
        $failed = array_filter($done, fn (DepositAnswer $answer) => $answer->failures > 0);

        if ($deposit->subject instanceof Submission && array_any($done, fn (DepositAnswer $answer) => $answer->matchesReferences)) {
            MatchReferences::expect($deposit->subject);
        }

        if ($failed !== []) {
            throw new DepositRefused(implode("\n", array_merge(...array_values(array_map(fn (DepositAnswer $answer) => $answer->messages, $failed)))) ?: __('doi.error.depositFailed'));
        }

        $waiting = array_filter($answers, is_string(...));

        if ($waiting !== []) {
            return DepositReceipt::pending(reference: implode(' ', $waiting));
        }

        $ids = implode(', ', array_filter(array_map(fn (DepositAnswer $answer) => $answer->submissionId, $done)));

        return DepositReceipt::registered(implode(' ', array_filter([
            Html::text(__('plugins.generic.crossref.successMessage', ['submissionId' => $ids])),
            array_any($done, fn (DepositAnswer $answer) => $answer->warnings > 0) ? __('plugins.importexport.crossref.register.success.warnings') : null,
        ])), $ids ?: null);
    }
}
