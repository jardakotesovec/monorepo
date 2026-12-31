<?php

namespace Pkp\Core\Fields;

use BackedEnum;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use DateTimeInterface;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Pkp\Core\Casts\WebAddress;
use Pkp\Core\Support\Html;

/**
 * One typed property of a model that lives in the model's settings table.
 *
 * The definition is the single source for how the property is stored, cast,
 * validated, exposed in the API and documented. Core and plugins define fields
 * in exactly the same way.
 *
 * Names are snake_case in PHP. In storage and in JSON they are camelCase.
 */
final class Field
{
    public private(set) string $storageName;

    public private(set) bool $localized = false;

    public private(set) bool $encrypted = false;

    /** Never leaves the server. */
    public private(set) bool $hidden = false;

    /** Shown in the API, but not accepted as input. */
    public private(set) bool $readOnly = false;

    /** Kept as written. Only for content that managers of the context put on their own pages. */
    public private(set) bool $trusted = false;

    /** Ability the user needs on the model to see the field in the API. */
    public private(set) ?string $visibleTo = null;

    /** Name of the plugin that added the field. Null for fields of the application. */
    public private(set) ?string $plugin = null;

    public private(set) mixed $default = null;

    public private(set) ?string $description = null;

    public private(set) ?string $heading = null;

    /** Key of a message, for forms that are made from the fields. */
    public private(set) ?string $label = null;

    /** @var array<array-key, string> the values to choose from, with the keys of their messages */
    public private(set) array $options = [];

    /** Other values than the options are accepted too. */
    public private(set) bool $open = false;

    /** The order of a list has a meaning. */
    public private(set) bool $ordered = false;

    /** How a form asks for a text: "line", "multiline" or "color". */
    public private(set) string $input = 'line';

    public private(set) bool $webAddress = false;

    /** @var array{field: string, value: mixed}|null the form asks for it only while another field has this value */
    public private(set) ?array $condition = null;

    /** Null for the settings table of the model. */
    public private(set) ?FieldStore $store = null;

    /** @var list<mixed> */
    private array $rules = [];

    /** @var array<array-key, mixed> */
    public private(set) array $itemRules = [];

    /** @param class-string<BackedEnum>|null $enum */
    private function __construct(
        public readonly string $name,
        public readonly FieldType $type,
        public readonly ?string $enum = null,
    ) {
        $this->storageName = Str::camel($name);
    }

    public static function string(string $name): self
    {
        return new self($name, FieldType::String);
    }

    /** Rich text. Reduced to the allowed HTML when it is written. */
    public static function html(string $name): self
    {
        return new self($name, FieldType::Html);
    }

    /** One line that may have simple formatting, e.g. a title with a species in italics. */
    public static function inlineHtml(string $name): self
    {
        return new self($name, FieldType::InlineHtml);
    }

    public static function integer(string $name): self
    {
        return new self($name, FieldType::Integer);
    }

    public static function number(string $name): self
    {
        return new self($name, FieldType::Number);
    }

    public static function boolean(string $name): self
    {
        return new self($name, FieldType::Boolean);
    }

    public static function date(string $name): self
    {
        return new self($name, FieldType::Date);
    }

    public static function dateTime(string $name): self
    {
        return new self($name, FieldType::DateTime);
    }

    /** @param array<array-key, mixed> $itemRules validation rules for every item, or if the items are objects, for each of their properties by name */
    public static function list(string $name, array $itemRules = []): self
    {
        $field = new self($name, FieldType::List);
        $field->itemRules = $itemRules;

        return $field;
    }

    public static function object(string $name): self
    {
        return new self($name, FieldType::Object);
    }

    /** @param class-string<BackedEnum> $enum */
    public static function enum(string $name, string $enum): self
    {
        return new self($name, FieldType::Enum, $enum);
    }

    /** The value differs per language and is a map of locale to value. */
    public function localized(): self
    {
        $this->localized = true;

        return $this;
    }

    /** Use only when the stored setting name is not the camelCase field name. */
    public function storedAs(string $settingName): self
    {
        $this->storageName = $settingName;

        return $this;
    }

    public function encrypted(): self
    {
        $this->encrypted = true;

        return $this;
    }

    public function hidden(): self
    {
        $this->hidden = true;

        return $this;
    }

    public function trusted(): self
    {
        $this->trusted = true;

        return $this;
    }

    public function readOnly(): self
    {
        $this->readOnly = true;

        return $this;
    }

