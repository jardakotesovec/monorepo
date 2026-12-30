<?php

/*
| What readers and harvesters get from an installation, one line for each thing, to compare two of them:
|
|   php pages.php {address of the journal, press or server}
|
| All records of OAI, what the page of each work says to search engines, and the files that it offers.
*/

[, $address] = $argv;

// Addresses of version 3 can have index.php and the language in them, and each installation has its own port. 3.3 wrote
// "&gt;" twice as a code.
$plain = fn (string $text): string => preg_replace(['#http://(127\.0\.0\.1|localhost)(:\d+)?(/index\.php)?/#', '#(?<=^/|\s/)([^/\s]+)/[a-z]{2}(_[A-Z]{2})?(?=/)#'], ['/', '$1'], trim(preg_replace('/\s+/', ' ', html_entity_decode($text))));
$get = function (string $url): string {
    $text = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 120, 'ignore_errors' => true]]));

    return $text === false || preg_match('# (4|5)\d\d #', implode("\n", array_filter($http_response_header, fn (string $line) => str_starts_with($line, 'HTTP/')))) ? '' : $text;
};
$lines = [];

$records = new DOMDocument;
$records->loadXML($get("$address/oai?verb=ListRecords&metadataPrefix=oai_dc"));
$works = [];

foreach ($records->getElementsByTagName('record') as $record) {
    $values = [];

    foreach ($record->getElementsByTagNameNS('http://purl.org/dc/elements/1.1/', '*') as $element) {
        $values[] = "$element->localName: ".$plain($element->textContent);

        if ($element->localName === 'identifier' && str_starts_with($element->textContent, 'http://127.0.0.1')) {
            $works[$element->textContent] = $plain($element->textContent);
        }
    }

    // Without the name of the archive, such as "article/17".
    $name = preg_replace('/.*:/', '', $record->getElementsByTagName('identifier')->item(0)->textContent);
    array_push($lines, ...array_map(fn (string $value) => "oai $name $value", $values));
}

foreach ($works as $url => $work) {
    $page = new DOMDocument;
    @$page->loadHTML('<?xml encoding="utf-8"?>'.($get($url) ?: '<title>There is no such page</title>'));
    $lines[] = "page $work title: ".$plain((string) $page->getElementsByTagName('title')->item(0)?->textContent);

    foreach ($page->getElementsByTagName('meta') as $meta) {
        if (str_starts_with($meta->getAttribute('name'), 'citation_')) {
            $lines[] = "page $work {$meta->getAttribute('name')}: ".$plain($meta->getAttribute('content'));
        }

        if ($meta->getAttribute('name') === 'citation_pdf_url') {
            $lines[] = "file $work ".sha1($get($meta->getAttribute('content')));
        }
    }
}

sort($lines);
echo implode("\n", $lines), "\n";
