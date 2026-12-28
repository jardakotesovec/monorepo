<?php

namespace App\Enums;

use App\Models\Galley;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Submission;
use App\Models\SubmissionFile;
use Illuminate\Database\Eloquent\Builder;

/** What can have a PublicIdentifier. */
enum IdentifiedKind: string
{
    case Publication = 'publication';
    case Galley = 'galley';
    case File = 'file';
    case Issue = 'issue';

    /** @return class-string<Publication|Galley|SubmissionFile|Issue> */
    public function itemClass(): string
    {
        return match ($this) {
            self::Publication => Publication::class,
            self::Galley => Galley::class,
            self::File => SubmissionFile::class,
            self::Issue => Issue::class,
        };
    }

    public static function of(Publication|Galley|SubmissionFile|Issue $item): self
    {
        return array_find(self::cases(), fn (self $kind) => $item instanceof ($kind->itemClass()));
    }

    /** @return Builder<Publication>|Builder<Galley>|Builder<SubmissionFile>|Builder<Issue> all that the journal has of it */
    public function in(Journal $journal): Builder
    {
        /** @var Builder<Submission> $submissions */
        $submissions = $journal->submissions()->getQuery()->select('submissions.submission_id');

        return match ($this) {
            self::Publication => Publication::query()->whereIn('publications.submission_id', $submissions),
            self::Galley => Galley::query()->whereHas('publication', fn (Builder $publications) => $publications->whereIn('publications.submission_id', $submissions)),
            self::File => SubmissionFile::query()->whereIn('submission_files.submission_id', $submissions),
            self::Issue => $journal->issues()->getQuery(),
        };
    }
}
