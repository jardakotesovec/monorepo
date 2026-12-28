<?php

namespace App\Enums;

/** How far a version is, following the NISO JAV recommendation. */
enum VersionStage: string
{
    case AuthorOriginal = 'AO';
    case UnderReview = 'PMUR';
    case VersionOfRecord = 'VoR';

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
