<?php

namespace App\Enums;

/** What the authors say about their preprint and journals. The values are those of version 3. */
enum RelationStatus: int
{
    case Unknown = 0;
    case NotPublished = 1;
    case Published = 3;

    public function label(): string
    {
        return __(match ($this) {
            self::Unknown => 'publication.relation.unknown',
            self::NotPublished => 'publication.relation.none',
            self::Published => 'publication.relation.published',
        });
    }
}
