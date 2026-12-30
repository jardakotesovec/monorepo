<?php

namespace App\Http\Requests;

use App\Onix\CodeList;
use App\Rules\OnixCode;
use App\Rules\OnixNumber;
use Illuminate\Validation\Rule;
use Pkp\Core\Http\Requests\ApiRequest;

/** A publication format as a product of the book trade. Its lists have requests of their own, see SaveProductPartRequest. */
final class SaveProductRequest extends ApiRequest
{
    /** Of the units in list 50 of ONIX */
    private const array LENGTHS = ['mm', 'cm', 'in', 'px'];

    private const array WEIGHTS = ['gr', 'kg', 'lb', 'oz'];

    public function rules(): array
    {
        $count = ['nullable', 'integer', 'min:0'];
        $measure = ['nullable', new OnixNumber];
        $lengthUnit = ['nullable', Rule::in(self::LENGTHS)];

        return [
            'productCompositionCode' => ['filled', new OnixCode(CodeList::ProductCompositions)],
            'productAvailabilityCode' => ['filled', new OnixCode(CodeList::ProductAvailabilities)],
            'productFormDetailCode' => ['nullable', new OnixCode(CodeList::ProductFormDetails)],
            'returnableIndicatorCode' => ['nullable', new OnixCode(CodeList::ReturnIndicators)],
            'technicalProtectionCode' => ['nullable', new OnixCode(CodeList::TechnicalProtections)],
            'countryManufactureCode' => ['nullable', new OnixCode(CodeList::Countries)],
            'imprint' => ['nullable', 'string', 'max:255'],
            // In megabytes. Without one that of the files counts.
            'fileSize' => $measure,
            'frontMatter' => $count,
            'backMatter' => $count,
            'height' => $measure,
            'heightUnitCode' => $lengthUnit,
            'width' => $measure,
            'widthUnitCode' => $lengthUnit,
            'thickness' => $measure,
            'thicknessUnitCode' => $lengthUnit,
            'weight' => $measure,
            'weightUnitCode' => ['nullable', Rule::in(self::WEIGHTS)],
        ];
    }
}
