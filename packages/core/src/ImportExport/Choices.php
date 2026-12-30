<?php

namespace Pkp\Core\ImportExport;

use Illuminate\Pagination\LengthAwarePaginator;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;

/** What somebody can choose from before an export: a short list that looks the same for everything. */
interface Choices
{
    /**
     * @param  array{stages?: list<WorkflowStage>, sectionIds?: list<int>, daysInactive?: int|null, userGroupIds?: list<int>}  $filters  see filters()
     * @return LengthAwarePaginator<int, array{id: int, title: string, note: string|null}>
     */
    public function page(Selection $selection, Context $context, User $user, ?string $search, array $filters, int $perPage): LengthAwarePaginator;

    /** @return list<ChoiceFilter> what the list can be narrowed by */
    public function filters(Selection $selection, Context $context): array;
}
