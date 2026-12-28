<?php

namespace App\Enums;

use App\Models\Galley;
use App\Models\Issue;
use App\Models\Publication;
use App\Models\ReviewAssignment;

/** What can have a DOI. The values are those of the setting `enabledDoiTypes`. */
enum DoiType: string
{
    case Publication = 'publication';
    case Galley = 'representation';
    case Review = 'peerReview';
    case Issue = 'issue';

    /** @return class-string<Publication|Galley|ReviewAssignment|Issue> */
    public function itemClass(): string
    {
        return match ($this) {
            self::Publication => Publication::class,
            self::Galley => Galley::class,
            self::Review => ReviewAssignment::class,
            self::Issue => Issue::class,
        };
    }

    public static function of(Publication|Galley|ReviewAssignment|Issue $item): self
    {
        return array_find(self::cases(), fn (self $type) => $item instanceof ($type->itemClass()));
    }

    /** Setting with the pattern for the suffix. Reviews have none. */
    public function patternSetting(): ?string
    {
        return $this === self::Review ? null : "doi_{$this->value}_suffix_pattern";
    }
}
