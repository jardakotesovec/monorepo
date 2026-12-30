<?php

namespace Pkp\Core\Http\Requests;

use Illuminate\Validation\Rule;
use Pkp\Core\Enums\DoiFilter;
use Pkp\Core\Models\Context;
use Pkp\Core\Queries\FurtherFilters;

final class ListDoisRequest extends ListRequest
{
    public function rules(): array
    {
        /** @var Context $context */
        $context = $this->route('context');

        return [
            ...parent::rules(),
            'filter' => [Rule::enum(DoiFilter::class)],
            'search' => ['nullable', 'string', 'max:255'],
            ...app(FurtherFilters::class)->rules($context),
        ];
    }

    public function filter(): ?DoiFilter
    {
        return $this->enum('filter', DoiFilter::class);
    }
}
