<?php

namespace Pkp\Core\Http\Requests\Concerns;

use Closure;
use Pkp\Core\Queries\AssignableEditors;
use Pkp\Core\Support\CurrentContext;

/** For requests with `editors`: `[{"userId": 3, "userGroupId": 5}]`, the whole list. */
trait NamesEditors
{
    /** @return list<array{userId: int, userGroupId: int}>|null null if they are to stay as they are */
    public function editors(): ?array
    {
        return $this->validated('editors');
    }

    /** @return array<string, list<mixed>> */
    protected function editorRules(): array
    {
        return [
            'editors' => ['sometimes', 'array', 'list', $this->areAssignable(...)],
            'editors.*' => ['array:userId,userGroupId'],
            'editors.*.userId' => ['required', 'integer'],
            'editors.*.userGroupId' => ['required', 'integer'],
        ];
    }

    private function areAssignable(string $attribute, mixed $editors, Closure $fail): void
    {
        $named = collect((array) $editors)->map(fn ($editor) => ($editor['userId'] ?? '').'-'.($editor['userGroupId'] ?? ''));
        $possible = app(AssignableEditors::class)->of(app(CurrentContext::class)->get())->without('user', 'userGroup')
            ->whereIn('user_id', collect((array) $editors)->pluck('userId')->map(fn (mixed $id) => (int) $id))
            ->get()
            ->map(fn ($role) => "$role->user_id-$role->user_group_id");

        if ($named->diff($possible)->isNotEmpty()) {
            $fail('validation.exists')->translate();
        } elseif ($named->duplicates()->isNotEmpty()) {
            $fail('validation.distinct')->translate();
        }
    }
}
