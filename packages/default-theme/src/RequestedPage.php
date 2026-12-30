<?php

namespace DefaultTheme;

use Illuminate\Http\Request;

/** The names that styles of version 3 know a page by: the first two parts of its address after the context. */
final readonly class RequestedPage
{
    private function __construct(
        /** E.g. "about". The home page is "index". */
        public string $page,
        /** E.g. "contact". */
        public string $operation,
    ) {}

    public static function of(Request $request): self
    {
        $name = fn (int $segment) => preg_replace('/[^\w-]/', '', (string) $request->segment($segment)) ?: 'index';

        return new self($name(2), $name(3));
    }

    public function bodyClass(): string
    {
        return "pkp_page_$this->page pkp_op_$this->operation";
    }
}
