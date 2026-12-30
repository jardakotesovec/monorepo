<?php

namespace Pkp\Core\Http\Requests;

use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Site;
use Pkp\Core\Support\CurrentContext;
use Pkp\Core\Website\Blocks\CustomBlock;

final class SaveCustomBlockRequest extends ApiRequest
{
    public function rules(): array
    {
        $creating = $this->isMethod('POST');
        $locales = app(CurrentContext::class)->get()?->formLocales() ?? Site::current()->locales();

        return [
            ...Field::string('title')->localized()->rules('required', 'max:255')->validationRules($locales, $creating),
            ...Field::html('content')->trusted()->localized()->validationRules($locales, $creating),
            ...Field::boolean('show_title')->rules('filled')->validationRules($locales, $creating),
        ];
    }

    public function applyTo(CustomBlock $block): CustomBlock
    {
        return new CustomBlock(
            $block->key,
            $block->title->with($this->validated('title') ?? []),
            $block->content->with($this->validated('content') ?? []),
            $this->has('showTitle') ? $this->boolean('showTitle') : $block->showTitle,
        );
    }
}
