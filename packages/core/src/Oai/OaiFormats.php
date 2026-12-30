<?php

namespace Pkp\Core\Oai;

use Pkp\Core\Extensions\Contracts\OaiFormat;
use Pkp\Core\Extensions\Extensions;

final readonly class OaiFormats
{
    public function __construct(private Extensions $extensions) {}

    /** @return list<OaiFormat> */
    public function all(): array
    {
        return $this->extensions->all(OaiFormat::class);
    }

    public function get(string $prefix): OaiFormat
    {
        return array_find($this->all(), fn (OaiFormat $format) => $format->prefix() === $prefix) ?? throw OaiException::unknownFormat();
    }
}
