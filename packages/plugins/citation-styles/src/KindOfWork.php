<?php

namespace CitationStyles;

use DateTimeInterface;
use Illuminate\Http\Request;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Publication;
use Pkp\Core\Queries\WorkPage;

/**
 * What a work is cited as, in the words of each format. This is added to what CitationData has of every work, and takes its
 * place where both say something. What is empty is left out.
 */
abstract class KindOfWork
{
    /** The work, unless the address of the citation names a part of it. */
    public function cited(WorkPage $work, Request $request): Cited
    {
        return Cited::work($work, $this);
    }

    /** The day of a version that has none itself, e.g. since it waits for others. */
    public function dateOf(Publication $version): ?DateTimeInterface
    {
        return null;
    }

    /** Where its publisher is, if the context itself says so. Otherwise it is a setting of the plugin. */
    public function placeOf(Context $context): ?string
    {
        return null;
    }

    /**
     * @see https://docs.citationstyles.org/en/stable/specification.html#appendix-iv-variables
     *
     * @return array<string, mixed> with its `type`
     */
    abstract public function csl(CitationData $data): array;

    /**
     * @see https://en.wikipedia.org/wiki/RIS_(file_format)
     *
     * @return array<string, mixed> by tag, with its `TY`. A tag can have several values and names
     */
    abstract public function ris(CitationData $data): array;

    /** @return array{string, array<string, mixed>} the type and the fields */
    abstract public function bibtex(CitationData $data): array;
}
