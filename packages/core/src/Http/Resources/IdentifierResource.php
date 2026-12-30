<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Extensions\Contracts\PublicIdentifier;
use Pkp\Core\Identifiers\CannotMakeIdentifier;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Model;

/** One public identifier of one item. */
final class IdentifierResource extends Resource
{
    public function __construct(
        private readonly PublicIdentifier $identifier,
        private readonly Model $item,
        private readonly Context $context,
        private readonly bool $canUpdate,
    ) {
        parent::__construct($item);
    }

    public function toArray(Request $request): array
    {
        $value = $this->item->getAttribute($this->identifier->name()) ?: null;
        $isManual = $this->identifier->isManual($this->context);
        [$suggestion, $problem] = $value === null ? $this->suggest() : [null, null];

        return [
            'name' => $this->identifier->name(),
            'title' => $this->identifier->title(),
            /** @var string|null */
            'value' => $value,
            'url' => $value === null ? null : $this->identifier->url($value, $this->context),
            'isManual' => $isManual,
            // What has to be observed when it is typed in, e.g. how it begins.
            'requirement' => $isManual ? $this->identifier->problem('', $this->context) : null,
            'completion' => $this->identifier->completion($this->context),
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
            return [$this->identifier->make($this->item, $this->context), null];
        } catch (CannotMakeIdentifier $exception) {
            return [null, $exception->getMessage()];
        }
    }
}