    public function visibleTo(string|BackedEnum $ability): self
    {
        $this->visibleTo = $ability instanceof BackedEnum ? $ability->value : $ability;

        return $this;
    }

    /** Set by Plugin::addFields(). */
    public function ownedBy(string $plugin): self
    {
        $this->plugin = $plugin;

        return $this;
    }

    /** For a field that has tables of its own. */
    public function storedIn(FieldStore $store): self
    {
        $this->store = $store;

        return $this;
    }

    /** Returned when nothing is stored. For a localized field of a plugin or theme it is the key of a message. */
    public function default(mixed $value): self
    {
        $this->default = $value;

        return $this;
    }

    public function description(string $text): self
    {
        $this->description = $text;

        return $this;
    }

    /** Above a box to tick, whose label stands beside it. */
    public function heading(string $key): self
    {
        $this->heading = $key;

        return $this;
    }

    public function label(string $key): self
    {
        $this->label = $key;

        return $this;
    }

    /**
     * Accept only these values. In a list it goes for every item.
     *
     * @param  array<array-key, string>  $options  keys of messages by value
     */
    public function options(array $options): self
    {
        $this->options = $options;

        return $this;
    }

    /**
     * Keep values that are not among the options, e.g. the name of a block
     * whose plugin is switched off at present.
     */
    public function open(): self
    {
        $this->open = true;

        return $this;
    }

    public function ordered(): self
    {
        $this->ordered = true;

        return $this;
    }

    /** For longer texts. */
    public function multiline(): self
    {
        $this->input = 'multiline';

        return $this;
    }

    /** As in CSS, with six digits: "#F4F1EA". */
    public function color(): self
    {
        $this->input = 'color';
        $this->rules[] = 'regex:/^#[0-9a-fA-F]{6}$/D';

        return $this;
    }

    /** A page makes a link of it, see WebAddress. */
    public function webAddress(): self
    {
        $this->webAddress = true;
        $this->rules[] = 'url:http,https';

        return $this;
    }

    /** Ask for it only while another field of the form has this value. */
    public function onlyIf(string $field, mixed $value): self
    {
        $this->condition = ['field' => $field, 'value' => $value];

        return $this;
    }

    /** Validation rules added to those that follow from the type. */
    public function rules(mixed ...$rules): self
    {
        array_push($this->rules, ...array_values($rules));

        return $this;
    }

    public function isRequired(): bool
    {
        return in_array('required', $this->rules, true);
    }

    public function jsonName(): string
    {
        return Str::camel($this->name);
    }

    /**
     * Laravel validation rules, keyed by JSON name.
     *
     * A required field has to be sent when the model is created, and cannot be
     * emptied later. In a localized field this goes for the main language only.
     *
     * @param  list<string>  $locales  the languages accepted for localized fields, the main one first
     * @return array<string, list<mixed>>
     */
    public function validationRules(array $locales, bool $creating = false): array
    {
        $key = $this->jsonName();
        $required = $this->isRequired();
        $presence = $creating && $required ? ['required'] : ['sometimes', ...($required ? ['filled'] : ['nullable'])];

        if (! $this->localized) {
            return array_filter([
                $key => [...$presence, ...$this->valueRules()],
                ...$this->rulesForItems("$key.*"),
            ]);
        }

        return array_filter([
            $key => [...$presence, Rule::array($locales)],
            "$key.*" => ['nullable', ...$this->valueRules()],
            "$key.$locales[0]" => $required ? [$creating ? 'required' : 'filled', ...$this->valueRules()] : [],
            ...$this->rulesForItems("$key.*.*"),
        ]);
    }

    /** @return array<string, list<mixed>> */
    private function rulesForItems(string $key): array
    {
        if ($this->type === FieldType::List && ($this->options !== [] || $this->open)) {
            return [$key => [...$this->itemRules, $this->optionRule()]];
        }

        return array_is_list($this->itemRules)
            ? [$key => $this->itemRules]
            : [$key => ['array'], ...Arr::prependKeysWith($this->itemRules, "$key.")];
    }

    /** @return list<mixed> */
    private function valueRules(): array
    {
        $type = match ($this->type) {
            FieldType::String, FieldType::Html, FieldType::InlineHtml => ['string'],
            FieldType::Integer => ['integer'],
            FieldType::Number => ['numeric'],
            FieldType::Boolean => ['boolean'],
            FieldType::Date => ['date_format:Y-m-d'],
            FieldType::DateTime => ['date'],
            FieldType::List => ['array', 'list'],
            FieldType::Object => ['array'],
            FieldType::Enum => [Rule::in(array_map(self::enumName(...), $this->enum::cases()))],
        };

        if ($this->options !== [] && $this->type !== FieldType::List) {
            $type[] = $this->optionRule();
        }

        return [...$type, ...array_values(array_diff_key($this->rules, array_flip(array_keys($this->rules, 'required', true))))];
    }

