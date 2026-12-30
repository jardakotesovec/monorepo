<?php

namespace Pkp\Core\Http\Requests\Publications;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Models\Funder;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\RorOrganization;
use Pkp\Core\Publications\GrantRegistry;
use Pkp\Core\Rules\RorId;

/** An organisation of the registry or one with a name of its own, and its grants. */
final class SaveFunderRequest extends ApiRequest
{
    public function rules(): array
    {
        $submission = $this->route('submission');
        $locales = [
            // The form has the languages of the version from which it was opened.
            ...$submission->publications->flatMap(fn (Publication $publication) => $publication->setRelation('submission', $submission)->languages()),
            // The context may have stopped using a language since.
            ...$this->route('funder')?->languagesOf(['name']) ?? [],
        ];

        return [
            ...$this->fieldRules(Funder::class, array_values(array_unique($locales))),
            'ror' => ['nullable', 'string', new RorId, Rule::exists(RorOrganization::class, 'ror')],
        ];
    }

    /** @return list<\Closure> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $funder = $this->route('funder');
            $result = ($funder ? clone $funder : new Funder)->patch($this->changes());

            if (blank($result->ror) && $result->name->isEmpty()) {
                $validator->errors()->add('name', __('submission.funders.funderNameOrRorRequired'));
            }

            if (filled($result->ror) && $this->has('grants')) {
                $this->checkGrants($validator, $result->ror);
            }
        }];
    }

    /** By the numbers as they were sent, so that the form can show the message in the right place. */
    private function checkGrants(Validator $validator, string $ror): void
    {
        $numbers = array_filter(array_map(fn (array $grant) => trim((string) ($grant['grantNumber'] ?? '')), $this->input('grants') ?? []), filled(...));

        foreach (app(GrantRegistry::class)->unknown($this->route('submission')->context, $ror, $numbers) as $position) {
            $validator->errors()->add("grants.$position.grantNumber", __('submission.funders.grantNumberInvalid'));
        }
    }

    public function changes(): array
    {
        $changes = parent::changes();

        // The registry knows the name.
        if (filled($changes['ror'] ?? null)) {
            $changes['name'] = null;
        }

        if (isset($changes['grants'])) {
            $changes['grants'] = array_values(array_filter($changes['grants'], fn (array $grant) => array_filter($grant) !== []));
        }

        return $changes;
    }
}
