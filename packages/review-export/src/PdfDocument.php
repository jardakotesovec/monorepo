<?php

namespace Pkp\ReviewExport;

use Illuminate\Support\Facades\File;
use Mpdf\Container\SimpleContainer;
use Mpdf\File\LocalContentLoaderInterface;
use Mpdf\Http\ClientInterface;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Mpdf\PsrHttpMessageShim\Response;
use Psr\Http\Message\RequestInterface;

/** Makes a PDF of a page. Pictures and style sheets that the page refers to are never loaded, neither from an address nor from the disk. */
final class PdfDocument
{
    /**
     * @param  string  $html  a complete page of the application. Put a picture into it as data: `<img src="data:image/png;base64,…">`
     * @param  string  $title  for the reader of the PDF, not on the page
     */
    public static function fromHtml(string $html, string $title): string
    {
        $directory = storage_path('framework/cache/pdf');
        File::ensureDirectoryExists($directory);

        $pdf = new Mpdf([
            'tempDir' => $directory,
            // Finds a font for every script that is in the text.
            'autoScriptToLang' => true, 'autoLangToFont' => true, 'autoArabic' => true,
        ], self::nothingToLoad());
        $pdf->SetTitle($title);
        $pdf->SetFooter('{PAGENO} / {nbpg}');
        $pdf->WriteHTML($html);

        return $pdf->Output('', Destination::STRING_RETURN);
    }

    /** What users wrote could otherwise make the server read its own files, or addresses inside of its network. */
    private static function nothingToLoad(): SimpleContainer
    {
        return new SimpleContainer([
            'httpClient' => new class implements ClientInterface
            {
                public function sendRequest(RequestInterface $request): Response
                {
                    return new Response(404);
                }
            },
            'localContentLoader' => new class implements LocalContentLoaderInterface
            {
                public function load($path): string
                {
                    return '';
                }
            },
        ]);
    }
}
