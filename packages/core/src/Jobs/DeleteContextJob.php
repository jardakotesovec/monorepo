<?php

namespace Pkp\Core\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Pkp\Core\Actions\Contexts\DeleteContext;
use Pkp\Core\Models\Context;
use Throwable;

final class DeleteContextJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 600;

    public bool $deleteWhenMissingModels = true;

    public function __construct(private readonly Context $context) {}

    public function handle(DeleteContext $delete): void
    {
        $delete->handle($this->context);
    }

    /** It is all still there, only offline. An administrator can try again. */
    public function failed(Throwable $exception): void
    {
        $this->context->fill(['is_being_deleted' => false])->save();
    }
}
