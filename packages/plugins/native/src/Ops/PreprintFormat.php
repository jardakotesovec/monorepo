<?php

namespace NativeXml\Ops;

use NativeXml\Format;

/** What only the files of preprint servers have. */
final class PreprintFormat
{
    /** What can be in an element, as in Format. */
    public const array ELEMENTS = [
        ...Format::ELEMENTS,
        'preprint' => Format::WORK,
        'preprint_galley' => Format::REPRESENTATION,
        'publication' => [...Format::ELEMENTS['publication'], 'pages', 'preprint_galley'],
    ];
}
