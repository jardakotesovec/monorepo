<?php

namespace Pkp\Core\Policies;

use Pkp\Core\Extensions\Contracts\ImportExportTool;
use Pkp\Core\ImportExport\Tools;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ToolRun;
use Pkp\Core\Models\User;

final readonly class ToolRunPolicy
{
    public function __construct(private Tools $tools) {}

    public function viewAny(User $user, Context $context): bool
    {
        return $user->can('importExport', $context);
    }

    /** Use the tool, and see what it offers. */
    public function create(User $user, Context $context, ImportExportTool $tool): bool
    {
        return $this->viewAny($user, $context) && $user->accessIn($context)->has($tool->permission());
    }

    /** Only one's own, as the file can have more in it than others may know, and only while one may use the tool. */
    public function view(User $user, ToolRun $run): bool
    {
        $tool = $this->tools->find($run->tool);

        return $run->user_id === $user->id
            && ($tool === null ? $this->viewAny($user, $run->context) : $this->create($user, $run->context, $tool));
    }

    /** What is running cannot be stopped. */
    public function delete(User $user, ToolRun $run): bool
    {
        return $this->view($user, $run);
    }
}
