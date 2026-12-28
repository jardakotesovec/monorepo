<?php

namespace Tests\Feature\Business;

use App\Extensions\Contracts\OaiFormat;
use App\Models\Publication;
use App\Xml\XmlBuilder;

/** As a plugin would add it. Has nothing for articles that are called "No". */
final class TitleFormat implements OaiFormat
{
    public function prefix(): string
    {
        return 'title';
    }

    public function schema(): string
    {
        return 'https://example.org/title.xsd';
    }

    public function namespace(): string
    {
        return 'https://example.org/title';
    }

    public function relations(): array
    {
        return [];
    }

    public function supports(Publication $article): bool
    {
        return $article->title->in('en') !== 'No';
    }

    public function write(XmlBuilder $xml, Publication $article): void
    {
        $xml->leaf('title', $article->title->in('en'), ['xmlns' => $this->namespace()]);
    }
}
