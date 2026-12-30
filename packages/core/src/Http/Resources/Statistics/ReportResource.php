<?php

namespace Pkp\Core\Http\Resources\Statistics;

use Illuminate\Http\Request;
use Pkp\Core\Extensions\Contracts\Report;
use Pkp\Core\Fields\Field;
use Pkp\Core\Fields\FieldDescription;
use Pkp\Core\Http\Resources\Resource;

/** A report with the form for its options and the address of its file. */
final class ReportResource extends Resource
{
    /** @var Report */
    public $resource;

    public function toArray(Request $request): array
    {
        $context = $request->route('context');
        $fields = array_column($this->resource->options($context, $request->user()), null, 'name');

        return [
            'name' => $this->resource->name(),
            'title' => $this->resource->title(),
            'description' => $this->resource->description(),
            'options' => array_values(array_map(fn (Field $field) => FieldDescription::of($field, $fields), $fields)),
            'values' => (object) collect($fields)->mapWithKeys(fn (Field $field) => [$field->jsonName() => $field->toJson($field->default)])->all(),
            'url' => route('api.contexts.statistics.reports.show', [$context, $this->resource->name()]),
        ];
    }
}
