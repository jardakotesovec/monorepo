<?php

namespace App\Http\Resources\Statistics;

use App\Extensions\Contracts\Report;
use App\Fields\Field;
use App\Fields\FieldDescription;
use App\Http\Resources\Resource;
use Illuminate\Http\Request;

/** A report with the form for its options and the address of its file. */
final class ReportResource extends Resource
{
    /** @var Report */
    public $resource;

    public function toArray(Request $request): array
    {
        $journal = $request->route('journal');
        $fields = array_column($this->resource->options($journal, $request->user()), null, 'name');

        return [
            'name' => $this->resource->name(),
            'title' => $this->resource->title(),
            'description' => $this->resource->description(),
            'options' => array_values(array_map(fn (Field $field) => FieldDescription::of($field, $fields), $fields)),
            'values' => (object) collect($fields)->mapWithKeys(fn (Field $field) => [$field->jsonName() => $field->toJson($field->default)])->all(),
            'url' => route('api.journals.statistics.reports.show', [$journal, $this->resource->name()]),
        ];
    }
}
