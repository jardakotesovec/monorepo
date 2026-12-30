<?php

namespace Tests\Feature\Files;

use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\ReviewExport\PdfDocument;
use Tests\TestCase;

final class PdfDocumentTest extends TestCase
{
    private const string DOT = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    public function test_a_picture_in_the_page_itself_is_shown(): void
    {
        $this->assertStringContainsString('/Subtype /Image', PdfDocument::fromHtml('<p>Moss</p><img src="data:image/png;base64,'.self::DOT.'">', 'Moss'));
    }

    /** @return array<string, array{string}> */
    public static function references(): array
    {
        return [
            'picture' => ['<img src="ADDRESS">'],
            'drawing' => ['<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="9" height="9"><image xlink:href="ADDRESS" width="9" height="9"/></svg>'],
            'background' => ['<div style="background: url(ADDRESS)">Moss</div>'],
            'style sheet' => ['<link rel="stylesheet" href="ADDRESS"><p>Moss</p>'],
            'imported style sheet' => ['<style>@import url("ADDRESS");</style><p>Moss</p>'],
        ];
    }

    #[DataProvider('references')]
    public function test_nothing_is_loaded(string $html): void
    {
        $file = sys_get_temp_dir().'/'.uniqid('dot').'.png';
        file_put_contents($file, base64_decode(self::DOT));
        $server = stream_socket_server('tcp://127.0.0.1:0');

        try {
            $fromDisk = PdfDocument::fromHtml(str_replace('ADDRESS', $file, $html), 'Moss');
            PdfDocument::fromHtml(str_replace('ADDRESS', 'http://'.stream_socket_get_name($server, false).'/dot.png', $html), 'Moss');
        } finally {
            unlink($file);
        }

        $this->assertStringNotContainsString('/Subtype /Image', $fromDisk);
        $this->assertFalse(@stream_socket_accept($server, 0), 'Somebody asked the server.');
    }
}
