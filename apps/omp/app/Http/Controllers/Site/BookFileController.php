<?php

namespace App\Http\Controllers\Site;

use App\Enums\PaymentType;
use App\Events\ContentViewed;
use App\Http\Controllers\Site\Concerns\FindsBooks;
use App\Models\PublicationFormat;
use App\Sales\Access;
use App\Sales\FileAccess;
use App\Website\BookFiles;
use App\Website\HtmlBook;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pkp\Core\Actions\Payments\RequestPayment;
use Pkp\Core\Files\Download;
use Pkp\Core\Files\EmbeddedFileKey;
use Pkp\Core\Localization\Dates;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Routing\Page;
use Pkp\Core\Website\FileViewers;
use Pkp\Core\Website\Head;
use Pkp\Core\Website\HtmlText;
use Symfony\Component\HttpFoundation\Response;

/** The files of the publication formats: in a page around them, or as a download. */
final readonly class BookFileController
{
    use FindsBooks;

    public function __construct(private FileViewers $viewers, private Download $download, private EmbeddedFileKey $key, private HtmlText $text, private HtmlBook $html, private FileAccess $access) {}

    public function show(Request $request, Press $press): View|Response
    {
        $format = $this->findFormat($request, $press);
        $publication = $format->publication;
        $file = $this->files($format)->findOrFail((int) $request->route('file'));

        if ($refusal = $this->refuse($request, $format, $file)) {
            return $refusal;
        }

        $viewer = $this->viewers->for($file->file->mimetype);

        if ($viewer === null) {
            return redirect()->to($format->downloadUrl($file));
        }

        $current = $publication->submission->currentPublication;
        $isOutdated = $publication->isPublished() && $current?->isPublished() && ! $publication->is($current);

        return view($viewer->view(), [
            // Search engines read the page of the book, which leads here.
            'head' => Head::page(e(__('catalog.viewableFile.title', ['type' => (string) $format->name, 'title' => (string) $file->name])))->noIndex(),
            // A format can have a PDF for each chapter.
            'title' => HtmlText::isHtml($file) ? $publication->fullTitle() : e((string) $file->name),
            'workTitle' => $publication->title->best(),
            'backUrl' => $publication->url(),
            'downloadUrl' => $format->downloadUrl($file),
            'fileUrl' => $format->downloadUrl($file, inline: true),
            'notice' => $isOutdated ? __('submission.outdatedVersion', [
                'datePublished' => Dates::long($publication->date_published, $press),
                'urlRecentVersion' => $current->url(),
            ]) : null,
        ]);
    }

    public function download(Request $request, Press $press): Response
    {
        $format = $this->findFormat($request, $press, mayHaveKey: true);
        $file = $this->files($format)->find((int) $request->route('file'));

        if ($file === null) {
            return $this->embedded($request, $press, $format);
        }

        if ($refusal = $this->refuse($request, $format, $file)) {
            return $refusal;
        }

        if (Download::isBeginning($request)) {
            event(ContentViewed::file($press, $format->publication, $format, $file));
        }

        return $request->boolean('inline') && HtmlText::isHtml($file)
            ? $this->text->send($this->html->contents($format, $file))
            : $this->download->sendInParts($file->file->path, (string) $file->name ?: 'file', $file->file->mimetype, $request->boolean('inline'));
    }

    /** Asks to pay for a file. The payment has a page of its own. */
    public function buy(Request $request, Press $press, RequestPayment $requestPayment): RedirectResponse
    {
        $format = $this->findFormat($request, $press);
        $file = $this->files($format)->findOrFail((int) $request->route('file'));
        abort_unless($format->isOffered() && $format->publication->isPublished(), 404);

        if ($this->access->to($file, $press, $request->user()) !== Access::Buy) {
            return redirect()->to($format->fileUrl($file));
        }

        $payment = $requestPayment->handle($press, $request->user(), PaymentType::PurchaseFile, $file->id, $this->access->price($file, $press), $format->fileUrl($file));

        return redirect()->route('payment.show', [$press, $payment]);
    }

    /** A picture, style or script of an HTML text of this format. The media of the book can be in several texts. */
    private function embedded(Request $request, Press $press, PublicationFormat $format): Response
    {
        $fileId = (int) $request->route('file');
        $texts = $this->files($format)->get()->toBase()->filter(HtmlText::isHtml(...));
        $found = $texts->map(fn (SubmissionFile $text) => HtmlText::files($text, $format->publication)->firstWhere('submission_file_id', $fileId))->filter();
        $file = $found->first() ?? abort(404);

        if (! $this->key->isValid($request)) {
            // One of the texts is enough.
            $text = $texts->intersectByKeys($found)->sortByDesc(fn (SubmissionFile $text) => $this->access->to($text, $press, $request->user()) === Access::Open)->firstOrFail();

            if ($refusal = $this->refuse($request, $format, $text)) {
                return $refusal;
            }
        }

        return $this->text->sendFile($file, (string) $file->name ?: 'file');
    }

    /** @param bool $mayHaveKey whoever calls it asks refuse() where there is no key */
    private function findFormat(Request $request, Press $press, bool $mayHaveKey = false): PublicationFormat
    {
        $publication = $this->findBook($request, $press, $mayHaveKey);

        return $publication->publicationFormats()->whereUrlId($request->route('format'))->firstOrFail()->setRelation('publication', $publication);
    }

    /** @return Builder<SubmissionFile> */
    private function files(PublicationFormat $format): Builder
    {
        return $format->files()->with('file')->getQuery();
    }

    /** What a reader gets in place of a file that they cannot have now. Whoever prepares the version tries the links before. */
    private function refuse(Request $request, PublicationFormat $format, SubmissionFile $file): ?Response
    {
        $publication = $format->publication;
        $press = $publication->submission->context;
        $this->abortUnlessVisible($request, $publication);

        if ($request->user()?->can('viewDetails', $publication)) {
            return null;
        }

        abort_unless($format->isOffered(), 404);

        return match ($this->access->to($file, $press, $request->user())) {
            Access::Open => null,
            Access::Closed => abort(404),
            Access::SignIn => redirect()->guest(Page::here('login')),
            Access::Buy => response()->view('pages.file-for-sale', [
                'head' => Head::page($publication->fullTitle())->noIndex(),
                'publication' => $publication,
                'file' => $file,
                'label' => BookFiles::label((string) $format->name, $this->access->price($file, $press)),
                'buyUrl' => $format->fileUrl($file),
            ], 403),
        };
    }
}
