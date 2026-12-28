<?php

namespace App\Support;

use App\Models;

/**
 * The numbers in the assoc_type columns, which say what kind of thing the
 * assoc_id next to them belongs to.
 */
final class AssocType
{
    /** Morph map of the polymorphic relations. */
    public const array MODELS = [
        0x100 => Models\Journal::class,
        0x103 => Models\Issue::class,
        0x105 => Models\IssueGalley::class,
        0x203 => Models\SubmissionFile::class,
        0x204 => Models\ReviewRoundAuthorResponse::class,
        0x205 => Models\ReviewAssignment::class,
        0x208 => Models\Note::class,
        0x209 => Models\Galley::class,
        0x20A => Models\Announcement::class,
        0x20B => Models\ReviewRound::class,
        0x20D => Models\Category::class,
        0x212 => Models\Section::class,
        0x1000 => Models\User::class,
        0x100002 => Models\UserGroup::class,
        0x100003 => Models\Citation::class,
        0x100004 => Models\Contributor::class,
        0x100009 => Models\Submission::class,
        0x10000A => Models\EditorialTask::class,
        0x10000B => Models\OpenPayment::class,
        0x10000C => Models\Publication::class,
        0x100010 => Models\UserComment::class,
        0x100011 => Models\UserCommentReport::class,
        0x100012 => Models\DataCitation::class,
        0x100013 => Models\ReviewComment::class,
    ];
}
