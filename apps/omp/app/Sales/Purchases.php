<?php

namespace App\Sales;

use App\Enums\PaymentType;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;

/** The files that a reader has paid for. */
final class Purchases
{
    /**
     * Whether this file was paid for, or that of an earlier version of the book which it was copied from. Version 3 did not
     * note where a copy comes from, but it has the same document as long as nobody replaces it.
     */
    public function include(SubmissionFile $file, User $user): bool
    {
        [$files, $documents] = $this->of($file->submission_id, $user);

        for ($id = $file->id, $seen = []; $id !== null && ! isset($seen[$id]); $id = $files[$id]->source_submission_file_id ?? null) {
            if (isset($files[$id]) && in_array($files[$id]->file_id, $documents, true)) {
                return true;
            }
            $seen[$id] = true;
        }

        return false;
    }

    /** @return array{array<int, object>, list<int>} all files of the submission by id, and the file_id of those that were paid for */
    private function of(int $submissionId, User $user): array
    {
        $userId = $user->id;

        return once(function () use ($submissionId, $userId) {
            $files = SubmissionFile::query()->where('submission_id', $submissionId)->toBase()
                ->get(['submission_file_id', 'source_submission_file_id', 'file_id'])->keyBy('submission_file_id');
            $paid = CompletedPayment::query()->where('payment_type', PaymentType::PurchaseFile)->where('user_id', $userId)
                ->whereIn('assoc_id', $files->keys())->pluck('assoc_id');

            return [$files->all(), $files->only($paid)->pluck('file_id')->all()];
        });
    }
}
