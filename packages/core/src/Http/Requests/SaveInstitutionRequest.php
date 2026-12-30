<?php

namespace Pkp\Core\Http\Requests;

use Closure;
use Illuminate\Support\Arr;
use InvalidArgumentException;
use Pkp\Core\Models\Institution;
use Pkp\Core\Models\InstitutionIpRange;
use Pkp\Core\Rules\RorId;

final class SaveInstitutionRequest extends ApiRequest
{
    /** People copy the id alone as well as the address. */
    protected function prepareForValidation(): void
    {
        $ror = $this->input('ror');

        if (is_string($ror) && preg_match('/^0[a-z0-9]{8}$/D', $ror)) {
            $this->merge(['ror' => "https://ror.org/$ror"]);
        }
    }

    public function rules(): array
    {
        return [
            ...$this->fieldRules(Institution::class),
            'ror' => ['nullable', new RorId],
            'ipRanges' => ['array', 'list'],
            'ipRanges.*' => ['string', 'max:40', $this->isRange(...)],
        ];
    }

    public function changes(): array
    {
        return Arr::except(parent::changes(), 'ip_ranges');
    }

    /** @return list<string>|null null if they are to stay as they are */
    public function ipRanges(): ?array
    {
        return $this->validated('ipRanges');
    }

    private function isRange(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            InstitutionIpRange::fromText((string) $value);
        } catch (InvalidArgumentException) {
            $fail('manager.institutions.invalidIPRange')->translate();
        }
    }
}
