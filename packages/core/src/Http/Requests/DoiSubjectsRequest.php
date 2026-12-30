<?php

namespace Pkp\Core\Http\Requests;

use Closure;
use Illuminate\Support\Collection;
use Illuminate\Validation\Validator;
use Pkp\Core\Dois\DoiInventory;
use Pkp\Core\Dois\DoiSettings;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Submission;

/**
 * What was chosen in the list of DOIs: `submissionIds`, and for each kind that belongs to no submission a list with its
 * name, such as `issueIds` in a journal.
 */
final class DoiSubjectsRequest extends ApiRequest
{
    public function rules(): array
    {
        $names = ['submissionIds', ...array_map($this->parameter(...), DoiSettings::typesBesideWorks())];
        $rules = [];

        foreach ($names as $name) {
            $others = implode(',', array_diff($names, [$name]));
            $rules[$name] = ['array', 'list', 'max:100', $others === '' ? 'required' : "required_without_all:$others"];
            $rules["$name.*"] = ['integer', 'distinct'];
        }

        return $rules;
    }

    /** @return list<Closure> */
    public function after(): array
    {
        return [function (Validator $validator) {
            $names = array_values(array_filter(array_keys($this->rules()), $this->has(...)));

            if ($validator->errors()->isEmpty() && $this->subjects()->count() < array_sum(array_map(fn (string $name) => count($this->input($name)), $names))) {
                $validator->errors()->add($names[0], __('api.dois.400.invalidPubObjectIncluded'));
            }
        }];
    }

    /** @return Collection<int, covariant Model> */
    public function subjects(): Collection
    {
        return once(function () {
            /** @var Context $context */
            $context = $this->route('context');
            $subjects = $context->submissions()->whereKey($this->input('submissionIds', []))->with(DoiInventory::relations())->orderBy('submission_id')->get()->toBase();

            foreach (DoiSettings::typesBesideWorks() as $type) {
                $items = IdentifiedKind::named($type, $context)->items;
                $subjects = $subjects->concat($items->whereKey($this->input($this->parameter($type), []))->with('doi')->orderBy($items->getModel()->getKeyName())->get());
            }

            return $subjects;
        });
    }

    private function parameter(string $type): string
    {
        return "{$type}Ids";
    }
}
