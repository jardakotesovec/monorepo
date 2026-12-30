<?php

namespace Tests;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Monolog\Handler\TestHandler;
use Pkp\Core\Auth\AuditEvent;

/** Call collectAuditLog() first, then assertAudited(). */
trait ReadsAuditLog
{
    private TestHandler $auditLog;

    protected function collectAuditLog(): void
    {
        $this->auditLog = new TestHandler;
        $this->app->bind(TestHandler::class, fn () => $this->auditLog);
        config(['logging.channels.audit' => ['driver' => 'monolog', 'handler' => TestHandler::class]]);
        Log::forgetChannel('audit');
    }

    /** @param array<string, mixed> $details that the entry has to have, among others */
    protected function assertAudited(AuditEvent $event, array $details = []): void
    {
        $contexts = array_map(fn ($record) => $record->context, $this->auditLog->getRecords());
        $found = Arr::where($contexts, fn (array $context) => $context['event'] === $event->value
            && array_intersect_key($context, $details) == $details);

        $this->assertNotEmpty($found, "No $event->name with these details in the audit log:\n".json_encode($contexts, JSON_PRETTY_PRINT));
    }
}
