<?php

namespace Pkp\Core\Enums;

use Pkp\Core\Application\ApplicationDefinition;

/**
 * How far a version is, following the NISO JAV recommendation. Which of them there are here is said in
 * ApplicationDefinition::versionStages().
 */
enum VersionStage: string
{
    case AuthorOriginal = 'AO';
    case UnderReview = 'PMUR';
    case VersionOfRecord = 'VoR';

    /** What a version is that goes online and of which nobody has said what it is. The submission is done with it. */
    public static function final(): self
    {
        $stages = ApplicationDefinition::current()->versionStages();

        return end($stages);
    }

    public function order(): int
    {
        return match ($this) {
            self::AuthorOriginal => 1,
            self::UnderReview => 2,
            self::VersionOfRecord => 3,
        };
    }

    public function label(): string
    {
        return __(match ($this) {
            self::AuthorOriginal => 'publication.versionStage.authorOriginal',
            self::UnderReview => 'publication.versionStage.publishedManuscriptUnderReview',
            self::VersionOfRecord => 'publication.versionStage.versionOfRecord',
        });
    }
}
