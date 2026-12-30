<?php

namespace Doaj;

use Illuminate\Database\Eloquent\Collection;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;

/**
 * What has one record at DOAJ: an article with its current version, or in a
 * journal with a DOI for each version every major version with its last
 * correction.
 */
final readonly class Article
{
    private const array EMPTY = [
        'doaj_status' => null, 'doaj_message' => null, 'doaj_failures' => null, 'doaj_id' => null, 'doaj_doi' => null, 'doaj_url' => null,
    ];

    /**
     * @param  Publication  $version  what DOAJ is told
     * @param  Submission|Publication  $holder  what has the status
     */
    private function __construct(public Publication $version, private Submission|Publication $holder) {}

    /** @param Publication $version with its submission */
    public static function of(Publication $version, Journal $journal): self
    {
        return new self($version, $journal->doi_versioning ? $version : $version->submission);
    }

    public function status(): Status
    {
        return $this->holder->getAttribute('doaj_status');
    }

    public function message(): ?string
    {
        return $this->status() === Status::Failed ? $this->holder->getAttribute('doaj_message') : null;
    }

    /** How often in a row it did not work. */
    public function failures(): int
    {
        return $this->holder->getAttribute('doaj_failures');
    }

    /** The id of its record at DOAJ. */
    public function recordId(): ?string
    {
        return $this->recorded()?->getAttribute('doaj_id');
    }

    /** DOAJ finds the record of an article by its DOI and address. With others it would make a second one. */
    public function hasMoved(?string $doi, string $url): bool
    {
        $recorded = $this->recorded();

        return $recorded !== null && ($recorded->getAttribute('doaj_doi') !== $doi || $recorded->getAttribute('doaj_url') !== $url);
    }

    public function submitted(): void
    {
        $this->write(['doaj_status' => Status::Submitted, 'doaj_message' => null]);
    }

    public function markRegistered(): void
    {
        $this->write(['doaj_status' => Status::MarkedRegistered, 'doaj_message' => null, 'doaj_failures' => null]);
    }

    public function needsSync(): void
    {
        $this->write(['doaj_status' => Status::NeedsSync, 'doaj_message' => null, 'doaj_failures' => null]);
    }

    public function registered(string $id, ?string $doi, string $url): void
    {
        $this->forgetRecord();
        $this->write([...self::EMPTY, 'doaj_status' => Status::Registered, 'doaj_id' => $id, 'doaj_doi' => $doi, 'doaj_url' => $url]);
    }

    public function failed(string $message): void
    {
        $this->write(['doaj_status' => Status::Failed, 'doaj_message' => $message, 'doaj_failures' => $this->failures() + 1]);
    }

    /** DOAJ has deleted it. */
    public function forgetRecord(): void
    {
        foreach ([$this->holder, ...$this->corrections()] as $model) {
            if ($model->getAttribute('doaj_id') !== null) {
                $model->forceFill(['doaj_id' => null, 'doaj_doi' => null, 'doaj_url' => null])->save();
            }
        }
    }

    /** What a copy has taken over from the version before. */
    public static function reset(Publication $copy): void
    {
        $copy->forceFill(self::EMPTY)->save();
    }

    /** Whether it or an earlier correction of the same version is registered. */
    public function isKnownToDoaj(): bool
    {
        return array_any([$this->holder, ...$this->corrections()], fn (Submission|Publication $model) => $model->getAttribute('doaj_status')->isKnownToDoaj());
    }

    /** Before the last correction came, the record was noted with the version that it was made from. */
    private function recorded(): Submission|Publication|null
    {
        return array_find([$this->holder, ...$this->corrections()], fn (Submission|Publication $model) => $model->getAttribute('doaj_id') !== null);
    }

    /** @return Collection<int, Publication> other minor versions of the same major one, the last first */
    private function corrections(): Collection
    {
        return $this->holder instanceof Publication
            ? once(fn () => Publication::query()
                ->where('submission_id', $this->version->submission_id)
                ->where('version_stage', $this->version->version_stage)
                ->where('version_major', $this->version->version_major)
                ->whereKeyNot($this->version->id)
                ->orderByDesc('version_minor')
                ->get())
            : new Collection;
    }

    /** @param array<string, mixed> $values */
    private function write(array $values): void
    {
        $this->holder->forceFill($values)->save();
    }
}
