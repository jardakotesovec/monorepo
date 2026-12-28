<?php

namespace App\Jobs;

use App\Actions\Publications\MarkPublicationChanged;
use App\Enums\CitationProcessingStatus as Status;
use App\Models\Citation;
use App\Orcid\OrcidSettings;
use App\References\Crossref;
use App\References\OpenAlex;
use App\References\OrcidNames;
use App\Support\CurrentJournal;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Finds out what a reference is: its DOI at Crossref, the rest at OpenAlex, and
 * the names of the authors at ORCID. It goes on where it was interrupted. What
 * somebody has filled in by hand stays.
 */
final class LookUpReference implements ShouldQueue
{
    use Queueable;

    public int $tries = 20;

    public int $maxExceptions = 6;

    /** @var list<int> */
    public array $backoff = [300, 600, 1200, 2400, 4800];

    public int $timeout = 300;

    public function __construct(public readonly int $citationId) {}

    /** @return list<object> */
    public function middleware(): array
    {
        return [new WithoutOverlapping("reference-$this->citationId")->releaseAfter(60)->expireAfter(600)];
    }

    public function handle(CurrentJournal $current, Crossref $crossref, OpenAlex $openAlex, OrcidNames $names, MarkPublicationChanged $mark): void
    {
        $citation = Citation::query()->with('publication.submission.journal')->find($this->citationId);
        $journal = $citation?->publication->submission->journal;

        if ($journal === null || $citation->processing_status === Status::Processed || ! $journal->citations_metadata_lookup || config('ojs.sandbox')) {
            return;
        }

        try {
            $current->run($journal, fn () => $this->lookUp($citation, $journal->contact_email, OrcidSettings::active($journal), $crossref, $openAlex, $names));
        } catch (RequestException $exception) {
            $seconds = $this->pause($exception);

            // Too many questions is no failure.
            $seconds === null ? throw $exception : $this->release($seconds);

            return;
        }

        if ($citation->publication->isPublished()) {
            $mark->handle($citation->publication, null, isMetadata: false);
        }
    }

    public function failed(?Throwable $exception): void
    {
        Citation::query()->find($this->citationId)?->update(['processing_status' => Status::Failed]);
    }

    private function lookUp(Citation $citation, ?string $email, ?OrcidSettings $orcid, Crossref $crossref, OpenAlex $openAlex, OrcidNames $names): void
    {
        $isDone = fn (Status $step) => $citation->processing_status->value >= $step->value;

        if (! $isDone(Status::Crossref)) {
            $this->keep($citation, blank($citation->doi) ? ['doi' => $crossref->doiOf($citation->raw_citation, $email)] : [], Status::Crossref);
        }

        if (! $isDone(Status::OpenAlex)) {
            $this->keep($citation, filled($citation->doi) ? $openAlex->about($citation->doi, $email) : [], Status::OpenAlex);
        }

        $authors = $citation->authors;

        foreach ($authors as $position => $author) {
            if (filled($author['orcid'] ?? null)) {
                $authors[$position] = [...$author, ...$names->of($author['orcid'], $orcid)];
            }
        }

        $this->keep($citation, [], Status::Processed, $authors);
    }

    /**
     * @param  array<string, mixed>  $found
     * @param  list<array<string, string|null>>|null  $authors  in place of those that were found before
     */
    private function keep(Citation $citation, array $found, Status $status, ?array $authors = null): void
    {
        DB::transaction(function () use ($citation, $found, $status, $authors) {
            $before = $citation->authors;
            // Somebody may have changed it in the meantime.
            Citation::lockRow($citation->id);
            $citation->refresh();

            foreach ($found as $name => $value) {
                if (blank($citation->getAttribute($name))) {
                    $citation->setAttribute($name, $value);
                }
            }

            if ($authors !== null && $citation->authors === $before) {
                $citation->authors = $authors;
            }

            $citation->fill(['processing_status' => $status])->save();
        });
    }

    /** How many seconds the service wants to be left alone. Null if that is not the problem. */
    private function pause(RequestException $exception): ?int
    {
        if (! in_array($exception->response->status(), [429, 503], true)) {
            return null;
        }

        $after = $exception->response->header('Retry-After');

        return ctype_digit($after) ? min(max((int) $after, 5), 86400) : 60;
    }
}
