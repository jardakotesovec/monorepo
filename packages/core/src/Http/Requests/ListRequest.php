<?php

namespace Pkp\Core\Http\Requests;

/** A list in pages. Extend it to add filters: [...parent::rules(), 'status' => […]]. */
class ListRequest extends ApiRequest
{
    private const int PER_PAGE = 30;

    public function rules(): array
    {
        return [
            'page' => ['integer', 'min:1'],
            'perPage' => ['integer', 'min:1', 'max:100'],
        ];
    }

    public function perPage(): int
    {
        return $this->integer('perPage', self::PER_PAGE);
    }
}
