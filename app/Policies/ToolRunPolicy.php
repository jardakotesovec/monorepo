<?php

namespace App\Policies;

use App\Extensions\Contracts\ImportExportTool;
use App\ImportExport\Tools;
use App\Models\Journal;
use App\Models\ToolRun;
use App\Models\User;

final readonly class ToolRunPolicy
{
    public function __construct(private Tools $tools) {}

    public function viewAny(User $user, Journal $journal): bool
    {
        return $user->can('importExport', $journal);
    }

    /** Use the tool, and see what it offers. */
    public function create(User $user, Journal $journal, ImportExportTool $tool): bool
    {
        return $this->viewAny($user, $journal) && $user->accessIn($journal)->has($tool->permission());
    }

    /** Only one's own, as the file can have more in it than others may know, and only while one may use the tool. */
    public function view(User $user, ToolRun $run): bool
    {
        $tool = $this->tools->find($run->tool);

        return $run->user_id === $user->id
            && ($tool === null ? $this->viewAny($user, $run->journal) : $this->create($user, $run->journal, $tool));
    }

    /** What is running cannot be stopped. */
    public function delete(User $user, ToolRun $run): bool
    {
        return $this->view($user, $run);
    }
}
