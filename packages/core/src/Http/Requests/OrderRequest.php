<?php

namespace Pkp\Core\Http\Requests;

use Illuminate\Support\Str;

/**
 * The order of a list, named after it: `PUT …/genres/order {"genreIds": [3, 1, 2]}`
 *
 * SaveOrder looks whether all of them are on the list.
 */
final class OrderRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            $this->property() => ['required', 'array', 'list'],
            "{$this->property()}.*" => ['integer', 'distinct'],
        ];
    }

    /** From the name of the route: `genres` of `api.contexts.genres.order`. */
    public function list(): string
    {
        return array_slice(explode('.', $this->route()->getName()), -2, 1)[0];
    }

    /** @return list<int> */
    public function ids(): array
    {
        return $this->validated($this->property());
    }

    private function property(): string
    {
        return Str::singular($this->list()).'Ids';
    }
}
