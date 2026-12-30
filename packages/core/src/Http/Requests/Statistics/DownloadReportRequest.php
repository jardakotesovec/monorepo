<?php

namespace Pkp\Core\Http\Requests\Statistics;

use Pkp\Core\Fields\Field;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Reports\ReportRequest;

/** The options of a report as parameters of the address. */
final class DownloadReportRequest extends ApiRequest
{
    public function rules(): array
    {
        return collect($this->options())
            ->flatMap(fn (Field $field) => $field->validationRules($this->route('context')->formLocales()))
            ->all();
    }

    public function toReportRequest(): ReportRequest
    {
        $sent = $this->validated();

        return new ReportRequest($this->route('context'), $this->user(), $this->options(), collect($this->options())
            ->mapWithKeys(fn (Field $field) => [$field->name => $sent[$field->jsonName()] ?? null])
            ->all());
    }

    /** @return list<Field> */
    private function options(): array
    {
        return once(fn () => $this->route('statisticsReport')->options($this->route('context'), $this->user()));
    }
}
