<?php

namespace NativeXml\Omp\Export;

use App\Onix\PublisherDetails;
use NativeXml\Export\ExportSubmissions;
use Pkp\Core\Models\Context as Press;

/** Each publication format has its description in ONIX in the file, which names the publisher. */
final class ExportMonographs extends ExportSubmissions
{
    public function __construct(MonographWriter $works)
    {
        parent::__construct('monographs', $works);
    }

    public function notice(Press $press): ?string
    {
        return PublisherDetails::reminder($press, 'plugins.importexport.native.onix30.pressMissingFields');
    }
}
