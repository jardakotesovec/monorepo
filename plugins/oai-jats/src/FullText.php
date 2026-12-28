<?php

namespace OaiJats;

use App\Enums\FileStage;
use App\Files\MimeType;
use App\Jats\ArticleBody;
use App\Models\Galley;
use App\Models\Publication;
use App\Models\SubmissionFile;
use App\Payments\Access;
use Illuminate\Container\Attributes\Storage;
use Illuminate\Contracts\Filesystem\Filesystem;

/** The text of an article in JATS, if there is one that everybody can read. */
final readonly class FullText
{
    public const array RELATIONS = ['issue', 'files.file', 'galleys.submissionFile.file', 'galleys.submissionFile.genre'];

    public function __construct(private Access $access, #[Storage('local')] private Filesystem $disk) {}

    /** @return array{body: string|null, back: string|null}|null as XML */
    public function of(Publication $article): ?array
    {
        $journal = $article->submission->journal;

        // Whoever harvests can hand it on.
        if ($journal->restrict_site_access || ! $this->access->reader($journal, null, null)->toArticle($article)->granted) {
            return null;
        }

        foreach ($this->files($article) as $file) {
            if (($text = ArticleBody::partsOf((string) $this->disk->get($file->file->path))) !== null) {
                return $text;
            }
        }

        return null;
    }

    /** @return iterable<SubmissionFile> what readers can open, too */
    private function files(Publication $article): iterable
    {
        if ($article->jats_public_visibility) {
            yield from $article->files->filter(fn (SubmissionFile $file) => $file->file_stage === FileStage::Jats && $file->file !== null)->sortByDesc('submission_file_id');
        }

        yield from $article->galleys
            ->filter(fn (Galley $galley) => $galley->isListed() && ! $galley->isRemote() && ! $galley->isSupplementary()
                && MimeType::isXml($galley->submissionFile->file?->mimetype))
            ->map(fn (Galley $galley) => $galley->submissionFile);
    }
}
