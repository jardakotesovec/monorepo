<?php

namespace App\Publications;

use App\Payments\Access;
use Pkp\Core\Models\Publication;
use Pkp\Core\Publications\WorkFile;
use Pkp\Core\Publications\WorkFiles;
use Pkp\Galleys\Galley;

/** The galleys of an article, unless they are on another site. */
final readonly class FilesOfArticles implements WorkFiles
{
    public function __construct(private Access $access) {}

    public function of(Publication $article): array
    {
        $guest = $this->access->reader($article->submission->context, null, null);

        return $article->galleys->toBase()
            ->filter(fn (Galley $galley) => ! $galley->isRemote() && $galley->isListed())
            ->map(fn (Galley $galley) => new WorkFile(
                $galley->submissionFile,
                $galley->locale,
                (string) $galley->label,
                $galley->downloadUrl(),
                $guest->toArticle($article, $galley->mimetype() === 'application/pdf')->granted,
            ))
            ->values()->all();
    }

    public function relations(): array
    {
        return ['submission.context', 'issue', 'galleys.submissionFile.file', 'galleys.submissionFile.genre'];
    }
}
