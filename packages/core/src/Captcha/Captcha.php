<?php

namespace Pkp\Core\Captcha;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** A service that keeps programs away from a form. */
interface Captcha
{
    /** Name of the form field in which the answer arrives. */
    public function field(): string;

    /** What the visitor sees in the form. */
    public function widget(): View;

    public function isSolved(string $answer, Request $request): bool;
}
