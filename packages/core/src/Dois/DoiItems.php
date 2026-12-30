<?php

namespace Pkp\Core\Dois;

use Pkp\Core\Models\Model;

/** What an application gives DOIs to. */
interface DoiItems
{
    /**
     * In the order in which people see them.
     *
     * @return array<string, string|null> name, as in the settings `enabled_doi_types` and `doi_{name}_suffix_pattern` and in the API => the
     *                                    relation that leads there from a submission, such as `publications.galleys`. Null for what belongs to none, which needs a column `published`
     */
    public function types(): array;

    /**
     * Everything that a version of a work consists of and that can have a DOI, itself too. What belongs to no work is alone in its list.
     *
     * @param  Model  $subject  a Publication, or something of a type without a relation
     * @return list<DoiEntry>
     */
    public function of(Model $subject): array;
}
