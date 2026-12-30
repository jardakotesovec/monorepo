<?php

namespace Pkp\Core\Http\Requests;

use Closure;
use Illuminate\Validation\Rule;
use Pkp\Core\Fields\Field;
use Pkp\Core\ImportExport\Export;
use Pkp\Core\ImportExport\Import;
use Pkp\Core\ImportExport\Operation;
use Pkp\Core\ImportExport\Tools;

/** What to do, with which file or which submissions, and how. */
final class StartToolRunRequest extends ApiRequest
{
    public function rules(): array
    {
        $operation = $this->operation();
        $selects = $operation instanceof Export ? $operation->selects() : null;

        return [
            // One of the operations that the tool has.
            'operation' => ['required', 'string', fn (string $attribute, mixed $value, Closure $fail) => $operation ? null : $fail('validation.in')->translate()],
            'uploadId' => $operation instanceof Import ? $this->uploadRules() : ['prohibited', 'integer'],
            'all' => [Rule::prohibitedIf($selects === null), 'boolean'],
            'ids' => [
                'bail', Rule::requiredIf($selects !== null && ! $this->boolean('all')), Rule::prohibitedIf($selects === null || $this->boolean('all')), 'array', 'list', 'min:1', 'max:5000',
                fn (string $attribute, mixed $value, Closure $fail) => is_array($value) && $this->areAllThere($value) ? null : $fail('validation.exists')->translate(),
            ],
            'ids.*' => ['integer', 'distinct'],
            'options' => ['array'],
            ...collect($this->options())
                ->flatMap(fn (Field $field) => $field->validationRules($this->route('context')->formLocales(), creating: true))
                ->mapWithKeys(fn (array $rules, string $key) => ["options.$key" => $rules]),
        ];
    }

    public function operation(): ?Operation
    {
        $name = $this->input('operation');

        return is_string($name) ? app(Tools::class)->operation($this->route('tool'), $name) : null;
    }

    /** @return list<int>|null */
    public function ids(): ?array
    {
        return $this->validated('ids');
    }

    /** @return array<string, mixed> by field name */
    public function chosenOptions(): array
    {
        $sent = $this->validated('options') ?? [];

        return collect($this->options())
            ->filter(fn (Field $field) => array_key_exists($field->jsonName(), $sent))
            ->mapWithKeys(fn (Field $field) => [$field->name => $sent[$field->jsonName()]])
            ->all();
    }

    /** @return list<Field> */
    private function options(): array
    {
        return $this->operation()?->options($this->route('context'), $this->user()) ?? [];
    }

    /** @param array<mixed> $ids */
    private function areAllThere(array $ids): bool
    {
        $ids = array_filter($ids, fn (mixed $id) => is_int($id) && $id > 0 && $id <= 0x7FFFFFFF);
        $operation = $this->operation();

        return $ids !== [] && $operation instanceof Export
            && $operation->selects()?->of($this->route('context'))->whereKey($ids)->reorder()->count() === count(array_unique($ids));
    }
}
