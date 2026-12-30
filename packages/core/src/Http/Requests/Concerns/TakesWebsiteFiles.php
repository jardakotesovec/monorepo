<?php

namespace Pkp\Core\Http\Requests\Concerns;

use Closure;
use Illuminate\Validation\Rule;
use Pkp\Core\Files\ImageFile;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Files\Uploads;
use Pkp\Core\Models\TemporaryFile;

/** Rules for images and style sheets that everybody can see, see PublicFiles::replace(). */
trait TakesWebsiteFiles
{
    /**
     * `{"favicon": {"en": {"uploadId": 5, "altText": "…"}, "fr_CA": null}}`
     *
     * @param  list<string>  $names  in the API
     * @param  list<string>  $locales
     * @return array<string, list<mixed>>
     */
    protected function imageRules(array $names, array $locales): array
    {
        $rules = [];

        foreach ($names as $name) {
            $rules += [$name => ['sometimes', 'nullable', Rule::array($locales)], ...$this->singleImageRules("$name.*")];
            // An upload is moved to its place, so it cannot be used twice.
            $rules["$name.*.uploadId"][] = 'distinct';
        }

        return $rules;
    }

    /**
     * An image that is the same in all languages: `{"image": {"uploadId": 5, "altText": "…"}}`
     *
     * @return array<string, list<mixed>>
     */
    protected function singleImageRules(string $name): array
    {
        return [
            $name => ['nullable', 'array:uploadId,altText'],
            "$name.uploadId" => ['integer', $this->uploadedFile('form.invalidImage', fn (TemporaryFile $file) => isset(PublicFiles::IMAGE_TYPES[$file->file_type])
                && ! ImageFile::isDamaged(app(Uploads::class)->path($file, absolute: true)))],
            "$name.altText" => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, list<mixed>> */
    protected function styleSheetRules(): array
    {
        return [
            'styleSheet' => ['sometimes', 'nullable', 'array:uploadId'],
            'styleSheet.uploadId' => ['required_with:styleSheet', 'integer', $this->uploadedFile(
                'editor.issues.invalidStyleFormat',
                fn (TemporaryFile $file) => str_starts_with($file->file_type, 'text/') && str_ends_with(strtolower($file->original_file_name), '.css'),
            )],
        ];
    }

    /** @param Closure(TemporaryFile): bool $isAccepted */
    private function uploadedFile(string $message, Closure $isAccepted): Closure
    {
        return function (string $attribute, mixed $id, Closure $fail) use ($message, $isAccepted) {
            $upload = app(Uploads::class)->find((int) $id, $this->user());

            if ($upload === null) {
                $fail('validation.exists')->translate();
            } elseif (! $isAccepted($upload)) {
                $fail($message)->translate();
            }
        };
    }
}
