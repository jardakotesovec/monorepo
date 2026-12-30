<?php

namespace App\Http\Controllers\Site;

use App\Events\ContentViewed;
use App\Http\Controllers\Site\Concerns\FindsPreprints;
use App\Website\HtmlGalley;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pkp\Core\Files\Download;
use Pkp\Core\Files\EmbeddedFileKey;
use Pkp\Core\Models\Context as Server;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Website\HtmlText;
use Pkp\Galleys\Galley;
use Symfony\Component\HttpFoundation\Response;

/** The files of the galleys themselves. */
final readonly class PreprintFileController
{
    use FindsPreprints;

    public function __construct(private Download $download, private EmbeddedFileKey $key, private HtmlText $text, private HtmlGalley $html) {}

    public function download(Request $request, Server $server): Response
    {
        $fileId = $request->route('file') === null ? null : (int) $request->route('file');
        $publication = $this->findPreprint($request, $server, mayHaveKey: $fileId !== null);
        $galley = $this->findGalley($request, $publication);

        if ($fileId !== null && $fileId !== $galley->submission_file_id && ! $galley->isRemote()) {
            return $this->embedded($request, $galley, $fileId);
        }

        $this->abortUnlessVisible($request, $publication);

        if ($galley->isRemote()) {
            return redirect()->away($galley->remote_url);
        }

        $file = $galley->submissionFile;

        if (Download::isBeginning($request)) {
            event(ContentViewed::galley($server, $publication, $galley, $file));
        }

        return $request->boolean('inline') && HtmlText::isHtml($file)
            ? $this->text->send($this->html->contents($galley))
            : $this->download->sendInParts($file->file->path, $this->nameOf($file, $galley), $file->file->mimetype, $request->boolean('inline'));
    }

    /** Addresses that name a file without saying "download". */
    public function moved(Request $request, Server $server): RedirectResponse
    {
        $galley = $this->findGalley($request, $this->findPreprint($request, $server));

        return redirect()->to("{$galley->downloadUrl()}/{$request->route('file')}", 301);
    }

    /** A picture, style or script of an HTML text. */
    private function embedded(Request $request, Galley $galley, int $fileId): Response
    {
        $file = HtmlText::isHtml($galley->submissionFile) ? HtmlText::files($galley->submissionFile, $galley->publication)->firstWhere('submission_file_id', $fileId) : null;
        abort_if($file === null, 404);

        if (! $this->key->isValid($request)) {
            $this->abortUnlessVisible($request, $galley->publication);
        }

        return $this->text->sendFile($file, $this->nameOf($file, $galley));
    }

    private function nameOf(SubmissionFile $file, Galley $galley): string
    {
        return (string) $file->name->best($galley->publication->submission->locale) ?: 'file';
    }
}
