<?php

namespace App\Jobs;

use App\Models\Contributor;
use App\Models\Journal;
use App\Models\User;
use App\Orcid\OrcidService;
use App\Orcid\OrcidSettings;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use SensitiveParameter;

/** Gives back an access to an ORCID record that is not used any more. */
final class RevokeOrcidAccess implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 3600];

    public function __construct(
        public readonly ?int $journalId,
        public readonly string $orcid,
        #[SensitiveParameter] public readonly string $token,
    ) {}

    public function handle(OrcidService $orcid): void
    {
        $settings = OrcidSettings::active($this->journalId === null ? null : Journal::find($this->journalId));

        if ($settings !== null && ! $this->isStillUsed()) {
            $orcid->revoke($settings, $this->token);
        }
    }

    /** An author hands on the access of the account to their submissions. */
    private function isStillUsed(): bool
    {
        foreach ([User::class, Contributor::class] as $class) {
            foreach ($class::query()->whereField('orcid', $this->orcid)->lazyById() as $person) {
                if ($person->orcid_access_token === $this->token) {
                    return true;
                }
            }
        }

        return false;
    }
}
