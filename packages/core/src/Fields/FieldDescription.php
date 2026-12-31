<?php

namespace Pkp\Core\Fields;

use BackedEnum;
use Illuminate\Support\Str;

/** All that a form in the browser needs to ask for a field. */
final class FieldDescription
{
    /**
     * @param  array<string, Field>  $fields  all of the form, by name
     * @return array<string, mixed>
     */
    public static function of(Field $field, array $fields): array
    {
        return [
            'name' => $field->jsonName(),
            'label' => __($field->label ?? Str::ucfirst(Str::lower(Str::headline($field->name)))),
            'heading' => $field->heading === null ? null : __($field->heading),
            'description' => $field->description === null ? null : __($field->description),
            'type' => Str::camel($field->type->name),
            'isLocalized' => $field->localized,
            'isRequired' => $field->isRequired(),
            // Then it always has a value.
            'hasDefault' => $field->default !== null,
            'isReadOnly' => $field->readOnly,
            'isSecret' => $field->hidden,
            'options' => self::options($field),
            'isOpen' => $field->open,
            'isOrdered' => $field->ordered,
            'input' => $field->input,
            'onlyIf' => $field->condition === null ? null : [
                'name' => $fields[$field->condition['field']]->jsonName(),
                'value' => $field->condition['value'],
            ],
        ];
    }

    /** @return list<array{value: int|string, label: string}> */
    private static function options(Field $field): array
    {
        $options = $field->options;

        if ($options === [] && $field->type === FieldType::Enum) {
            $options = collect($field->enum::cases())
                ->mapWithKeys(fn (BackedEnum $case) => [Str::camel($case->name) => Str::headline($case->name)])
                ->all();
        }

        return array_map(
            // The keys of an array are numbers if they look like one.
            fn (int|string $value, string $label) => ['value' => $field->type === FieldType::Integer ? $value : (string) $value, 'label' => __($label)],
            array_keys($options),
            $options,
        );
    }
}
