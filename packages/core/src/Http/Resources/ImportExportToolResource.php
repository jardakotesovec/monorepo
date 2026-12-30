<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Extensions\Contracts\ImportExportTool;
use Pkp\Core\Fields\Field;
use Pkp\Core\Fields\FieldDescription;
use Pkp\Core\ImportExport\Export;
use Pkp\Core\ImportExport\Import;
use Pkp\Core\ImportExport\Operation;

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
        $fields = array_column($operation->options($request->route('context'), $request->user()), null, 'name');

        return [
            'name' => $operation->name(),
            'type' => $operation instanceof Import ? 'import' : 'export',
            'title' => $operation->title(),
            'description' => $operation->description(),
            /** @var string|null */
            'notice' => $operation->notice($request->route('context')),
            'accepts' => $operation instanceof Import ? $operation->accepts() : null,
            'selects' => $operation instanceof Export ? $operation->selects()?->name() : null,
            'options' => array_values(array_map(fn (Field $field) => FieldDescription::of($field, $fields), $fields)),
            'values' => (object) collect($fields)->mapWithKeys(fn (Field $field) => [$field->jsonName() => $field->toJson($field->default)])->all(),
        ];
    }
}
