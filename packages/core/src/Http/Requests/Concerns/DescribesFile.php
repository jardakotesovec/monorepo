<?php

namespace Pkp\Core\Http\Requests\Concerns;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\MediaVariant;
use Pkp\Core\Models\Genre;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;

/** For requests with metadata of a submission file: its fields and `genreId`. */
trait DescribesFile
{
    /**
     * The metadata by attribute name.
     *
     * @return array<string, mixed>
     */
    public function description(): array
    {
        $changes = Arr::only($this->changes(), [...array_keys(SubmissionFile::fieldDefinitions()), 'genre_id', 'variant_type']);

        return isset($changes['variant_type'])
            ? [...$changes, 'variant_type' => $this->enumCase(MediaVariant::class, $changes['variant_type'])]
            : $changes;
    }

    /** @return array<string, list<mixed>> */
    protected function descriptionRules(Submission $submission, ?FileStage $stage, ?int $presentGenreId = null): array
    {
        $isMedia = $stage === FileStage::Media;

        return [
            // The name is that of the upload if there is none.
            ...$this->fieldRules(SubmissionFile::class, $submission->metadataLocales(), creating: false),
            'genreId' => [$isMedia && $this->route('file') === null ? 'required' : 'sometimes', ...($isMedia ? [] : ['nullable']), 'integer', Rule::exists(Genre::class, 'genre_id')
                ->where('context_id', $submission->context_id)
                ->where(fn (Builder $query) => $query->where('enabled', 1)->orWhere('genre_id', $presentGenreId))
                ->when($isMedia || $stage === FileStage::Dependent, fn ($rule) => $rule->where('dependent', 1))],
        ];
    }

    /** Only some types of media come in two versions, e.g. images. */
    protected function checkVariant(Validator $validator): void
    {
        $file = $this->route('file');
        $variant = $this->has('variantType') ? $this->enumCase(MediaVariant::class, $this->input('variantType')) : $file?->variant_type;

        if ($variant === MediaVariant::HighResolution && $validator->errors()->isEmpty()
            && ! Genre::query()->findOrFail($this->input('genreId', $file?->genre_id))->supports_file_variants) {
            $validator->errors()->add('variantType', __('api.submissionFiles.422.genreWithoutVariants'));
        }
    }
}