    private function optionRule(): In|string
    {
        return $this->open ? 'max:255' : Rule::in(array_keys($this->options));
    }

    /** Turn a PHP value into the text kept in the settings table. */
    public function toStorage(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = match ($this->type) {
            FieldType::String => (string) $value,
            FieldType::Html => $this->trusted ? (string) $value : Html::clean((string) $value),
            FieldType::InlineHtml => Html::inline((string) $value),
            FieldType::Integer => (string) (int) $value,
            FieldType::Number => (string) (float) $value,
            FieldType::Boolean => filter_var($value, FILTER_VALIDATE_BOOL) ? '1' : '0',
            FieldType::Date => CarbonImmutable::parse($value)->format('Y-m-d'),
            FieldType::DateTime => CarbonImmutable::parse($value)->format('Y-m-d H:i:s'),
            FieldType::List => json_encode(array_values((array) $value), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            FieldType::Object => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            FieldType::Enum => (string) $this->enumValue($value),
        };

        return $this->encrypted && $text !== '' ? Crypt::encrypt($text) : $text;
    }

    /** Turn stored text back into a PHP value. */
    public function fromStorage(?string $text): mixed
    {
        if ($text === null) {
            return null;
        }

        if ($this->encrypted && $text !== '') {
            try {
                $text = Crypt::decrypt($text);
            } catch (DecryptException $exception) {
                // The key of the application was changed. Whoever opens the form can enter it again.
                report($exception);

                return null;
            }
        }

        if ($text === '' && ! in_array($this->type, [FieldType::String, FieldType::Html, FieldType::InlineHtml, FieldType::Boolean], true)) {
            return null;
        }

        return match ($this->type) {
            FieldType::String => $this->webAddress ? WebAddress::harmless($text) : $text,
            FieldType::Html, FieldType::InlineHtml => $text,
            // A number in words is none, so the default counts.
            FieldType::Integer => is_numeric($text) ? (int) $text : null,
            FieldType::Number => is_numeric($text) ? (float) $text : null,
            // The options of themes were stored as words in version 3.
            FieldType::Boolean => ! in_array($text, ['', '0', 'false'], true),
            FieldType::Date, FieldType::DateTime => self::dateFrom($text),
            FieldType::List => self::listFrom($text),
            FieldType::Object => json_decode($text, true),
            FieldType::Enum => $this->enum::tryFrom($this->enumKey($text)),
        };
    }

    /** Null for what is no day, such as "last year", which would be another one every day, or the 0000-00-00 of old databases in MySQL. */
    private static function dateFrom(string $text): ?CarbonImmutable
    {
        if (preg_match('/^\d{4}/', $text) !== 1) {
            return null;
        }

        try {
            $date = CarbonImmutable::parse($text);
        } catch (InvalidFormatException) {
            return null;
        }

        return $date->year > 0 ? $date : null;
    }

    /** @return list<mixed> */
    private static function listFrom(string $text): array
    {
        $list = json_decode($text, true);

        // The options of themes were encoded twice in version 3.
        return array_values((array) (is_string($list) ? json_decode($list, true) : $list));
    }

    /** Turn a PHP value into what the API returns. */
    public function toJson(mixed $value): mixed
    {
        return match (true) {
            $value instanceof DateTimeInterface && $this->type === FieldType::Date => $value->format('Y-m-d'),
            $value instanceof DateTimeInterface => $value->format(DATE_ATOM),
            $value instanceof BackedEnum => self::enumName($value),
            default => $value,
        };
    }

    /** The name of an enum case is its value in the API, as in Resource::enum(). */
    private static function enumName(BackedEnum $case): string
    {
        return Str::camel($case->name);
    }

    /** From a case, its name in the API or its stored value. */
    private function enumValue(mixed $value): int|string
    {
        $case = $value instanceof BackedEnum
            ? $value
            : array_find($this->enum::cases(), fn (BackedEnum $case) => self::enumName($case) === $value);

        return $case === null ? $value : $case->value;
    }

    private function enumKey(string $text): int|string
    {
        return new \ReflectionEnum($this->enum)->getBackingType()?->getName() === 'int' ? (int) $text : $text;
    }
}
