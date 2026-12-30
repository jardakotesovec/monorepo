<?php

namespace App\Actions\Publications;

use Dom\HTMLDocument;
use Illuminate\Container\Attributes\Storage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Files\AddSubmissionFile;
use Pkp\Core\Actions\Files\CreateSubmissionFile;
use Pkp\Core\Actions\Files\ReviseSubmissionFile;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\GenreCategory;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Files\FileName;
use Pkp\Core\Files\StoredFiles;
use Pkp\Core\Files\Uploads;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\TemporaryFile;
use Pkp\Core\Models\User;
use Pkp\Galleys\Galley;
use Pkp\Galleys\SaveGalley;

/**
 * Makes a galley of the text of the editor. The next time the same galley gets
 * a new revision. Galleys that somebody uploaded are left alone.
 */
final readonly class SaveEditorGalley
{
    private const string EDITOR = 'editor';

    public function __construct(
        private SaveGalley $saveGalley,
        private AddSubmissionFile $add,
        private CreateSubmissionFile $create,
        private ReviseSubmissionFile $revise,
        private StoredFiles $stored,
        private Uploads $uploads,
        #[Storage('local')] private Filesystem $disk,
    ) {}

    public function pdf(Publication $publication, string $locale, TemporaryFile $pdf, User $actor): Galley
    {
        return $this->save($publication, 'PDF', $locale, $pdf, "bodyText-$publication->id.pdf", $actor);
    }

    /** The pictures of the text go with it. */
    public function html(Publication $publication, string $locale, string $html, User $actor): Galley
    {
        [$html, $pictures] = $this->withPictures($html, $publication);
        $path = tempnam(sys_get_temp_dir(), 'body-text');
        file_put_contents($path, $html);

        return DB::transaction(function () use ($publication, $locale, $path, $pictures, $actor) {
            $galley = $this->save($publication, 'HTML', $locale, $this->uploads->fromDisk($path, 'bodyText.html'), "bodyText-$publication->id.html", $actor);
            $file = $galley->submissionFile()->firstOrFail()->setRelation('submission', $publication->submission);
            $present = $file->dependentFiles()->get()->map(fn (SubmissionFile $picture) => $picture->name->best())->all();

            foreach (array_diff_key($pictures, array_flip($present)) as $name => $picture) {
                $copy = $this->stored->write((string) $this->disk->get($picture->file->path), pathinfo($name, PATHINFO_EXTENSION), $picture->file->mimetype, $publication->submission);
                $this->create->handle($publication->submission, $copy, FileStage::Dependent, $actor, [
                    'name' => [$publication->submission->locale => $name], 'genre_id' => $picture->genre_id, 'uploader_user_id' => $actor->id,
                ], $file);
            }

            return $galley;
        });
    }

    private function save(Publication $publication, string $label, string $locale, TemporaryFile $upload, string $name, User $actor): Galley
    {
        return DB::transaction(function () use ($publication, $label, $locale, $upload, $name, $actor) {
            // Otherwise two people who export at the same time make two galleys.
            Publication::lockRow($publication->id);
            $galley = $publication->galleys()->where(['label' => $label, 'locale' => $locale])->whereField('generated_from', self::EDITOR)->first() ?? new Galley(['generated_from' => self::EDITOR]);
            $galley = $this->saveGalley->handle($publication, $galley, ['label' => $label, 'locale' => $locale, 'remote_url' => null], $actor);
            $file = $galley->submissionFile()->first()?->setRelation('submission', $publication->submission);

            $file === null
                ? $this->add->handle($publication->submission, $upload, FileStage::Galley, $actor, ['name' => [$publication->submission->locale => $name], 'genre_id' => $this->genreOf($publication)], $galley)
                : $this->revise->handle($file, $upload, $actor, ['name' => [$publication->submission->locale => $name]]);

            return $galley->fresh() ?? $galley;
        });
    }

    private function genreOf(Publication $publication): ?int
    {
        return $publication->submission->context->genres()->where(['enabled' => true, 'category' => GenreCategory::Document, 'dependent' => false, 'supplementary' => false])->orderBy('seq')->value('genre_id');
    }

    /**
     * @return array{string, array<string, SubmissionFile>} the text with the names of its pictures in place of their addresses, and the pictures by name
     *
     * @throws StateConflict if there is one of another article
     */
    private function withPictures(string $html, Publication $publication): array
    {
        $document = HTMLDocument::createFromString($html, LIBXML_NOERROR, 'UTF-8');
        $pictures = [];

        foreach ($document->querySelectorAll('img[src]') as $image) {
            // Pictures from elsewhere stay where they are.
            if (preg_match('~/submissions/(\d+)/files/(\d+)/content(?:$|[?\#])~', (string) $image->getAttribute('src'), $match) !== 1) {
                continue;
            }

            $file = (int) $match[1] !== $publication->submission_id ? null
                : $publication->submission->files()->inStage(FileStage::Dependent)->with(['file', 'owner'])->find((int) $match[2]);

            if ($file === null || ! $file->owner instanceof SubmissionFile || $file->owner->file_stage !== FileStage::BodyText || ! str_starts_with($file->file->mimetype, 'image/')) {
                throw new StateConflict('image_not_attached', __('publication.bodyText.error.imageNotAttached'));
            }

            $name = "figure-$file->submission_file_id-$file->file_id.".FileName::safeExtension($file->file->path);
            $image->setAttribute('src', $name);
            $image->closest('figure')?->setAttribute('data-src', $name);
            $pictures[$name] = $file;
        }

        return [$document->saveHtml(), $pictures];
    }
}
