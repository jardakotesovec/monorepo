<?php

namespace Pkp\Core\Console\Commands\Concerns;

use Pkp\Core\ImportExport\RunFailed;
use Pkp\Core\Models\Context;
use Pkp\Core\Support\CurrentContext;

/** For a command with the argument "context". */
trait WorksInContext
{
    /** Lets a closure work for the context, so that its plugins are there, and shows what stops it. */
    private function inContext(callable $work): int
    {
        try {
            $context = $this->findContext();

            return app(CurrentContext::class)->run($context, fn () => $work($context));
        } catch (RunFailed $failure) {
            $this->components->error($failure->getMessage());

            return self::INVALID;
        }
    }

    /** @throws RunFailed */
    private function findContext(): Context
    {
        $path = $this->argument('context');

        return Context::query()->firstWhere('path', $path) ?? throw new RunFailed("There is no context with the path [$path].");
    }
}
