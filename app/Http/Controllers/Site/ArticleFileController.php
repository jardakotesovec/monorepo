<?php

namespace App\Http\Controllers\Site;

use App\Enums\AccessReason;
use App\Enums\PublicationStatus;
use App\Events\ContentViewed;
use App\Files\Download;
use App\Files\EmbeddedFileKey;
use App\Http\Controllers\Site\Concerns\FindsArticles;
use App\Jats\JatsArticle;
use App\Models\Galley;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\SubmissionFile;
use App\Payments\Access;
use App\Website\HtmlGalley;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The files of articles themselves. */
final readonly class ArticleFileController
{
    use FindsArticles;

    /** The database has text/plain for some of them, and browsers insist on the right type. */
    private const array EMBEDDED_TYPES = ['css' => 'text/css', 'js' => 'text/javascript', 'mjs' => 'text/javascript', 'svg' => 'image/svg+xml'];

    public function __construct(
        private Access $access,
        private Download $download,
        private EmbeddedFileKey $key,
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

        if ($request->boolean('inline') && HtmlGalley::isHtml($file)) {
            $isOpen = $decision->reason === AccessReason::OpenAccess && ! $journal->restrict_article_access;

            return response($this->html->contents($galley, $isOpen))->withHeaders([
                'Content-Type' => 'text/html; charset=utf-8',
                'Content-Security-Policy' => HtmlGalley::POLICY,
                'X-Content-Type-Options' => 'nosniff',
                'X-Robots-Tag' => 'noindex',
            ]);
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
        $galley->publication->submission->setRelation('journal', $journal);

        return redirect()->to($galley->downloadUrl(), 301);
    }

    /** A picture, style or script of an HTML text. */
    private function embedded(Request $request, Galley $galley, int $fileId): Response
    {
        $publication = $galley->publication;
        $file = HtmlGalley::isHtml($galley->submissionFile) ? HtmlGalley::files($galley)->firstWhere('submission_file_id', $fileId) : null;
        abort_if($file === null, 404);

        if (! $this->key->isValid($request, $galley->galley_id, $fileId)) {
            $this->abortUnlessVisible($request, $publication);

            if ($refusal = $this->refuse($this->access->toGalley($galley, $request->user(), $request->ip()), $publication)) {
                return $refusal;
            }
        }

        $type = self::EMBEDDED_TYPES[strtolower(pathinfo((string) $file->name->best(), PATHINFO_EXTENSION))] ?? $file->file->mimetype;
        $response = $this->download->sendInParts($file->file->path, $this->nameOf($file, $publication), $type, inline: true);
        // For fonts, and for scripts that read data: the sandbox of the text is another site for the browser.
        $response->headers->set('Access-Control-Allow-Origin', '*');

        return $response;
    }

    private function nameOf(SubmissionFile $file, Publication $publication): string
    {
        return (string) $file->name->best($publication->submission->locale) ?: 'file';
    }
}
