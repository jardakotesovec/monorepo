<?php

namespace Pkp\Core\Http\Requests;

use BackedEnum;
use Closure;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\Validator;
use Pkp\Core\Fields\Field;
use Pkp\Core\Fields\FieldRegistry;
use Pkp\Core\Files\Uploads;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\TemporaryFile;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Support\CurrentContext;

/**
 * Base of all API requests with a body.
 *
 * PATCH has the meaning of a JSON merge patch (RFC 7396): what is not sent
 * stays as it is, null empties a property, and in a localized property only the
 * given languages change. A property that does not exist is an error, so that a
 * typing mistake does not go unnoticed.
 *
 * Authorization is declared on the route. Override authorize() only for rules
 * that depend on the body.
 */
#[FailOnUnknownFields]
abstract class ApiRequest extends FormRequest
{
    /** Attributes that have another name in the model, by property: ['dueDate' => 'date_due']. */
    protected const array ATTRIBUTES = [];

    /**
     * The validated input by attribute name, ready for Model::fill() or patch().
     *
     * @return array<string, mixed>
     */
    public function changes(): array
    {
        return collect($this->validated())->mapWithKeys(fn ($value, $key) => [static::ATTRIBUTES[$key] ?? Str::snake($key) => $value])->all();
    }

    /**
     * The upload named in `uploadId`. Validate it with uploadRules().
     *
     * Only the user who sent a file can use it.
     */
    public function upload(): ?TemporaryFile
    {
        $id = filter_var($this->input('uploadId'), FILTER_VALIDATE_INT);

        return $id === false ? null : once(fn () => app(Uploads::class)->find($id, $this->user()));
    }

    /** In an address, true and false are words: `?isRead=true`. The rule `boolean` knows only 1 and 0 there. */
    protected function createDefaultValidator(Factory $factory): Validator
    {
        /** @var Validator $validator */
        $validator = parent::createDefaultValidator($factory);

        if (! $this->isMethodSafe()) {
            return $validator;
        }

        $words = collect($validator->getData())->filter(
            fn (mixed $value, string $name) => in_array($value, ['true', 'false'], true) && $validator->hasRule($name, 'Boolean'),
        );

        return $validator->setData([...$validator->getData(), ...$words->map(fn (string $word) => $word === 'true')]);
    }

    /** @return list<mixed> */
    protected function uploadRules(string $presence = 'required'): array
    {
        return [$presence, 'integer', function (string $attribute, mixed $value, Closure $fail) {
            if ($this->upload() === null) {
                $fail('validation.exists')->translate();
            }
        }];
    }

    /**
     * Rule for a property that is an enum. The API uses the names of the cases,
     * as Resource::enum() writes them.
     *
     * @param  class-string<BackedEnum>|list<BackedEnum>  $cases  the enum, or those of its cases that are allowed
     */
    public function enumRule(string|array $cases): In
    {
        return Rule::in(array_map(fn (BackedEnum $case) => Str::camel($case->name), is_string($cases) ? $cases::cases() : $cases));
    }

    /**
     * The case of an enum for a name in the API, null if there is none.
     *
     * @template T of BackedEnum
     *
     * @param  class-string<T>  $enum
     * @return T|null
     */
    public function enumCase(string $enum, mixed $name): ?BackedEnum
    {
        return array_find($enum::cases(), fn (BackedEnum $case) => Str::camel($case->name) === $name);
    }

    /**
     * Rules for the settings fields of a model, including those of plugins.
     *
     * @param  class-string<Model>  $model
     * @param  list<string>|null  $locales  accepted languages with the main one first, by default the form languages of the context
     * @param  list<string>|(Closure(Field): bool)|null  $only  field names, then plugin fields are always included, or a condition
     * @param  bool|null  $creating  required fields have to be sent; by default in a POST
     * @return array<string, list<mixed>>
     */
    protected function fieldRules(string $model, ?array $locales = null, array|Closure|null $only = null, ?bool $creating = null): array
    {
        $creating ??= $this->isMethod('POST');
        $locales ??= app(CurrentContext::class)->get()?->formLocales() ?? Site::current()->locales();

        return collect(app(FieldRegistry::class)->for($model))
            ->reject(fn (Field $field) => $field->hidden || $field->readOnly)
            ->reject(fn (Field $field) => $field->plugin && ! app(PluginManager::class)->isActive($field->plugin))
            ->filter(fn (Field $field) => match (true) {
                $only instanceof Closure => $only($field),
                default => $only === null || $field->plugin !== null || in_array($field->name, $only, true),
            })
            ->flatMap(fn (Field $field) => $field->validationRules($locales, $creating))
            ->all();
    }
}
