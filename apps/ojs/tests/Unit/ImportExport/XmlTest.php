<?php

namespace Tests\Unit\ImportExport;

use DOMDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\ImportExport\RunFailed;
use Pkp\Core\ImportExport\Xml\Element;
use Pkp\Core\ImportExport\Xml\Marker;
use Pkp\Core\ImportExport\Xml\RecordReader;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Xml\XmlBuilder;
use Tests\TestCase;

final class XmlTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = sys_get_temp_dir().'/'.uniqid('ojs-xml-');
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob("$this->directory/*"));
        rmdir($this->directory);
        parent::tearDown();
    }

    public function test_records_come_one_by_one_with_the_elements_that_hold_them(): void
    {
        $read = $this->read('<?xml version="1.0"?>
            <!-- by hand -->
            <list xmlns="urn:x" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:schemaLocation="urn:x x.xsd" size="2">
                <group><name>A</name>
                    <list><item id="1"><title>One</title><title locale="fr"> Un &amp; un </title><title locale="de"/></item><item id=" "/></list>
                </group>
            </list>');

        $this->assertSame(
            ['+list', '+group', 'name', '+list', 'item', 'item', '-list', '-group', '-list'],
            array_map(fn (Element|Marker $part) => $part instanceof Marker ? ($part->isEnd ? '-' : '+').$part->element->name : $part->name, $read),
        );
        $this->assertSame(['size' => '2'], $read[0]->element->attributes);
        $this->assertSame('A', $read[2]->value());
        $this->assertSame(['en' => 'One', 'fr' => 'Un & un'], $read[4]->localized('title', 'en'));
        $this->assertSame(['1', 5], [$read[4]->attribute('id'), $read[4]->line]);
        $this->assertNull($read[5]->attribute('id'));
    }

    public function test_the_root_can_be_the_record(): void
    {
        $read = $this->read('<item xmlns="urn:x"><title>Alone</title></item>');

        $this->assertCount(1, $read);
        $this->assertSame('Alone', $read[0]->text('title'));
    }

    public function test_other_encodings(): void
    {
        $this->assertSame('Žluťoučký', $this->read(mb_convert_encoding('<?xml version="1.0" encoding="ISO-8859-2"?><item xmlns="urn:x">Žluťoučký</item>', 'ISO-8859-2', 'UTF-8'))[0]->value());
    }

    #[DataProvider('refused')]
    public function test_what_is_refused(string $xml, string $key): void
    {
        $this->expectException(RunFailed::class);
        $this->expectExceptionMessageMatches('/^'.preg_replace('/\\\\\{\\\\\$\w+\\\\\}/', '.*', preg_quote(__($key), '/')).'$/s');
        $this->read($xml);
    }

    /** @return array<string, array{string, string}> */
    public static function refused(): array
    {
        $bomb = '<!DOCTYPE item [<!ENTITY a "aaaaaaaaaa"><!ENTITY b "&a;&a;&a;&a;">]><item xmlns="urn:x">&b;</item>';

        return [
            'entities' => [$bomb, 'manager.importExport.error.definitions'],
            'entities after a comment' => ["<?xml version=\"1.0\"?>\n<!-- <a> -->\n$bomb", 'manager.importExport.error.definitions'],
            'an external file' => ['<!DOCTYPE item [<!ENTITY a SYSTEM "file:///etc/passwd">]><item xmlns="urn:x">&a;</item>', 'manager.importExport.error.definitions'],
            'an encoding that hides them' => [mb_convert_encoding($bomb, 'UTF-16', 'UTF-8'), 'manager.importExport.error.noXml'],
            'another one' => ['<?xml version="1.0" encoding="UTF-7"?>'.mb_convert_encoding($bomb, 'UTF-7', 'UTF-8'), 'manager.importExport.error.noXml'],
            'one in which a comment ends earlier than it seems' => [
                '<?xml version="1.0" encoding="UTF-7"?><!-- +'.base64_encode(mb_convert_encoding('--><!DOCTYPE item [<!ENTITY a "aaaa">]> <!--  ', 'UTF-16BE', 'UTF-8')).'- --><item xmlns="urn:x">+ACY-a;</item>',
                'manager.importExport.error.noXml',
            ],
            'no XML' => ['%PDF-1.4', 'manager.importExport.error.noXml'],
            'nothing' => ['', 'manager.importExport.error.noXml'],
            'an unknown entity' => ['<item xmlns="urn:x">&nbsp;</item>', 'manager.importExport.error.notXml'],
            'a file that was cut' => ['<list xmlns="urn:x"><item>', 'manager.importExport.error.notXml'],
            'another format' => ['<rss version="2.0"/>', 'manager.importExport.error.otherFormat'],
            'the right name in another namespace' => ['<item xmlns="urn:y"/>', 'manager.importExport.error.otherFormat'],
            'nesting without end' => ['<item xmlns="urn:x">'.str_repeat('<a>', 100).str_repeat('</a>', 100).'</item>', 'manager.importExport.error.tooDeep'],
        ];
    }

    public function test_large_contents_do_not_need_memory(): void
    {
        $source = tmpfile();
        $hash = hash_init('sha256');
        for ($i = 0; $i < 40; $i++) {
            fwrite($source, $part = random_bytes(1_000_003));
            hash_update($hash, $part);
        }
        unset($part);
        rewind($source);
        memory_reset_peak_usage();
        $before = memory_get_peak_usage();

        $xml = XmlBuilder::toFile("$this->directory/large.xml");
        $xml->open('list', ['xmlns' => 'urn:x'])->open('item', ['id' => 7, 'none' => null])->open('embed', ['encoding' => 'base64'])->base64($source)->close()->close()->close()->finish();
        $read = $this->read(null, "$this->directory/large.xml");

        $this->assertSame(hash_final($hash), hash_file('sha256', $read[1]->child('embed')->file));
        $this->assertLessThan(4_000_000, memory_get_peak_usage() - $before);
        $read[1]->discard();
        $this->assertSame(["$this->directory/large.xml"], glob("$this->directory/*"));
    }

    public function test_contents_that_are_not_base64(): void
    {
        $contents = fn (string $text) => $this->read("<item xmlns=\"urn:x\"><embed>$text</embed></item>")[0]->child('embed')->file;

        $this->assertStringEqualsFile($contents(" aGVs\n bG8= "), 'hello');
        $this->assertStringEqualsFile($contents('aGVsbG8'), 'hello');
        $this->assertStringEqualsFile($contents(''), '');
        $this->assertNull($contents('no! never'));
        $this->assertNull($contents('aGVsbG8=aGVs'));
    }

    public function test_texts_that_cannot_be_in_xml_are_cleaned(): void
    {
        $path = "$this->directory/out.xml";
        XmlBuilder::toFile($path)->open('item', ['xmlns' => 'urn:x', 'a' => "\"<\x00>"])->leaf('title', "A \x0B<b>&\xFF")->required('empty', '')->leaf('none', null)->close()->finish();
        $item = $this->read(null, $path)[0];

        $this->assertSame('"<>', $item->attribute('a'));
        $this->assertSame('A <b>&?', $item->text('title'));
        $this->assertCount(2, $item->children);
    }

    public function test_a_note_that_other_programs_pass_over(): void
    {
        $path = "$this->directory/out.xml";
        XmlBuilder::toFile($path)->instruction('roles', '1=A ?> 2=B')->open('item', ['xmlns' => 'urn:x'])->close()->finish();
        $reader = $this->reader($path);

        $this->assertCount(1, iterator_to_array($reader->read()));
        $this->assertSame(['1=A  2=B', null], [$reader->instruction('roles'), $reader->instruction('more')]);
        $document = new DOMDocument;
        $document->load($path);
        $this->assertSame('item', $document->documentElement->localName);
    }

    public function test_languages_that_were_renamed(): void
    {
        file_put_contents($path = "$this->directory/in.xml", '<item xmlns="urn:x"><title locale="en_US">A</title><title locale="fr_FR">B</title><title locale="xx">C</title></item>');
        $titles = fn (array $inUse) => iterator_to_array($this->reader($path, Languages::renamed($inUse))->read(), false)[0]->localized('title', 'en');

        $this->assertSame(['en' => 'A', 'fr' => 'B', 'xx' => 'C'], $titles([]));
        $this->assertSame(['en' => 'A', 'fr_FR' => 'B', 'xx' => 'C'], $titles(['fr_FR', 'fr']));
    }

    public function test_a_full_disk_is_noticed(): void
    {
        stream_wrapper_register('full', FullDisk::class);

        try {
            $this->expectExceptionMessage('Is the disk full?');
            XmlBuilder::toFile('full://disk')->group('a', [], fn () => null)->group('b', ['c' => str_repeat('x', 5000)]);
        } finally {
            stream_wrapper_unregister('full');
        }
    }

    /** @return list<Element|Marker> */
    private function read(?string $xml, ?string $path = null): array
    {
        if ($path === null) {
            file_put_contents($path = "$this->directory/in.xml", $xml);
        }

        return iterator_to_array($this->reader($path)->read(), false);
    }

    /** @param array<string, string> $languages */
    private function reader(string $path, array $languages = []): RecordReader
    {
        return new RecordReader($path, 'urn:x', ['list', 'item'], ['list', 'group'], $this->directory, languages: $languages);
    }
}

final class FullDisk
{
    public mixed $context;

    public function stream_open(): bool
    {
        return true;
    }

    public function stream_write(string $data): int
    {
        return 0;
    }

    public function stream_flush(): bool
    {
        return true;
    }

    public function stream_close(): void {}
}
