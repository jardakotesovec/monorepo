<?php

namespace Pkp\Core\Reports;

use LogicException;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;

/** Who wants a report of which context, and what they chose. */
final readonly class ReportRequest
{
    /** @var array<string, mixed> */
    private array $options;

    /**
     * @param  list<Field>  $fields  the options of the report
     * @param  array<string, mixed>  $chosen  by field name, as it was sent
     */
    public function __construct(public Context $context, public User $user, array $fields = [], array $chosen = [])
    {
        $this->options = collect($fields)
            ->mapWithKeys(fn (Field $field) => [$field->name => $field->fromStorage($field->toStorage($chosen[$field->name] ?? $field->default))])
            ->all();
    }

    /** The choice, or the default of the field, with the type of the field: a date is a date, a list is a list. */
    public function option(string $name): mixed
    {
        return array_key_exists($name, $this->options) ? $this->options[$name] : throw new LogicException("There is no option [$name].");
    }
}
