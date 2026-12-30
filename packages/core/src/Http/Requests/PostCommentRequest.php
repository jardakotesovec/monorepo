<?php

namespace Pkp\Core\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Http\Requests\Concerns\TakesCommentText;
use Pkp\Core\Models\Submission;

final class PostCommentRequest extends FormRequest
{
    use TakesCommentText;

    public function rules(): array
    {
        return [
            'submissionId' => ['required', 'integer'],
            'text' => $this->commentRules(),
        ];
    }

    /** Whoever sends the id of an article that is not published learns nothing from the answer. */
    public function submission(): Submission
    {
        return $this->route('context')->submissions()
            ->whereHas('currentPublication', fn ($publication) => $publication->where('status', PublicationStatus::Published))
            ->findOrFail($this->integer('submissionId'));
    }
}
