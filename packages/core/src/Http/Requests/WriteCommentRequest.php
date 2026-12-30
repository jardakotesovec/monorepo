<?php

namespace Pkp\Core\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Http\Requests\Concerns\TakesCommentText;

/** The comment form below an article. Its address says which article. */
final class WriteCommentRequest extends FormRequest
{
    use TakesCommentText;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['text' => $this->commentRules()];
    }

    /** Comments are stored as HTML, but here they are typed as plain text. */
    public function html(): string
    {
        return htmlspecialchars($this->string('text')->trim()->value(), ENT_NOQUOTES);
    }

    /** To the form, which is on another tab of the page. */
    protected function getRedirectUrl(): string
    {
        return url("{$this->route('context')->path}/".ApplicationDefinition::current()->workPath()."/{$this->route('address')}").'?section=comments#add-comment';
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['text' => __('userComment.addComment')];
    }
}
