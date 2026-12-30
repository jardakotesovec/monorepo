<?php

namespace Pkp\Core\ImportExport;

/** Something that a list of choices can be narrowed by. The API gives it as it is. */
final readonly class ChoiceFilter
{
    /**
     * @param  string  $name  of the parameter that ListToolChoicesRequest takes
     * @param  string  $allLabel  for the choice that narrows nothing
     * @param  list<array{value: int|string, label: string}>  $options
     * @param  bool  $isList  whether the parameter takes several values
     */
    public function __construct(
        public string $name,
        public string $label,
        public string $allLabel,
        public array $options,
        public bool $isList = true,
    ) {}
}
