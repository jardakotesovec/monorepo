<?php

namespace App\Http\Controllers\Site;

use App\Enums\AccessReason;
use App\Events\ContentViewed;
use App\Http\Controllers\Site\Concerns\FindsArticles;
use App\Jats\JatsArticle;
use App\Payments\Access;
use App\Website\HtmlGalley;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Files\Download;
use Pkp\Core\Files\EmbeddedFileKey;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Website\HtmlText;
use Pkp\Galleys\Galley;
use Symfony\Component\HttpFoundation\Response;

/** The files of articles themselves. */
final readonly class ArticleFileController
{
    use FindsArticles;

    public function __construct(
        private Access $access,
        private Download $download,
        private EmbeddedFileKey $key,
        private HtmlText $text,
        private HtmlGalley $html,
    ) {}

    public function download(Request $request, Journal $journal): Response
    {
        $fileId = $request->route('file') === null ? null : (int) $request->route('file');
        $publication = $this->findArticle($request, $journal, mayHaveKey: $fileId !== null);
        $galley = $this->findGalley($request, $publication);

        if ($fileId !== null && $fileId !== $galley->submission_file_id && ! $galley->isRemote()) {
            return $this->embedded($request, $galley, $fileId);
        }

        $this->abortUnlessVisible($request, $publication);
        $decision = $this->access->toGalley($galley, $request->user(), $request->ip());

        if ($refusal = $this->refuse($decision, $publication)) {
            return $refusal;
        }

        if ($galley->isRemote()) {
            return redirect()->away($galley->remote_url);
        }

        $file = $galley->submissionFile;

        if (Download::isBeginning($request)) {
            event(ContentViewed::galley($journal, $publication, $galley, $file));
        }

        if ($request->boolean('inline') && HtmlText::isHtml($file)) {
            $isOpen = $decision->reason === AccessReason::OpenAccess && ! $journal->restrict_work_access;

            return $this->text->send($this->html->contents($galley, $isOpen));
        }

        return $this->download->sendInParts($file->file->path, $this->nameOf($file, $publication), $file->file->mimetype, $request->boolean('inline'));
    }

    /** The JATS XML, if the editors show it to readers: their file, or what is made from the metadata. */
    public function jats(Request $request, Journal $journal, JatsArticle $jats): Response
    {
        $publication = $this->findArticle($request, $journal)->loadMissing('issue');
        abort_unless($publication->jats_public_visibility, 404);

        if ($refusal = $this->refuse($this->access->of($request, $journal)->toArticle($publication), $publication)) {
            // The browser would stay on the page for signing in while it saves the file.
            redirect()->setIntendedUrl($publication->url());

            return $refusal;
        }

        $xml = $jats->of($publication);

        // Metadata alone is not the article.
        if (preg_match('~<body[\s>]~', $xml) === 1) {
            event(ContentViewed::jats($journal, $publication));
        }

        return response($xml, headers: [
            'Content-Type' => 'application/xml',
            'Content-Disposition' => JatsArticle::disposition($publication),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-cache',
        ]);
    }

    /** Addresses that name a file without saying "download". */
    public function moved(Request $request, Journal $journal): RedirectResponse
    {
        $publication = $this->findArticle($request, $journal);
        $galley = $this->findGalley($request, $publication);
        $fileId = $request->route('file');
        $address = $galley->downloadUrl();

        return redirect()->to($fileId === null ? $address : "$address/$fileId", 301);
    }

    /** Supplementary files had ids of their own before they became galleys. */
    public function supplementary(Journal $journal, string $address, string $oldFile): RedirectResponse
    {
        $galley = Galley::query()
            ->whereHas('publication', fn (Builder $publication) => $publication
                ->where('status', PublicationStatus::Published)
                ->whereHas('submission', fn (Builder $submission) => $submission->where('context_id', $journal->id)))
            ->whereHas('submissionFile.settingRows', fn (Builder $rows) => $rows
                ->where('setting_name', 'old-supp-id')
                ->where('setting_value', $oldFile))
            ->with('publication.submission')
            ->latest('publication_id')
            ->firstOrFail();
        $galley->publication->submission->setRelation('context', $journal);

        return redirect()->to($galley->downloadUrl(), 301);
    }

    /** A picture, style or script of an HTML text. */
    private function embedded(Request $request, Galley $galley, int $fileId): Response
    {
        $publication = $galley->publication;
        $file = HtmlText::isHtml($galley->submissionFile) ? HtmlText::files($galley->submissionFile, $publication)->firstWhere('submission_file_id', $fileId) : null;
        abort_if($file === null, 404);

        if (! $this->key->isValid($request)) {
            $this->abortUnlessVisible($request, $publication);

            if ($refusal = $this->refuse($this->access->toGalley($galley, $request->user(), $request->ip()), $publication)) {
                return $refusal;
            }
        }

        return $this->text->sendFile($file, $this->nameOf($file, $publication));
    }

    private function nameOf(SubmissionFile $file, Publication $publication): string
    {
        return (string) $file->name->best($publication->submission->locale) ?: 'file';
    }
}
