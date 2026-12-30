<?php

namespace Crossref;

use DOMNode;
use Pkp\Core\Xml\XmlDocument;

/** The "doi_batch_diagnostic" of Crossref about one deposit. */
final readonly class DepositAnswer
{
    /** @param list<string> $messages what Crossref says about single records */
    private function __construct(
        public bool $isDone,
        public ?string $submissionId,
        public int $failures,
        public int $warnings,
        public array $messages,
        /** Whether Crossref is going to look for the DOIs of the references. */
        public bool $matchesReferences,
    ) {}

    /** Null if it is something else, e.g. a page that says that the service is being repaired. */
    public static function read(string $xml): ?self
    {
        $answer = XmlDocument::parse($xml);
        $value = fn (string $name) => trim((string) $answer?->evaluate("string(//*[local-name() = '$name'][1])"));

        if ($answer === null || $answer->evaluate("count(//*[local-name() = 'batch_id' or local-name() = 'submission_id' or local-name() = 'msg'])") < 1) {
            return null;
        }

        return new self(
            isDone: is_numeric($value('failure_count')),
            submissionId: $value('submission_id') ?: null,
            failures: (int) $value('failure_count'),
            warnings: (int) $value('warning_count'),
            messages: array_values(array_unique(array_filter(array_map(
                fn (DOMNode $message) => trim((string) $message->textContent),
                iterator_to_array($answer->query("//*[local-name() = 'msg']")),
            )))),
            matchesReferences: $answer->evaluate("count(//*[local-name() = 'citations_diagnostic'])") > 0,
        );
    }
}
