<?php

namespace App\Website;

use App\Enums\FileStage;
use App\Enums\MediaVariant;
use App\Files\EmbeddedFileKey;
use App\Files\MimeType;
use App\Models\Galley;
use App\Models\Site;
use App\Models\SubmissionFile;
use App\Support\Html;
use Illuminate\Container\Attributes\Storage;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * A full text in HTML that the journal made. It is a page of its own with
 * pictures, styles and scripts, which it names as they were called when they
 * were uploaded.
 *
 * It is sent for a sandbox: its scripts run, but neither see the reader's
 * account nor anything else of this site.
 */
final readonly class HtmlGalley
{
    public const string POLICY = 'sandbox allow-downloads allow-forms allow-modals allow-popups allow-popups-to-escape-sandbox allow-scripts allow-top-navigation-by-user-activation';

    public function __construct(
        private EmbeddedFileKey $key,
        private Themes $themes,
        #[Storage('local')] private FilesystemAdapter $disk,
        #[Storage('public')] private FilesystemAdapter $publicDisk,
    ) {}

    public static function isHtml(?SubmissionFile $file): bool
    {
        return MimeType::isHtml($file?->file->mimetype);
    }

    /**
     * Pictures, styles and so on that the text can have in it: those uploaded with
     * it, and the media of the article. The print version of a picture is not for this.
     *
     * @return Collection<int, SubmissionFile>
     */
    public static function files(Galley $galley): Collection
    {
        $media = $galley->publication->files()->inStage(FileStage::Media)->with('file')->get()
            ->reject(fn (SubmissionFile $file) => $file->variant_type === MediaVariant::HighResolution);

        return $media->toBase()->concat($galley->submissionFile->dependentFiles()->with('file')->get());
    }

    /**
     * The text with addresses that work.
     *
     * @param  Galley  $galley  with its file, publication, issue, submission and journal
     * @param  bool  $isOpen  everybody can read it
     */
    public function contents(Galley $galley, bool $isOpen): string
    {
        $publication = $galley->publication;
        $journal = $publication->submission->journal;
        $html = $this->disk->get($galley->submissionFile->file->path) ?? abort(404);
        // Of two files with the same name the one that was uploaded with the text counts.
        $files = self::files($galley)->keyBy(fn (SubmissionFile $file) => (string) $file->name->best($publication->submission->locale));

        foreach ($files as $name => $file) {
            $html = $this->link($html, (string) $name, $this->address($galley, $file, $isOpen));
        }

        $html = preg_replace_callback('~(<[^<>]*")ojs://([^"]+)("[^<>]*>)~i', fn (array $match) => $match[1].e($this->resolve($match[2], $galley)).$match[3], $html) ?? $html;

        return strtr($this->withStyles($html, $files, $galley), [
            '{$issueTitle}' => e($publication->issue?->identification() ?? ''),
            '{$journalTitle}' => e($journal->name),
            '{$siteTitle}' => e(Site::current()->title),
            '{$currentUrl}' => e($galley->url()),
        ]);
    }

    private function address(Galley $galley, SubmissionFile $file, bool $isOpen): string
    {
        $address = $galley->downloadUrl($file);

        return $isOpen ? $address : $this->key->sign($address, $galley->galley_id, $file->submission_file_id);
    }

    /** In src, href and data, in url() of styles, and in url: '…' of scripts. */
    private function link(string $html, string $name, string $address): string
    {
        $names = implode('|', array_unique([preg_quote($name, '~'), preg_quote(rawurlencode($name), '~'), preg_quote(e($name), '~')]));
        $escaped = e($address);

        $patterns = [
            '~\b(src|href|data|poster)(\s*=\s*)(["\'])(?:[^"\'<>]*/)?(?:'.$names.')\3~i' => fn (array $match) => "$match[1]$match[2]$match[3]$escaped$match[3]",
            '~\burl\(\s*(["\']?)(?:'.$names.')\1\s*\)~i' => fn () => "url($address)",
            '~\burl\s*:\s*\'(?:'.$names.')\'~i' => fn () => "url:'$address'",
        ];

        foreach ($patterns as $pattern => $replace) {
            $html = preg_replace_callback($pattern, $replace, $html) ?? $html;
        }

        return $html;
    }

    /** Links that go to the right place wherever the journal is: ojs://article/12, ojs://issue/3, ojs://public/logo.png. */
    private function resolve(string $address, Galley $galley): string
    {
        $journal = $galley->publication->submission->journal;
        [$path, $anchor] = [Str::before($address, '#'), Str::contains($address, '#') ? '#'.Str::after($address, '#') : ''];
        $parts = explode('/', $path);
        $rest = implode('/', array_slice($parts, 1));

        return match (Str::lower($parts[0])) {
            'journal' => url($parts[1] ?? $journal->path),
            'article' => $rest === '' ? $address : url("$journal->path/article/view/$parts[1]"),
            'issue' => url("$journal->path/issue/".($rest === '' ? 'current' : "view/$parts[1]")),
            'sitepublic' => $this->publicDisk->url("site/$rest"),
            'public' => $this->publicDisk->url("journals/$journal->id/$rest"),
            default => $address,
        }.$anchor;
    }

    /**
     * A text without styles of its own looks like the rest of the website.
     *
     * @param  Collection<string, SubmissionFile>  $files
     */
    private function withStyles(string $html, Collection $files, Galley $galley): string
    {
        if ($files->contains(fn (SubmissionFile $file, string $name) => Str::endsWith(Str::lower($name), '.css')) || preg_match('~<style\b|<link\b[^>]*stylesheet~i', $html)) {
            return $html;
        }

        $theme = $this->themes->of($galley->publication->submission->journal);
        $style = view('components.html-galley-style', ['variables' => $theme->cssVariables()])->render();

        return preg_match('~</head>~i', $html) === 1
            ? preg_replace_callback('~</head>~i', fn (array $match) => $style.$match[0], $html, 1)
            : $style.$html;
    }

    /** For titles in lists of files and the like. */
    public static function titleOf(Galley $galley): string
    {
        return __('submission.representationOfTitle', [
            'representation' => $galley->label,
            'title' => Html::text($galley->publication->fullTitle()),
        ]);
    }
}
