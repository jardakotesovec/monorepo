<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ReportCommentRequest extends FormRequest
{
    /** A page has such a form for every comment, and only one of them has the error. */
    public static function bagOf(int $commentId): string
    {
        return "report-$commentId";
    }

    public function rules(): array
    {
        return ['note' => ['required', 'string', 'max:2000']];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['note' => __('manager.userComment.report.reason')];
    }

    protected function prepareForValidation(): void
    {
        $this->errorBag = self::bagOf((int) $this->route()->originalParameter('userComment'));
    }

    /** To the form, which is on another tab of the page. */
    protected function getRedirectUrl(): string
    {
        return url("{$this->route()->originalParameter('journal')}/article/view/{$this->route('address')}")
            ."?section=comments#comment-{$this->route()->originalParameter('userComment')}";
    }
}
