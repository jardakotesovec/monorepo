<?php

namespace Crossref\Ojs;

use App\Identifiers\KindsOfJournals;
use App\Models\Issue;
use Crossref\CrossrefAgency as SharedAgency;
use Crossref\Ojs\Xml\ArticleXml;
use Crossref\Ojs\Xml\JournalXml;
use Crossref\Ojs\Xml\ReviewXml;
use Illuminate\Database\Eloquent\Collection as Models;
use Illuminate\Support\Collection;
use Pkp\Core\Dois\DepositReceipt;
use Pkp\Core\Dois\DepositRefused;
use Pkp\Core\Dois\DoiDeposit;
use Pkp\Core\Dois\DoiInventory;
use Pkp\Core\Dois\DoiSettings;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Support\Html;
use Pkp\Core\Xml\XmlBuilder;

/** Registers articles, issues and reviews with Crossref. */
final readonly class CrossrefAgency extends SharedAgency
{
    public function problems(Journal $journal): array
    {
        $settings = ['journalSettingsUrl' => url("$journal->path/management/settings/context")];

        return [...parent::problems($journal), ...array_keys(array_filter([
            Html::text(__('plugins.importexport.crossref.error.publisherNotConfigured', $settings)) => blank($journal->publisher_institution),
            Html::text(__('plugins.importexport.crossref.error.issnNotConfigured', $settings)) => blank($journal->online_issn) && blank($journal->print_issn),
        ]))];
    }

    public function types(): array
    {
        return [IdentifiedKind::WORK, KindsOfJournals::ISSUE, IdentifiedKind::REVIEW];
    }

    public function deposit(DoiDeposit $deposit): DepositReceipt
    {
        $this->ensureComplete($deposit);

        return parent::deposit($deposit);
    }

    protected function registrant(Journal $journal): string
    {
        return (string) $journal->publisher_institution;
    }

    /** Articles and issues are in one file, reviews in another. */
    protected function records(Journal $journal, Collection $deposits): array
    {
        $submissions = new Models($deposits->pluck('subject')->whereInstanceOf(Submission::class)->all())->load([...DoiInventory::relations(), ...ArticleXml::RELATIONS, ...ReviewXml::RELATIONS]);
        new Models($deposits->pluck('subject')->whereInstanceOf(Issue::class)->all())->load('doi');
        $submissions->each->setRelation('context', $journal);

        $published = $deposits->filter(fn (DoiDeposit $deposit) => $deposit->subject instanceof Issue || $this->articleDois($deposit)->isNotEmpty());
        $reviewed = $deposits->filter(fn (DoiDeposit $deposit) => $deposit->subject instanceof Submission
            && ReviewXml::reviews($deposit->subject, $deposit->dois)->isNotEmpty());

        return array_filter([
            'records' => $published->isEmpty() ? null : fn (XmlBuilder $xml) => $published->each(fn (DoiDeposit $deposit) => match (true) {
                $deposit->subject instanceof Issue => new JournalXml($journal, $xml)->issueRecord($deposit->subject),
                $deposit->subject instanceof Submission => new ArticleXml($deposit->subject, $xml)->write($deposit->dois),
                default => null,
            }),
            'reviews' => $reviewed->isEmpty() ? null : fn (XmlBuilder $xml) => $reviewed->each(
                fn (DoiDeposit $deposit) => $deposit->subject instanceof Submission ? new ReviewXml($deposit->subject, $xml)->write($deposit->dois) : null,
            ),
        ]) ?: throw new DepositRefused(__('plugins.generic.crossref.error.articleWithoutDoi'));
    }

    /** Nothing may count as registered that was left out. */
    private function ensureComplete(DoiDeposit $deposit): void
    {
        if (! $deposit->subject instanceof Submission) {
            return;
        }

        $submission = $deposit->subject->loadMissing(ReviewXml::RELATIONS);
        $reviews = $submission->reviewAssignments->toBase()
            ->filter(fn (ReviewAssignment $review) => $deposit->dois->contains('doi_id', $review->doi_id));

        if ($reviews->count() > ReviewXml::reviews($submission, $deposit->dois)->count()) {
            throw new DepositRefused(__('plugins.generic.crossref.error.articleWithoutDoi'));
        }
    }

    /** @return Collection<int, Doi> */
    private function articleDois(DoiDeposit $deposit): Collection
    {
        $versions = $deposit->subject instanceof Submission
            ? new DoiInventory(new DoiSettings($deposit->context))->publishedVersions($deposit->subject)
            : [];

        return $deposit->dois->whereIn('doi_id', array_column($versions, 'doi_id'));
    }
}
