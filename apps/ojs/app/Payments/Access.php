<?php

namespace App\Payments;

use App\Models\IssueGalley;
use Illuminate\Http\Request;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Galleys\Galley;

/**
 * Who can read what, and what has to be paid. The only place that decides it:
 * pages, the padlock next to a galley, the API, search and OAI all ask here.
 *
 *     $access->toGalley($galley, $request->user(), $request->ip())->granted
 *
 *     $reader = $access->reader($journal, $user, $ip)->prepare($publications);
 *     $reader->toArticle($publication)
 */
final class Access
{
    /** @var array<string, ReaderAccess> */
    private array $readers = [];

    public function __construct(
        private readonly Fees $fees,
        private readonly AccessResolver $resolver,
        private readonly HostNames $hostNames,
    ) {}

    /** For more than one question about the same reader. */
    public function reader(Journal $journal, ?User $user, ?string $ip): ReaderAccess
    {
        return $this->readers["$journal->id-$user?->id-$ip"]
            ??= new ReaderAccess($journal, $user, $ip, $this->fees, $this->resolver, $this->hostNames);
    }

    public function of(Request $request, Journal $journal): ReaderAccess
    {
        return $this->reader($journal, $request->user(), $request->ip());
    }

    public function toGalley(Galley $galley, ?User $user, ?string $ip): AccessDecision
    {
        $galley->loadMissing(['publication.submission.context', 'publication.issue', 'submissionFile.file']);

        return $this->reader($galley->publication->submission->context, $user, $ip)
            ->toArticle($galley->publication, $galley->mimetype() === 'application/pdf');
    }

    public function toIssueGalley(IssueGalley $galley, ?User $user, ?string $ip): AccessDecision
    {
        $galley->loadMissing(['issue.context', 'file']);

        return $this->reader($galley->issue->context, $user, $ip)
            ->toIssue($galley->issue, $galley->file?->file_type === 'application/pdf');
    }

    /** The author still has to pay before the article can be published, see Fees::dueFor(). */
    public function isFeeDue(Submission $submission): bool
    {
        return $this->fees->dueFor($submission) !== null;
    }

    /** Call after a payment or a change of subscriptions within the same request. */
    public function forget(): void
    {
        $this->readers = [];
    }
}
