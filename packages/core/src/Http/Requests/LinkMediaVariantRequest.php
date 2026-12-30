<?php

namespace Pkp\Core\Http\Requests;

use Illuminate\Validation\Validator;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Models\SubmissionFile;

final class LinkMediaVariantRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['variantFileId' => ['present', 'nullable', 'integer']];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            $file = $this->route('file');
            $variant = $this->variant();

            $error = match (true) {
                $file->file_stage !== FileStage::Media => 'targetNotMediaFile',
                $validator->errors()->isNotEmpty(), $this->input('variantFileId') === null => null,
                $variant === null => 'targetNotInSubmission',
                $variant->is($file) => 'cannotLinkToSelf',
                // The same publication, not only the same submission.
                $variant->file_stage !== FileStage::Media, $variant->assoc_id !== $file->assoc_id => 'targetNotMediaFile',
                $file->variant_type === null, $variant->variant_type === null => 'variantTypeRequired',
                $variant->variant_type === $file->variant_type => 'cannotLinkSameVariantType',
                $variant->genre_id !== $file->genre_id => 'cannotLinkDifferentGenres',
                ! $file->genre?->supports_file_variants => 'genreWithoutVariants',
                default => null,
            };

            if ($error !== null) {
                $validator->errors()->add('variantFileId', __("api.submissionFiles.422.$error"));
            }
        }];
    }

    public function variant(): ?SubmissionFile
    {
        $id = $this->integer('variantFileId');

        return $id === 0 ? null : once(fn () => $this->route('submission')->files()->find($id));
    }
}
