<?php

namespace App\Http\Resources;

use App\Extensions\Contracts\PublicIdentifier;
use App\Identifiers\CannotMakeIdentifier;
use App\Models\Galley;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\SubmissionFile;
use Illuminate\Http\Request;

/** One public identifier of one item. */
final class IdentifierResource extends Resource
{
    public function __construct(
        private readonly PublicIdentifier $identifier,
        private readonly Publication|Galley|SubmissionFile|Issue $item,
        private readonly Journal $journal,
        private readonly bool $canUpdate,
    ) {
        parent::__construct($item);
    }

    public function toArray(Request $request): array
    {
        $value = $this->item->getAttribute($this->identifier->name()) ?: null;
        $isManual = $this->identifier->isManual($this->journal);
        [$suggestion, $problem] = $value === null ? $this->suggest() : [null, null];

        return [
            'name' => $this->identifier->name(),
            'title' => $this->identifier->title(),
            /** @var string|null */
            'value' => $value,
            'url' => $value === null ? null : $this->identifier->url($value, $this->journal),
            'isManual' => $isManual,
            // What has to be observed when it is typed in, e.g. how it begins.
            'requirement' => $isManual ? $this->identifier->problem('', $this->journal) : null,
            'completion' => $this->identifier->completion($this->journal),
            // What it would get, or why it cannot get one.
            'suggestion' => $suggestion,
            'problem' => $problem,
            'can' => ['update' => $this->canUpdate],
        ];
    }

    /** @return array{string|null, string|null} */
    private function suggest(): array
    {
        try {
            return [$this->identifier->make($this->item, $this->journal), null];
        } catch (CannotMakeIdentifier $exception) {
            return [null, $exception->getMessage()];
        }
    }
}
