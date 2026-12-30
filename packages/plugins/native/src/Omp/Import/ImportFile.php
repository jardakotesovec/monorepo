<?php

namespace NativeXml\Omp\Import;

use NativeXml\Import\ImportFile as SharedImport;
use NativeXml\Omp\MonographFormat;
use Pkp\Core\ImportExport\Run;
use Pkp\Core\ImportExport\Xml\Marker;

/** Reads books. */
final class ImportFile extends SharedImport
{
    public function __construct(private readonly Monographs $monographs) {}

    public function run(Run $run): void
    {
        $session = $this->open($run, ['monographs', 'monograph'], ['monographs'], MonographFormat::ELEMENTS);

        foreach ($this->parts($session) as $part) {
            if ($part instanceof Marker) {
                continue;
            }

            if ($part->name === 'monograph') {
                $this->attempt($session, fn () => $this->monographs->take($part, $session));
                $part->discard();
            } else {
                $this->skip($part, $session);
            }
        }
    }
}
