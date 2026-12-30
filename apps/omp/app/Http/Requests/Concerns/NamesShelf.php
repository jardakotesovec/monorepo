<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Validation\Rule;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Section as Series;

/**
 * For requests about one page of the catalog: that of a series (`sectionId`), of a category (`categoryId`), or that of all
 * books if neither is given.
 *
 * @phpstan-require-extends ApiRequest
 */
trait NamesShelf
{
    public function place(): Press|Series|Category
    {
        $press = $this->press();

        return match (true) {
            $this->filled('sectionId') => $press->sections()->findOrFail($this->integer('sectionId')),
            $this->filled('categoryId') => $press->categories()->findOrFail($this->integer('categoryId')),
            default => $press,
        };
    }

    /** @return array<string, list<mixed>> */
    protected function placeRules(): array
    {
        return [
            'sectionId' => ['integer', 'prohibits:categoryId', Rule::exists(Series::class, 'series_id')->where('press_id', $this->press()->id)],
            'categoryId' => ['integer', Rule::exists(Category::class, 'category_id')->where('context_id', $this->press()->id)],
        ];
    }

    private function press(): Press
    {
        return $this->route('context');
    }
}
