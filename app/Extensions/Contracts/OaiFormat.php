<?php

namespace App\Extensions\Contracts;

use App\Models\Publication;
use App\Xml\XmlBuilder;

/** A format in which other systems can harvest the articles with OAI-PMH. */
interface OaiFormat
{
    /** The metadataPrefix, e.g. "oai_dc". */
    public function prefix(): string;

    /** Address of the XML schema. */
    public function schema(): string;

    public function namespace(): string;

    /** @return list<string> of the publication that write() reads, so that a list loads them at once */
    public function relations(): array;

    /** False if there is nothing to write about this article, e.g. because it has no JATS file. Lists leave it out then. */
    public function supports(Publication $article): bool;

    /** Write one element, that declares its namespace and names its schema. The language is the one of the article. */
    public function write(XmlBuilder $xml, Publication $article): void;
}
