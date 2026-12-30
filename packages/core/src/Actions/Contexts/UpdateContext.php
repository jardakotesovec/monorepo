<?php

namespace Pkp\Core\Actions\Contexts;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Events\ContextAvailabilityChanged;
use Pkp\Core\Installation\ContextDefaults;
use Pkp\Core\Models\Context;

final readonly class UpdateContext
{
    public function __construct(private ContextDefaults $defaults) {}

    /** @param array<string, mixed> $changes a merge patch by attribute name */
    public function handle(Context $context, array $changes): void
    {
        $before = clone $context;
        $context->patch($changes);

        $isRenamed = $context->isDirty('path', 'name');
        $isSwitched = $context->isDirty('enabled');

        DB::transaction(function () use ($context, $before, $isRenamed, $isSwitched) {
            $context->save();

            if ($isRenamed) {
                $this->defaults->renewTexts($context, $before);
            }

            if ($isSwitched) {
                ContextAvailabilityChanged::dispatch($context);
            }
        });
    }
}
