<?php

namespace Pkp\Core\Files;

use Illuminate\Support\Str;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\SubmissionFile;

/** What a file of a submission can be attached to, by the name of its id in the API. */
final class FileOwners
{
    /** @return array<string, class-string<Model>> */
    public static function all(): array
    {
        return [
            'reviewRoundId' => ReviewRound::class,
            'reviewAssignmentId' => ReviewAssignment::class,
            self::representationId() => ApplicationDefinition::current()->representation(),
            'publicationId' => Publication::class,
            'parentFileId' => SubmissionFile::class,
        ];
    }

    /** Named after what readers get in this application, e.g. "galleyId". */
    public static function representationId(): string
    {
        return Str::camel(class_basename(ApplicationDefinition::current()->representation())).'Id';
    }
}
