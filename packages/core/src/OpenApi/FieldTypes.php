<?php

namespace Pkp\Core\OpenApi;

use BackedEnum;
use Dedoc\Scramble\Support\PhpDoc;
use Dedoc\Scramble\Support\Type\ArrayItemType_;
use Dedoc\Scramble\Support\Type\ArrayType;
use Dedoc\Scramble\Support\Type\BooleanType;
use Dedoc\Scramble\Support\Type\FloatType;
use Dedoc\Scramble\Support\Type\IntegerType;
use Dedoc\Scramble\Support\Type\KeyedArrayType;
use Dedoc\Scramble\Support\Type\Literal\LiteralStringType;
use Dedoc\Scramble\Support\Type\MixedType;
use Dedoc\Scramble\Support\Type\NullType;
use Dedoc\Scramble\Support\Type\StringType;
use Dedoc\Scramble\Support\Type\Type;
use Dedoc\Scramble\Support\Type\Union;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Pkp\Core\Fields\Field;
use Pkp\Core\Fields\FieldRegistry;
use Pkp\Core\Fields\FieldType;

/** The settings fields of a model as types of the OpenAPI document. */
final class FieldTypes
{
    public function __construct(private readonly FieldRegistry $registry) {}

    /**
     * What Resource::fields() returns.
     *
     * @param  list<string>|null  $only  names of core fields, null for a choice that is made while the answer is written
     */
    public function of(string $model, ?array $only, bool $mayBeMissing): KeyedArrayType
    {
        $items = [];

        foreach ($this->registry->for($model) as $name => $field) {
            if ($field->hidden || ($only !== null && $field->plugin === null && ! in_array($name, $only, true))) {
                continue;
            }

            $items[] = $item = new ArrayItemType_(
                $field->jsonName(),
                $this->type($field),
                isOptional: $mayBeMissing || $field->plugin !== null || $field->visibleTo !== null,
            );

            if ($text = $this->describe($field)) {
                $item->setAttribute('docNode', PhpDoc::addSummaryAttributes(PhpDoc::parse('/** '.str_replace('*/', '', $text).' */')));
            }
        }

        return new KeyedArrayType($items, isList: false);
    }

    /** @param class-string<BackedEnum> $enum */
    public function enum(string $enum): Type
    {
        return Union::wrap(array_map(fn (BackedEnum $case) => new LiteralStringType(Str::camel($case->name)), $enum::cases()));
    }

    private function describe(Field $field): string
    {
        return implode(' ', array_filter([
            $field->description,
            $field->plugin ? "Only if the plugin `{$field->plugin}` is active." : null,
        ]));
    }

    public function type(Field $field): Type
    {
        $value = match ($field->type) {
            FieldType::String => $this->text($field),
            FieldType::Html, FieldType::InlineHtml, FieldType::Date, FieldType::DateTime => new StringType,
            FieldType::Integer => new IntegerType,
            FieldType::Number => new FloatType,
            FieldType::Boolean => new BooleanType,
            FieldType::Enum => $this->enum($field->enum),
            FieldType::List => new ArrayType($this->item($field)),
            FieldType::Object => new ArrayType(new MixedType, new StringType),
        };

        return match (true) {
            $field->localized => new ArrayType($value, new StringType),
            $field->type === FieldType::List, $field->default !== null => $value,
            default => Union::wrap([$value, new NullType]),
        };
    }

    /** What is in a list, as the rules for its items say it. */
    private function item(Field $field): Type
    {
        return match (true) {
            $field->itemRules === [], $field->options !== [] => $this->text($field),
            array_is_list($field->itemRules) => $this->ruled($field->itemRules),
            default => new KeyedArrayType(Arr::map($field->itemRules, fn (array $rules, string $name) => new ArrayItemType_(
                $name,
                in_array('nullable', $rules, true) ? Union::wrap([$this->ruled($rules), new NullType]) : $this->ruled($rules),
                isOptional: ! in_array('required', $rules, true),
            )), isList: false),
        };
    }

    /** @param list<mixed> $rules */
    private function ruled(array $rules): Type
    {
        $choice = array_find($rules, fn (mixed $rule) => is_string($rule) && str_starts_with($rule, 'in:'));

        return match (true) {
            in_array('integer', $rules, true) => new IntegerType,
            $choice !== null => Union::wrap(array_map(fn (string $value) => new LiteralStringType($value), explode(',', substr($choice, 3)))),
            default => new StringType,
        };
    }

    private function text(Field $field): Type
    {
        return $field->options === [] || $field->open
            ? new StringType
            : Union::wrap(array_map(fn (int|string $value) => new LiteralStringType((string) $value), array_keys($field->options)));
    }
}
