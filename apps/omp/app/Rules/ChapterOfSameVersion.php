<?php

namespace App\Rules;

use App\Models\Chapter;
use App\Models\PublicationFormat;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Request;
use Pkp\Core\Models\SubmissionFile;

/** For a file of a publication format: a chapter of the version that has the format. */
final class ChapterOfSameVersion implements DataAwareRule, ValidationRule
{
    /** @var array<string, mixed> */
    private array $data = [];

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $file = app(Request::class)->route('file');
        $format = $file instanceof SubmissionFile ? $file->owner : PublicationFormat::query()->find($this->data['publicationFormatId'] ?? null);

        if (! $format instanceof PublicationFormat || ! Chapter::query()->where('publication_id', $format->publication_id)->whereKey($value)->exists()) {
            $fail('validation.exists')->translate();
        }
    }
}
