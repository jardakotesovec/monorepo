<?php

namespace Pkp\Core\Orcid;

use Illuminate\Support\Facades\Log;

/**
 * What the context asked ORCID and what came of it, as much as the context
 * wants: only errors, or everything. Tokens, secrets and codes are never in it.
 */
final readonly class OrcidLog
{
    public function info(OrcidSettings $settings, string $message): void
    {
        if ($settings->context?->orcid_log_level === 'INFO') {
            Log::info("ORCID: $message", $this->context($settings));
        }
    }

    public function error(OrcidSettings $settings, string $message): void
    {
        Log::error("ORCID: $message", $this->context($settings));
    }

    /** @return array<string, string> */
    private function context(OrcidSettings $settings): array
    {
        return $settings->context === null ? [] : ['journal' => $settings->context->path];
    }
}
