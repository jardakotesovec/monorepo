<?php

namespace App\Oai;

use App\Enums\PublicationStatus;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Submission;
use App\Models\Tombstone;
use Illuminate\Support\Facades\DB;

/**
 * Remembers which records are gone, so that harvesters delete them, too. There
 * is a tombstone for every record that was online and is not any more.
 */
final class Tombstones
{
    private const int CHUNK = 200;

    /** An article came online, or a new version of it did. */
    public function published(Submission $submission): void
    {
        $this->removeOutdated($submission, new OaiRecords($submission->journal));
    }

    /** @param bool $wasCurrent readers got this version without asking for a certain one */
    public function unpublished(Publication $publication, bool $wasCurrent): void
    {
        $submission = $publication->submission()->firstOrFail();
        // An earlier version may have taken its place, and is no earlier version any more.
        $gone = $wasCurrent
            ? [OaiIdentifier::current($submission->id), $this->ofEarlierVersion($submission->currentPublication, $submission->journal)]
            : [$this->ofEarlierVersion($publication, $submission->journal)];

        $this->bury($publication, array_filter($gone));
    }

    /** The journal went offline, or is about to be deleted. */
    public function closed(Journal $journal): void
    {
        $this->eachPublished($journal, function (Submission $submission) use ($journal) {
            $current = $submission->currentPublication;

            $this->bury($current, [
                OaiIdentifier::current($submission->id),
                ...$submission->publications
                    ->filter(fn (Publication $version) => $version->isPublished() && ! $this->isSameMajor($version, $current))
                    ->map(fn (Publication $version) => $this->ofEarlierVersion($version, $journal))
                    ->filter()->unique(fn (OaiIdentifier $identifier) => (string) $identifier),
            ], checksWhatIsOnline: false);
        });
    }

    public function opened(Journal $journal): void
    {
        $records = new OaiRecords($journal);

        $this->eachPublished($journal, fn (Submission $submission) => $this->removeOutdated($submission, $records));
    }

    private function removeOutdated(Submission $submission, OaiRecords $records): void
    {
        Tombstone::query()->where('data_object_id', $submission->id)->get()
            ->filter(fn (Tombstone $tombstone) => $records->find($tombstone->oai_identifier)?->article !== null)
            ->each(fn (Tombstone $tombstone) => $tombstone->delete());
    }

    /** @param array<OaiIdentifier> $identifiers */
    private function bury(Publication $publication, array $identifiers, bool $checksWhatIsOnline = true): void
    {
        $publication->loadMissing(['section', 'submission.journal']);
        $section = $publication->section;
        $journal = $publication->submission->journal;
        $records = new OaiRecords($journal);
        $isOpen = DriverSet::among([$publication->id], $journal->newCollection([$journal])) !== [];

        foreach ($identifiers as $identifier) {
            $isKnown = Tombstone::query()->where('data_object_id', $identifier->submissionId)->where('oai_identifier', (string) $identifier)->exists();

            if ($section === null || $isKnown || ($checksWhatIsOnline && $records->find((string) $identifier)?->article !== null)) {
                continue;
            }

            DB::transaction(function () use ($identifier, $journal, $section, $isOpen) {
                $tombstone = Tombstone::create([
                    'data_object_id' => $identifier->submissionId,
                    'date_deleted' => now(),
                    'set_spec' => OaiSets::of($journal, $section),
                    'set_name' => OaiSets::nameOf($section, $journal),
                    'oai_identifier' => (string) $identifier,
                    'driver' => $isOpen,
                ]);

                foreach ([$journal, $section] as $source) {
                    $tombstone->setObjects()->make()->source()->associate($source)->save();
                }
            });
        }
    }

    /** Only versions with DOIs of their own have records of their own. */
    private function ofEarlierVersion(?Publication $publication, Journal $journal): ?OaiIdentifier
    {
        return $publication && $journal->enable_dois && $journal->doi_versioning ? OaiIdentifier::ofVersion($publication) : null;
    }

    private function isSameMajor(Publication $one, Publication $other): bool
    {
        return $one->version_stage === $other->version_stage && $one->version_major === $other->version_major;
    }

    /** @param callable(Submission): void $callback */
    private function eachPublished(Journal $journal, callable $callback): void
    {
        $journal->submissions()
            ->whereHas('currentPublication', fn ($current) => $current->where('status', PublicationStatus::Published))
            ->with(['publications', 'currentPublication.section'])
            ->chunkById(self::CHUNK, function ($submissions) use ($journal, $callback) {
                foreach ($submissions as $submission) {
                    $submission->setRelation('journal', $journal);
                    $submission->currentPublication->setRelation('submission', $submission);
                    $callback($submission);
                }
            }, 'submission_id');
    }
}
