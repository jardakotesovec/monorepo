<?php

namespace App\Http\Resources;

use App\Extensions\Contracts\ImportExportTool;
use App\Fields\Field;
use App\Fields\FieldDescription;
use App\ImportExport\Export;
use App\ImportExport\Import;
use App\ImportExport\Operation;
use Illuminate\Http\Request;

/** A tool with all that its page needs. */
final class ImportExportToolResource extends Resource
{
    /** @var ImportExportTool */
    public $resource;

    public function toArray(Request $request): array
    {
        return [
            'name' => $this->resource->name(),
            'title' => $this->resource->title(),
            'description' => $this->resource->description(),
            'operations' => array_map(fn (Operation $operation) => $this->describe($operation, $request), $this->resource->operations()),
        ];
    }

    private function describe(Operation $operation, Request $request): array
    {
        $fields = array_column($operation->options($request->route('journal'), $request->user()), null, 'name');

        return [
            'name' => $operation->name(),
            'type' => $operation instanceof Import ? 'import' : 'export',
            'title' => $operation->title(),
            'description' => $operation->description(),
            'accepts' => $operation instanceof Import ? $operation->accepts() : null,
            'selects' => $operation instanceof Export ? $operation->selects()?->value : null,
            'options' => array_values(array_map(fn (Field $field) => FieldDescription::of($field, $fields), $fields)),
            'values' => (object) collect($fields)->mapWithKeys(fn (Field $field) => [$field->jsonName() => $field->toJson($field->default)])->all(),
        ];
    }
}
