<?php

namespace NativeXml\Import;

use App\Actions\Files\CreateSubmissionFile;
use App\Enums\FileStage;
use App\Files\StoredFiles;
use App\ImportExport\Xml\Element;
use App\Models\Galley;
use App\Models\Genre;
use App\Models\StoredFile;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\User;
use Illuminate\Support\Collection;
use NativeXml\Format;

/**
 * The files of one article. In the file they come before the versions, but the
 * file of a galley can only be made when the galley is there.
 */
final class ArticleFiles
{
    /** @var array<string, Element> by their number in the file */
    private array $elements = [];

    /** @var array<string, list<StoredFile>> revisions, the oldest first */
    private array $revisions = [];

    /** @var array<string, StoredFile> by their number in the file */
    private array $stored = [];

    /** @var array<string, SubmissionFile> the first that was made from each */
    private array $made = [];

    /** @var array<string, true> those that are in use */
    private array $used = [];

    /** @var Collection<int, Genre>|null */
    private ?Collection $genres = null;

    public function __construct(
        private readonly Submission $submission,
        private readonly Session $session,
        private readonly Contents $contents,
        private readonly StoredFiles $files,
        private readonly CreateSubmissionFile $create,
    ) {}

    /** @param list<Element> $elements */
    public function read(array $elements): void
    {
        foreach ($elements as $position => $element) {
            $number = $element->attribute('id') ?? "none-$position";
            $this->elements[$number] = $element;
            $this->revisions[$number] = $this->store($element);

            // What belongs to something else waits for it.
            $stage = $this->stageOf($element);

            if ($this->revisions[$number] !== [] && $stage !== null && $stage->ownerClass() === null) {
                $this->make($number, $stage, null);
            }
        }
    }

    /** The galley gets its file, and with it the images and style sheets that belong to it. */
    public function giveTo(Galley $galley, string $number): void
    {
        if (($this->revisions[$number] ?? []) === []) {
            $this->session->error('plugins.importexport.native.import.error.galleyFileMissing', ['galley' => $galley->label]);

            return;
        }

        $this->make($number, FileStage::Galley, $galley);
    }

    /** Call it when all versions are there. */
    public function finish(): void
    {
        foreach ($this->made as $number => $file) {
            $source = $this->made[$this->elements[$number]->attribute('source_submission_file_id') ?? ''] ?? null;

            if ($source !== null) {
                $file->update(['source_submission_file_id' => $source->id]);
            }
        }

        foreach (array_diff_key($this->elements, $this->used) as $element) {
            $this->session->warning('plugins.importexport.native.import.warning.fileNotUsed', [
                'name' => array_first($element->localized('name', $this->submission->locale)) ?? $element->attribute('id'),
            ]);
        }
    }

    private function stageOf(Element $element): ?FileStage
    {
        return Format::FILE_STAGES[$element->attribute('stage')] ?? null;
    }

    /** @return list<StoredFile> */
    private function store(Element $element): array
    {
        $current = $element->attribute('file_id');
        $revisions = [];

        foreach ($element->all('file') as $file) {
            $number = $file->attribute('id');
            $stored = $number !== null && isset($this->stored[$number]) ? $this->stored[$number] : $this->storeContents($file, $element);

            if ($stored !== null) {
                $number === $current ? $revisions['current'] = $stored : $revisions[] = $stored;

                if ($number !== null) {
                    $this->stored[$number] = $stored;
                }
            }
        }

        // The present one is the last, wherever it is in the file.
        $present = array_intersect_key($revisions, ['current' => true]);

        return array_values([...array_diff_key($revisions, $present), ...$present]);
    }

    private function storeContents(Element $file, Element $element): ?StoredFile
    {
        $name = array_first($element->localized('name', $this->submission->locale)) ?? 'file';
        $extension = $file->attribute('extension');

        if ($extension !== null && ! str_ends_with(mb_strtolower($name), '.'.mb_strtolower($extension))) {
            $name .= ".$extension";
        }

        $upload = $this->contents->take($file, $name, $this->session);

        return $upload === null ? null : $this->files->add($upload, $this->submission);
    }

    /** @param list<string> $above the numbers of the files that it belongs to, the nearest last */
    private function make(string $number, FileStage $stage, Galley|SubmissionFile|null $owner, array $above = []): void
    {
        $element = $this->elements[$number];
        $revisions = $this->revisions[$number];
        $locale = $this->submission->locale;

        $attributes = [
            'uploader_user_id' => $this->uploader($element)?->id,
            'genre_id' => $this->genre($element, $stage)?->id,
            'viewable' => Session::isTrue($element->attribute('viewable')),
            'publisher_id' => $this->session->identifiers->publisherId($element),
        ];

        foreach (Format::FILE_VALUES as $attribute => $name) {
            $attributes[$attribute] = $element->attribute($name);
        }

        foreach (Format::FILE_TEXTS as $attribute => $name) {
            $attributes[$attribute] = $element->localized($name, $locale);
        }

        $attributes['name'] = $attributes['name'] ?: [$locale => basename($revisions[0]->path)];

        $file = $this->create->handle($this->submission, array_shift($revisions), $stage, $this->session->actor, array_filter($attributes, fn ($value) => $value !== null && $value !== []), $owner);

        foreach ($revisions as $revision) {
            $file->update(['file_id' => $revision->id]);
        }

        $this->session->identifiers->takeFurther($element, $file, $this->session);
        $this->used[$number] = true;
        $this->made[$number] ??= $file;
        $this->makeDependent($file, [...$above, $number]);
    }

    /**
     * Every copy of a file gets its own. A file that says that it belongs to itself would go on forever.
     *
     * @param  list<string>  $above  the numbers of the file and of those that it belongs to
     */
    private function makeDependent(SubmissionFile $file, array $above): void
    {
        foreach ($this->elements as $number => $element) {
            if ($this->stageOf($element) === FileStage::Dependent
                && $element->child('submission_file_ref')?->attribute('id') === array_last($above)
                && ! in_array((string) $number, $above, true)
                && ($this->revisions[$number] ?? []) !== []) {
                $this->make((string) $number, FileStage::Dependent, $file, $above);
            }
        }
    }

    /** Somebody of this journal. The same username can be somebody else's on another installation. */
    private function uploader(Element $element): ?User
    {
        $username = $element->attribute('uploader');

        return ($username === null ? null : User::query()->ofJournal($this->session->journal)->whereLogin('username', $username)->first())
            ?? $this->session->actor;
    }

    private function genre(Element $element, FileStage $stage): ?Genre
    {
        $name = $element->attribute('genre');
        $this->genres ??= $this->session->journal->genres()->orderByDesc('enabled')->orderBy('seq')->orderBy('genre_id')->get();

        if ($name === null) {
            return null;
        }

        $genre = $this->genres->first(fn (Genre $genre) => in_array($name, $genre->name->all(), true));

        if ($genre === null) {
            $genre = $this->genres->first(fn (Genre $genre) => $genre->dependent === ($stage === FileStage::Dependent));
            $this->session->warning('plugins.importexport.native.import.warning.unknownGenre', ['name' => $name, 'instead' => (string) $genre?->name]);
        }

        return $genre;
    }
}
