<?php

namespace Pkp\Core\Actions\Site;

use Pkp\Core\Auth\Audit;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Models\Site;

final readonly class UpdateSite
{
    /** What protects the accounts of all users. */
    private const array SECURITY = [
        'min_password_length', 'password_uncompromised_enabled',
        'rate_limit_enabled', 'rate_limit_max_attempts', 'rate_limit_decay_seconds',
    ];

    public function __construct(private Audit $audit) {}

    /** @param array<string, mixed> $changes a merge patch by attribute name */
    public function handle(Site $site, array $changes): void
    {
        $site->patch($changes);
        $changed = array_values(array_filter(self::SECURITY, fn (string $name) => $site->isDirty($name)));

        $site->save();

        if ($changed !== []) {
            $this->audit->record(AuditEvent::SecuritySettingsChanged, ['settings' => $changed]);
        }
    }
}
