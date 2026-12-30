<?php

namespace Pkp\Core\Extensions\Contracts;

use Pkp\Core\Oai\OaiRecord;
use Pkp\Core\Xml\XmlBuilder;

/** A format in which other systems can harvest works with OAI-PMH. */
interface OaiFormat
{
    /** The metadataPrefix, e.g. "oai_dc". */
    public function prefix(): string;

    /** Address of the XML schema. */
    public function schema(): string;

    public function namespace(): string;

    /** @return list<string> of the items of OaiSource that write() reads, so that a list loads them at once */
    public function relations(): array;

    /** False if there is nothing to write about this one, e.g. because it has no JATS file. Lists leave it out then. */
    public function supports(OaiRecord $record): bool;

    /** Write one element, that declares its namespace and names its schema. The language is the one of the work. Deleted records do not come here. */
    public function write(XmlBuilder $xml, OaiRecord $record): void;
}
