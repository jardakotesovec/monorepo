<?php

namespace Pkp\Core\Dois;

use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Publication;

/** Something that has a DOI or can get one. */
final readonly class DoiEntry
{
    /**
     * @param  string  $type  as in DoiItems::types()
     * @param  string  $label  for people, e.g. "PDF"
     * @param  Publication|null  $version  that it belongs to, or that a review is about. Null if there is none, or not any more
     * @param  bool  $isPublished  only what is public can be registered
     * @param  string|null  $sameAs  every version has copies of what it consists of, and those with the same text can share a DOI. Null for what is not copied
     */
    public function __construct(
        public string $type,
        public Model $item,
        public string $label,
        public ?Publication $version,
        public bool $isPublished,
        public ?string $sameAs = null,
    ) {}

    public function doi(): ?Doi
    {
        return $this->item->getRelationValue('doi');
    }
}
