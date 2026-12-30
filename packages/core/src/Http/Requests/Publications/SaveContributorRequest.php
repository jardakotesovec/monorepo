<?php

namespace Pkp\Core\Http\Requests\Publications;

use Illuminate\Validation\Rule;
use Pkp\Core\Enums\ContributorType;
use Pkp\Core\Enums\CreditDegree;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ContributorRole;
use Pkp\Core\Models\CreditRole;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\RorOrganization;
use Pkp\Core\Orcid\OrcidSettings;
use Pkp\Core\Rules\RorId;

final class SaveContributorRequest extends ApiRequest
{
    public function rules(): array
    {
        $publication = $this->publication();
        $languages = array_values(array_unique([...$publication->languages(), ...$this->contributor()?->languages() ?? []]));
        $isNew = $this->isMethod('POST');
        $context = $publication->submission->context;

        $rules = [
            ...$this->fieldRules(Contributor::class, $languages),
            'type' => [$isNew ? 'required' : 'filled', $this->enumRule(ContributorType::class), $this->keepsOrcid(...)],
            'email' => ['nullable', 'string', 'email', 'max:90'],
            'includeInBrowse' => ['boolean'],
            'roleIds' => [$isNew ? 'required' : 'filled', 'array', 'list', 'min:1'],
            'roleIds.*' => ['integer', 'distinct', Rule::exists(ContributorRole::class, 'contributor_role_id')->where('context_id', $context->id)],
            'creditRoles' => ['array', 'list'],
            'creditRoles.*' => ['array:creditRoleId,degree'],
            'creditRoles.*.creditRoleId' => ['required', 'integer', 'distinct', Rule::exists(CreditRole::class, 'credit_role_id')],
            'creditRoles.*.degree' => ['nullable', $this->enumRule(CreditDegree::class)],
            'affiliations' => ['array', 'list'],
            'affiliations.*' => ['array:ror,name'],
            'affiliations.*.ror' => ['nullable', 'string', new RorId, Rule::exists(RorOrganization::class, 'ror')],
            'affiliations.*.name' => ['required_without:affiliations.*.ror', 'prohibits:affiliations.*.ror', Rule::array($languages)],
            'affiliations.*.name.*' => ['nullable', 'string', 'max:255'],
            "affiliations.*.name.$languages[0]" => ['required_with:affiliations.*.name'],
        ];

        foreach ($this->requiredProperties() as $property) {
            $rules[$property] = $this->isDue($property) ? ['required', 'string', ...$property === 'email' ? ['email', 'max:90'] : []] : ($rules[$property] ?? []);
        }

        return array_filter($rules);
    }

    public function messages(): array
    {
        $missing = __('author.affiliationNamePrimaryLocaleMissing');

        return [
            'affiliations.*.name.required_without' => $missing,
            "affiliations.*.name.{$this->publication()->submission->locale}.required_with" => $missing,
        ];
    }

    public function changes(): array
    {
        $changes = parent::changes();

        if (isset($changes['type'])) {
            $changes['contributor_type'] = $this->enumCase(ContributorType::class, $changes['type']);
        }

        if (isset($changes['credit_roles'])) {
            $changes['credit_roles'] = collect($changes['credit_roles'])
                ->mapWithKeys(fn (array $role) => [$role['creditRoleId'] => $this->enumCase(CreditDegree::class, $role['degree'] ?? null)])
                ->all();
        }

        unset($changes['type']);

        return $changes;
    }

    /** @return list<string> what this type of contributor cannot do without */
    private function requiredProperties(): array
    {
        $submission = $this->publication()->submission;
        $interests = $submission->context->require_author_competing_interests ? ["competingInterests.$submission->locale"] : [];

        return match ($this->type()) {
            ContributorType::Person => ['email', "givenName.$submission->locale", ...$interests],
            ContributorType::Organization => ["organizationName.$submission->locale", ...$interests],
            default => [],
        };
    }

    private function type(): ?ContributorType
    {
        return $this->enumCase(ContributorType::class, $this->input('type')) ?? $this->contributor()?->contributor_type;
    }

    /** In a new contributor, in one whose type changes, and whenever it is sent, because then it cannot be emptied. */
    private function isDue(string $property): bool
    {
        $contributor = $this->contributor();

        return $contributor === null
            || $contributor->contributor_type !== $this->type()
            || $this->has($property)
            || ($this->has(strtok($property, '.')) && $this->input(strtok($property, '.')) === null);
    }

    /** ORCID confirmed that a person has it. Without ORCID nobody can see and remove it, so it goes with the type. */
    private function keepsOrcid(string $attribute, mixed $value, \Closure $fail): void
    {
        if (filled($this->contributor()?->orcid) && $this->type() !== ContributorType::Person
            && OrcidSettings::active($this->publication()->submission->context) !== null) {
            $fail('author.contributorType.orcidMustBeRemoved')->translate();
        }
    }

    private function contributor(): ?Contributor
    {
        return $this->route('contributor');
    }

    private function publication(): Publication
    {
        return $this->route('publication');
    }
}
