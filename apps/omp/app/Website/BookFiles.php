<?php

namespace App\Website;

use App\Models\PublicationFormat;
use App\Sales\Access;
use App\Sales\FileAccess;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Support\Collection;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Payments\Price;

/** What readers can open of a book, the whole or one chapter. */
final readonly class BookFiles
{
    public function __construct(private FileAccess $access, private Guard $auth) {}

    /** @return Collection<int, PublicationFormat> in the order of the editors, also those that are only described */
    public function formats(Publication $publication): Collection
    {
        return $publication->publicationFormats
            ->filter(fn (PublicationFormat $format) => $format->isOffered())
            ->each(fn (PublicationFormat $format) => $format->setRelation('publication', $publication))
            ->values();
    }

    /**
     * Links to the pages of the files, by format, the newest first. A file for sale says what it costs. A format without a file for this reader
     * is left out.
     *
     * @param  int|null  $chapterId  null for files of the whole book
     * @return list<array{format: PublicationFormat, links: list<array{label: string, url: string}>}>
     */
    public function links(Publication $publication, ?int $chapterId = null): array
    {
        $press = $publication->submission->context;
        $user = $this->auth->user();
        $formats = [];

        foreach ($this->formats($publication) as $format) {
            if ($format->isRemote()) {
                // Another site has the whole book.
                $links = $chapterId === null ? [['label' => (string) $format->name, 'url' => $format->remote_url]] : [];
            } else {
                $files = $format->files->filter(fn (SubmissionFile $file) => $file->chapter_id === $chapterId && $this->access->to($file, $press, $user) !== Access::Closed)
                    ->sortByDesc(fn (SubmissionFile $file) => [$file->created_at, $file->id]);
                // Of several the names tell them apart.
                $nameOf = fn (SubmissionFile $file) => (string) ($files->count() === 1 ? $format->name : $file->name);
                $links = $files->toBase()->map(fn (SubmissionFile $file) => [
                    'label' => $this->label($nameOf($file), $this->access->to($file, $press, $user) === Access::Open ? null : $this->access->price($file, $press)),
                    'url' => $format->fileUrl($file),
                ])->values()->all();
            }

            if ($links !== []) {
                $formats[] = ['format' => $format, 'links' => $links];
            }
        }

        return $formats;
    }

    /** Also on the page to buy it. */
    public static function label(string $name, ?Price $price): string
    {
        return $price === null ? $name : __('payment.directSales.purchase', ['format' => $name, 'amount' => $price->amount, 'currency' => (string) $price->currency]);
    }
}
