<?php

namespace App\Enums;

/** Whether one author writes the whole book or each chapter has its own, stored in submissions.work_type. */
enum WorkType: int
{
    /** Submissions of early versions, and imported ones. Nobody was asked, so treat them as a monograph. */
    case Unknown = 0;
    case EditedVolume = 1;
    case Monograph = 2;

    /** @return list<self> what an author can choose */
    public static function choices(): array
    {
        return [self::Monograph, self::EditedVolume];
    }
}
