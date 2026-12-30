<?php

namespace App\Sales;

use App\Files\Terms;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Pkp\Core\Payments\PaymentMethods;
use Pkp\Core\Payments\Price;

/**
 * Who can read which file of a publication format that is offered, and what it costs. The only place that decides it: links,
 * viewers, downloads and the page to buy ask here.
 */
final readonly class FileAccess
{
    public function __construct(private PaymentMethods $methods, private Purchases $purchases) {}

    public function to(SubmissionFile $file, Press $press, ?User $user): Access
    {
        return match (true) {
            Terms::isOpen($file) => $user === null && $press->restrict_work_access ? Access::SignIn : Access::Open,
            $user !== null && Terms::price($file) !== null && $this->purchases->include($file, $user) => Access::Open,
            $this->price($file, $press) === null => Access::Closed,
            default => $user === null ? Access::SignIn : Access::Buy,
        };
    }

    /** Null if it is free, or if nobody can buy it. */
    public function price(SubmissionFile $file, Press $press): ?Price
    {
        $amount = Terms::price($file);

        return $amount !== null && $this->canSell($press) ? new Price($amount, $press->currency) : null;
    }

    /** Whether the settings for payments are complete. */
    public function canSell(Press $press): bool
    {
        return filled($press->currency) && $this->methods->of($press) !== null;
    }

    /** Also without an account, so that search engines can be told of it. */
    public static function isOpenToAll(SubmissionFile $file, Press $press): bool
    {
        return Terms::isOpen($file) && ! $press->restrict_work_access;
    }
}
