<?php

namespace Pkp\Core\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Pkp\Core\Dois\RegistrationAgencies;
use Pkp\Core\Extensions\Contracts\DoiRegistrationAgency;
use Pkp\Core\Models\Context;

/** Types of DOIs that the registration agency takes: the one that is chosen in the same request, or else the present one. */
final class TypesOfAgency implements DataAwareRule, ValidationRule
{
    /** @var array<string, mixed> */
    private array $data = [];

    public function __construct(private readonly Context $context, private readonly RegistrationAgencies $agencies) {}

    public function setData(array $data): self
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $name = array_key_exists('registrationAgency', $this->data) ? $this->data['registrationAgency'] : $this->context->registration_agency;
        $agency = array_find($this->agencies->all($this->context), fn (DoiRegistrationAgency $agency) => $agency->name() === $name);

        if ($agency !== null && array_diff((array) $value, $agency->types()) !== []) {
            $fail('doi.manager.settings.enabledDoiTypes.error')->translate();
        }
    }
}
