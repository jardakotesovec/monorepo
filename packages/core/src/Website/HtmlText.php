<?php

namespace Pkp\Core\Website;

use Closure;
use Illuminate\Container\Attributes\Storage;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\MediaVariant;
use Pkp\Core\Files\Download;
use Pkp\Core\Files\EmbeddedFileKey;
use Pkp\Core\Files\MimeType;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\SubmissionFile;
use Symfony\Component\HttpFoundation\Response as AnyResponse;

/**
 * A full text in HTML that the editors made. It is a page of its own with
 * pictures, styles and scripts, which it names as they were called when they
 * were uploaded.
 *
 * It is sent for a sandbox: its scripts run, but neither see the reader's
 * account nor anything else of this site.
 */
final readonly class HtmlText
{
    private const string POLICY = 'sandbox allow-downloads allow-forms allow-modals allow-popups allow-popups-to-escape-sandbox allow-scripts allow-top-navigation-by-user-activation';

    /** The database has text/plain for some of them, and browsers insist on the right type. */
    private const array EMBEDDED_TYPES = ['css' => 'text/css', 'js' => 'text/javascript', 'mjs' => 'text/javascript', 'svg' => 'image/svg+xml'];

    public function __construct(
        private ApplicationDefinition $application,
        private Download $download,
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
     * it, and the media of the publication. The print version of a picture is not for this.
     *
     * @return Collection<int, SubmissionFile>
     */
    public static function files(SubmissionFile $text, Publication $publication): Collection
    {
        $media = $publication->files()->inStage(FileStage::Media)->with('file')->get()
            ->reject(fn (SubmissionFile $file) => $file->variant_type === MediaVariant::HighResolution);

        return $media->toBase()->concat($text->dependentFiles()->with('file')->get());
    }

    /**
     * The text with addresses that work.
     *
     * @param  Publication  $publication  with its submission and context
     * @param  bool  $isOpen  everybody can read it who can read what the context publishes
     * @param  Closure(SubmissionFile): string  $address  of a file that the text names
     * @param  Closure(string, string|null): (string|null)  $link  the page of a kind of thing with this id, null if there is none
     * @param  array<string, string|null>  $words  what stands in the text for others, e.g. for `{$currentUrl}`
     */
    public function contents(SubmissionFile $text, Publication $publication, bool $isOpen, Closure $address, Closure $link, array $words): string
    {
        $context = $publication->submission->context;
        abort_unless($this->disk->exists($text->file->path), 404);
        $html = $this->disk->get($text->file->path);
        // Of two files with the same name the one that was uploaded with the text counts.
        $files = self::files($text, $publication)->keyBy(fn (SubmissionFile $file) => (string) $file->name->best($publication->submission->locale));

        $needsKey = ! $isOpen || ! $context->isOpenToEverybody();

        foreach ($files as $name => $file) {
            $url = $needsKey ? $this->key->sign($address($file), $file->submission_file_id) : $address($file);
            $html = $this->link($html, (string) $name, $url);
        }

        $html = preg_replace_callback('~(<[^<>]*")o(?:js|mp|ps)://([^"]+)("[^<>]*>)~i', fn (array $match) => $match[1].e($this->resolve($match[2], $context, $link)).$match[3], $html) ?? $html;

        return strtr($this->withStyles($html, $files, $context), array_map(e(...), ['{$siteTitle}' => Site::current()->title, ...$words]));
    }

    /** What contents() gives, for the sandbox. */
    public function send(string $html): Response
    {
        return response($html)->withHeaders([
            'Content-Type' => 'text/html; charset=utf-8',
            'Content-Security-Policy' => self::POLICY,
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    /** One of its files */
    public function sendFile(SubmissionFile $file, string $name): AnyResponse
    {
        $type = self::EMBEDDED_TYPES[strtolower(pathinfo((string) $file->name->best(), PATHINFO_EXTENSION))] ?? $file->file->mimetype;
        $response = $this->download->sendInParts($file->file->path, $name, $type, inline: true);
        // For fonts, and for scripts that read data: the sandbox of the text is another site for the browser.
        $response->headers->set('Access-Control-Allow-Origin', '*');

        return $response;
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

    /**
     * Links that go to the right place wherever the context is, e.g. to public/logo.png.
     *
     * @param  Closure(string, string|null): (string|null)  $link
     */
    private function resolve(string $address, Context $context, Closure $link): string
    {
        [$path, $anchor] = [Str::before($address, '#'), Str::contains($address, '#') ? '#'.Str::after($address, '#') : ''];
        $parts = explode('/', $path);
        $kind = Str::lower($parts[0]);
        $rest = implode('/', array_slice($parts, 1));

        return (match ($kind) {
            'sitepublic' => $this->publicDisk->url("site/$rest"),
            'public' => $this->publicDisk->url("{$this->application->context()->directory}/$context->id/$rest"),
            default => $link($kind, ($parts[1] ?? '') === '' ? null : $parts[1]) ?? $path,
        }).$anchor;
    }

    /**
     * A text without styles of its own looks like the rest of the website.
     *
     * @param  Collection<string, SubmissionFile>  $files
     */
    private function withStyles(string $html, Collection $files, Context $context): string
    {
        if ($files->contains(fn (SubmissionFile $file, string $name) => Str::endsWith(Str::lower($name), '.css')) || preg_match('~<style\b|<link\b[^>]*stylesheet~i', $html)) {
            return $html;
        }

        $style = view('components.html-text-style', ['variables' => $this->themes->of($context)->cssVariables()])->render();

        return preg_match('~</head>~i', $html) === 1
            ? preg_replace_callback('~</head>~i', fn (array $match) => $style.$match[0], $html, 1)
            : $style.$html;
    }
}
