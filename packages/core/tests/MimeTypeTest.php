<?php

namespace Pkp\Core\Tests;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Pkp\Core\Files\MimeType;

final class MimeTypeTest extends TestCase
{
    #[TestWith(['<p>Moss</p>', 'moss.html', 'text/html'])]
    #[TestWith(['<?xml version="1.0"?><html/>', 'moss.xhtml', 'text/html'])]
    #[TestWith(['<?xml version="1.0"?><article/>', 'moss.xml', 'text/xml'])]
    #[TestWith(['body {}', 'moss.css', 'text/css'])]
    #[TestWith(["%PDF-1.4\n", 'moss.html', 'application/pdf'])]
    #[TestWith(['<p>Moss</p>', 'moss.txt', 'text/plain'])]
    public function test_the_name_helps_only_where_the_content_says_too_little(string $content, string $name, string $type): void
    {
        $path = tempnam(sys_get_temp_dir(), 'type');
        file_put_contents($path, $content);

        try {
            $this->assertSame($type, MimeType::fromPath($path, $name));
        } finally {
            unlink($path);
        }
    }
}
