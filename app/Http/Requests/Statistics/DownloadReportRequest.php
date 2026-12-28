<?php

namespace App\Http\Requests\Statistics;

use App\Fields\Field;
use App\Http\Requests\ApiRequest;
use App\Reports\ReportRequest;

/** The options of a report as parameters of the address. */
final class DownloadReportRequest extends ApiRequest
{
    public function rules(): array
    {
        return collect($this->options())
            ->flatMap(fn (Field $field) => $field->validationRules($this->route('journal')->formLocales()))
            ->all();
    }

    public function toReportRequest(): ReportRequest
    {
        $sent = $this->validated();

        return new ReportRequest($this->route('journal'), $this->user(), $this->options(), collect($this->options())
            ->mapWithKeys(fn (Field $field) => [$field->name => $sent[$field->jsonName()] ?? null])
            ->all());
    }

    /** @return list<Field> */
    private function options(): array
    {
        return once(fn () => $this->route('statisticsReport')->options($this->route('journal'), $this->user()));
    }
}
