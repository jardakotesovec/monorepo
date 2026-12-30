<?php

namespace Tests\Unit\Xml;

use PHPUnit\Framework\TestCase;
use Pkp\Core\Xml\XmlBuilder;
use Pkp\Core\Xml\XmlDocument;

final class XmlTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = sys_get_temp_dir().'/ojs-xml-'.bin2hex(random_bytes(6));
        mkdir($this->directory);
        file_put_contents("$this->directory/secret.txt", 'very secret');
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob("$this->directory/*") ?: []);
        rmdir($this->directory);
        parent::tearDown();
    }

    public function test_text_is_escaped_and_cleaned(): void
    {
        $xml = new XmlBuilder;
        $xml->group('a', ['b' => '"<&'], fn () => $xml->leaf('c', "x & y <z>\x08")->leaf('d', null));
        $text = $xml->toString();

        $this->assertStringContainsString('<a b="&quot;&lt;&amp;">', $text);
        $this->assertStringContainsString('<c>x &amp; y &lt;z&gt;</c>', $text);
        $this->assertStringNotContainsString('<d', $text);
    }

    public function test_a_long_document_is_written_in_parts(): void
    {
        $file = "$this->directory/long.xml";
        $xml = XmlBuilder::toFile($file);
        $xml->group('list', [], function () use ($xml) {
            foreach ([1, 2, 3] as $number) {
                $xml->group('entry', [], fn () => $xml->text((string) $number));
            }
        });
        $xml->finish();

        $document = XmlDocument::parse((string) file_get_contents($file));
        $this->assertNotNull($document);
        $this->assertSame('6', (string) $document->evaluate('sum(/list/entry)'));
    }

    public function test_answers_of_services_cannot_read_files_or_grow(): void
    {
        $this->assertNotNull(XmlDocument::parse('<a><b/></a>'));
        $this->assertNull(XmlDocument::parse(''));
        $this->assertNull(XmlDocument::parse('Bad gateway'));
        $this->assertNull(XmlDocument::parse('<a><b></a>'));
        $this->assertNull(XmlDocument::parse("<!DOCTYPE a [<!ENTITY s SYSTEM \"file://$this->directory/secret.txt\">]><a>&s;</a>"));
        $this->assertNull(XmlDocument::parse('<!DOCTYPE a><a/>'));
        $this->assertNull(XmlDocument::parse('<a>'.str_repeat(' ', 10_000_001).'</a>'));
    }

    public function test_a_schema_only_gets_what_is_beside_it(): void
    {
        $schema = fn (string $import) => '<xs:schema xmlns:xs="http://www.w3.org/2001/XMLSchema">'.$import.'<xs:element name="a" type="kind"/></xs:schema>';
        file_put_contents("$this->directory/kinds.xsd", '<xs:schema xmlns:xs="http://www.w3.org/2001/XMLSchema"><xs:simpleType name="kind"><xs:restriction base="xs:integer"/></xs:simpleType></xs:schema>');
        file_put_contents("$this->directory/here.xsd", $schema('<xs:include schemaLocation="https://schema.example/v1/kinds.xsd"/>'));
        file_put_contents("$this->directory/gone.xsd", $schema('<xs:include schemaLocation="https://schema.example/v1/other.xsd"/>'));

        $this->assertSame([], XmlDocument::schemaErrors('<a>1</a>', "$this->directory/here.xsd"));
        $this->assertCount(1, XmlDocument::schemaErrors('<a>one</a>', "$this->directory/here.xsd"));
        $this->assertNotSame([], XmlDocument::schemaErrors('<a>1</a>', "$this->directory/gone.xsd"));
        $this->assertNotSame([], XmlDocument::schemaErrors('<a>', "$this->directory/here.xsd"));
    }
}
