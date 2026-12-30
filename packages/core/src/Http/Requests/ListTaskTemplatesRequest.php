<?php

namespace Pkp\Core\Http\Requests;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Enums\EditorialTaskType;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\EditorialTaskTemplate;
use Pkp\Core\Support\SearchPhrase;

final class ListTaskTemplatesRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'stage' => [$this->enumRule(WorkflowStage::configurable())],
            'type' => [$this->enumRule(EditorialTaskType::class)],
            // Words that are in the title or the text. The word for a type finds all of that type.
            'search' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @param Builder<EditorialTaskTemplate> $templates */
    public function filter(Builder $templates): void
    {
        $templates
            ->when($this->enumCase(WorkflowStage::class, $this->validated('stage')), fn (Builder $query, WorkflowStage $stage) => $query->where('stage_id', $stage))
            ->when($this->enumCase(EditorialTaskType::class, $this->validated('type')), fn (Builder $query, EditorialTaskType $type) => $query->where('type', $type));

        foreach (SearchPhrase::words($this->validated('search')) as $word) {
            if ($type = $this->typeNamed($word)) {
                $templates->where('type', $type);

                continue;
            }

            $templates->whereHas('settingRows', fn (Builder $rows) => $rows
                ->whereIn('setting_name', ['title', 'description'])
                ->whereLike('setting_value', SearchPhrase::containing($word)));
        }
    }

    private function typeNamed(string $word): ?EditorialTaskType
    {
        $word = mb_strtolower($word);

        return array_find(
            EditorialTaskType::cases(),
            fn (EditorialTaskType $type) => in_array($word, [mb_strtolower($type->label()), lcfirst($type->name), lcfirst($type->name).'s'], true),
        );
    }
}
