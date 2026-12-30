<?php

namespace Pkp\Core\Support;

use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Models;

/**
 * The numbers in the assoc_type columns, which say what kind of thing the
 * assoc_id next to them belongs to. An application names its own in ApplicationDefinition::models().
 */
final class AssocType
{
    /** What readers get: a galley, or a publication format. */
    private const int REPRESENTATION = 0x209;

    /** The numbers that mean the same in every application. */
    private const array SHARED = [
        0x203 => Models\SubmissionFile::class,
        0x204 => Models\ReviewRoundAuthorResponse::class,
        0x205 => Models\ReviewAssignment::class,
        0x208 => Models\Note::class,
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

    /** @return array<int, class-string<Models\Model>> the morph map of the polymorphic relations */
    public static function models(): array
    {
        $application = ApplicationDefinition::current();

        return self::SHARED + [
            $application->context()->assocType => Models\Context::class,
            self::REPRESENTATION => $application->representation(),
        ] + $application->models();
    }

    /** @param class-string<Models\Model> $model */
    public static function of(string $model): int
    {
        return (int) array_search($model, self::models(), true);
    }
}
