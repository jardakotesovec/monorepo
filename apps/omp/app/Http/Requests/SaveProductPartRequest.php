<?php

namespace App\Http\Requests;

use App\Http\Resources\ProductPartResource;
use App\Models\IdentificationCode;
use App\Models\Market;
use App\Models\PublicationDate;
use App\Models\PublicationFormat;
use App\Models\Representative;
use App\Models\SalesRights;
use App\Onix\CodeList;
use App\Rules\OnixCode;
use App\Rules\OnixDate;
use App\Rules\OnixNumber;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\Validator;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Models\Model;

/** An entry of one of the lists of PublicationFormat::PRODUCT_PARTS. */
final class SaveProductPartRequest extends ApiRequest
{
    protected const array ATTRIBUTES = ['isRestOfWorld' => 'row_setting'];

    public function rules(): array
    {
        return match ($this->route('part')) {
            'identificationCodes' => $this->identificationCodeRules(),
            'publicationDates' => $this->publicationDateRules(),
            'salesRights' => $this->salesRightsRules(),
            default => $this->marketRules(),
        };
    }

    /** @return IdentificationCode|Market|PublicationDate|SalesRights|null the one that a PATCH changes */
    public function entry(): ?Model
    {
        return once(fn () => $this->isMethod('PATCH') ? $this->publicationFormat()->{$this->route('part')}()->findOrFail($this->route('entry')) : null);
    }

    /** The rules are for a whole entry, so what a PATCH leaves out comes from the stored one. */
    protected function prepareForValidation(): void
    {
        if ($this->entry()) {
            $this->mergeIfMissing(Arr::except(new ProductPartResource($this->entry())->resolve($this), 'id'));
        }
    }

    public function messages(): array
    {
        return array_fill_keys(['code.unique', 'role.unique', 'type.unique'], __('grid.catalogEntry.onlyOnePerFormat'));
    }

    /** @return list<callable> */
    public function after(): array
    {
        return in_array($this->route('part'), ['salesRights', 'markets'], true) ? [$this->checkTerritory(...)] : [];
    }

    private function identificationCodeRules(): array
    {
        return [
            'code' => ['required', new OnixCode(CodeList::IdentificationCodeTypes), $this->uniqueInFormat('code')],
            'value' => ['required', 'string', 'max:255'],
        ];
    }

    private function publicationDateRules(): array
    {
        return [
            'role' => ['required', new OnixCode(CodeList::DateRoles), $this->uniqueInFormat('role')],
            'dateFormat' => ['required', new OnixCode(CodeList::DateFormats)],
            'date' => ['required', 'string', 'max:255', new OnixDate('dateFormat')],
        ];
    }

    private function salesRightsRules(): array
    {
        return [
            'type' => ['required', new OnixCode(CodeList::SalesRightsTypes), $this->uniqueInFormat('type')],
            'isRestOfWorld' => ['boolean'],
            ...$this->territoryRules(),
        ];
    }

    private function marketRules(): array
    {
        return [
            ...$this->territoryRules(),
            'marketDateRole' => ['required', new OnixCode(CodeList::DateRoles)],
            'marketDateFormat' => ['required', new OnixCode(CodeList::DateFormats)],
            'marketDate' => ['required', 'string', 'max:255', new OnixDate('marketDateFormat')],
            'price' => ['required', new OnixNumber],
            'currencyCode' => ['required', new OnixCode(CodeList::Currencies)],
            'priceTypeCode' => ['nullable', new OnixCode(CodeList::PriceTypes)],
            'taxRateCode' => ['nullable', new OnixCode(CodeList::TaxRates)],
            'taxTypeCode' => ['nullable', new OnixCode(CodeList::TaxTypes)],
            'discount' => ['bail', 'nullable', 'numeric', new OnixNumber, 'max:100'],
            'agentId' => ['nullable', 'integer', $this->representative(isSupplier: false)],
            'supplierId' => ['nullable', 'integer', $this->representative(isSupplier: true)],
        ];
    }

    private function territoryRules(): array
    {
        return [
            ...array_fill_keys(['countriesIncluded', 'countriesExcluded', 'regionsIncluded', 'regionsExcluded'], ['array', 'list']),
            ...array_fill_keys(['countriesIncluded.*', 'countriesExcluded.*'], [new OnixCode(CodeList::Countries)]),
            ...array_fill_keys(['regionsIncluded.*', 'regionsExcluded.*'], [new OnixCode(CodeList::Regions)]),
        ];
    }

    /** ONIX wants to know where something holds. One of the sales rights can be for all the rest. */
    private function checkTerritory(Validator $validator): void
    {
        if (! $this->boolean('isRestOfWorld')) {
            if (! $this->input('countriesIncluded') && ! $this->input('regionsIncluded')) {
                $validator->errors()->add('countriesIncluded', __('grid.catalogEntry.territoryRequired'));
            }

            return;
        }

        if ($this->publicationFormat()->salesRights()->where('row_setting', 1)->whereKeyNot($this->route('entry'))->exists()) {
            $validator->errors()->add('isRestOfWorld', __('grid.catalogEntry.oneROWPerFormat'));
        }
    }

    /** Each kind once in a format. */
    private function uniqueInFormat(string $column): Unique
    {
        $model = $this->publicationFormat()->{$this->route('part')}()->getRelated();

        return Rule::unique($model::class, $column)->where('publication_format_id', $this->publicationFormat()->id)
            ->ignore($this->route('entry'), $model->getKeyName());
    }

    private function representative(bool $isSupplier): Exists
    {
        return Rule::exists(Representative::class, 'representative_id')
            ->where('submission_id', $this->route('submission')->id)->where('is_supplier', (int) $isSupplier);
    }

    private function publicationFormat(): PublicationFormat
    {
        return $this->route('publicationFormat');
    }
}
