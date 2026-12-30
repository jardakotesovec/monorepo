<?php

namespace NativeXml\Ops\Import;

use NativeXml\Import\ImportFile as SharedImport;
use NativeXml\Ops\PreprintFormat;
use Pkp\Core\ImportExport\Run;
use Pkp\Core\ImportExport\Xml\Marker;

/** Reads preprints. */
final class ImportFile extends SharedImport
{
    public function __construct(private readonly Preprints $preprints) {}

    public function run(Run $run): void
    {
        $session = $this->open($run, ['preprints', 'preprint'], ['preprints'], PreprintFormat::ELEMENTS);

        foreach ($this->parts($session) as $part) {
            if ($part instanceof Marker) {
                continue;
            }

            if ($part->name === 'preprint') {
                $this->attempt($session, fn () => $this->preprints->take($part, $session));
                $part->discard();
            } else {
                $this->skip($part, $session);
            }
        }
    }
}
