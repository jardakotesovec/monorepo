<?php

namespace App\Models;

use App\Enums\FileStage;
use App\Enums\MediaVariant;
use App\Fields\Field;
use App\Files\MimeType;
use App\Models\Concerns\HasSettings;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** A file of a submission in one file stage, with its metadata and revisions. */
final class SubmissionFile extends Model
{
    use HasFactory, HasSettings;

    public $timestamps = true;

    protected $primaryKey = 'submission_file_id';

    protected static function booted(): void
    {
        // The revisions are the complete history, the present file included.
        self::saved(function (self $submissionFile) {
            if ($submissionFile->wasRecentlyCreated || $submissionFile->wasChanged('file_id')) {
                $submissionFile->revisions()->firstOrCreate(['file_id' => $submissionFile->file_id]);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'file_stage' => FileStage::class,
            'viewable' => 'boolean',
            'variant_type' => MediaVariant::class,
        ];
    }

    public static function fields(): array
    {
        return [
            Field::string('name')->localized()->rules('required', 'max:255')->description('Name of the file for people and for downloads.'),

            // Supplementary files
            Field::string('description')->localized(),
            Field::string('creator')->localized(),
            Field::string('publisher')->localized(),
            Field::string('source')->localized(),
            Field::string('sponsor')->localized(),
            Field::string('subject')->localized(),
            Field::string('creation_date')->storedAs('dateCreated')->description('When the content was created, as free text.'),
            Field::string('language'),

            // Artwork
            Field::string('caption'),
            Field::string('credit'),
            Field::string('copyright_owner'),
            Field::string('terms')->description('Under which conditions the artwork may be used.'),

            Field::string('summary_of_changes')->description('What the author changed in this revision.'),
            Field::string('publisher_id')->storedAs('pub-id::publisher-id')->readOnly(),
        ];
    }

    #[Scope]
    protected function inStage(Builder $query, FileStage ...$stages): void
    {
        $query->whereIn('file_stage', $stages);
    }

    /** @return BelongsTo<Submission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class, 'submission_id');
    }

    /** @return BelongsTo<StoredFile, $this> */
    public function file(): BelongsTo
    {
        return $this->belongsTo(StoredFile::class, 'file_id');
    }

    /**
     * Newest first.
     *
     * @return HasMany<SubmissionFileRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(SubmissionFileRevision::class, 'submission_file_id')->orderByDesc('revision_id');
    }

    /** @return BelongsTo<Genre, $this> */
    public function genre(): BelongsTo
    {
        return $this->belongsTo(Genre::class, 'genre_id');
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploader_user_id');
    }

    /**
     * What the file is attached to: a galley, review round, review, note or
     * publication, and for dependent files another submission file.
     *
     * @return MorphTo<\Illuminate\Database\Eloquent\Model, $this>
     */
    public function owner(): MorphTo
    {
        return $this->morphTo('owner', 'assoc_type', 'assoc_id');
    }

    /** @return MorphMany<self, $this> */
    public function dependentFiles(): MorphMany
    {
        return $this->morphMany(self::class, 'owner', 'assoc_type', 'assoc_id')->where('file_stage', FileStage::Dependent);
    }

    /**
     * The file of an earlier stage that this one was copied from.
     *
     * @return BelongsTo<self, $this>
     */
    public function sourceFile(): BelongsTo
    {
        return $this->belongsTo(self::class, 'source_submission_file_id');
    }

    /** @return HasMany<self, $this> */
    public function copies(): HasMany
    {
        return $this->hasMany(self::class, 'source_submission_file_id');
    }

    /** @return BelongsTo<VariantGroup, $this> */
    public function variantGroup(): BelongsTo
    {
        return $this->belongsTo(VariantGroup::class, 'variant_group_id');
    }

    /** @return HasMany<Galley, $this> */
    public function galleys(): HasMany
    {
        return $this->hasMany(Galley::class, 'submission_file_id');
    }

    /** @return BelongsToMany<ReviewRound, $this> */
    public function reviewRounds(): BelongsToMany
    {
        return $this->belongsToMany(ReviewRound::class, 'review_round_files', 'submission_file_id', 'review_round_id')
            ->withPivot('submission_id', 'stage_id');
    }

    /**
     * The reviews in which the reviewer gets to see this file.
     *
     * @return BelongsToMany<ReviewAssignment, $this>
     */
    public function reviewAssignments(): BelongsToMany
    {
        return $this->belongsToMany(ReviewAssignment::class, 'review_files', 'submission_file_id', 'review_id');
    }

    /**
     * Notes that editors left on the file itself.
     *
     * @return MorphMany<Note, $this>
     */
    public function notes(): MorphMany
    {
        return $this->morphMany(Note::class, 'owner', 'assoc_type', 'assoc_id');
    }

    /** @return MorphMany<EventLogEntry, $this> */
    public function eventLog(): MorphMany
    {
        return $this->morphMany(EventLogEntry::class, 'owner', 'assoc_type', 'assoc_id');
    }

    /** Only markup refers to other files, and the text of the editor. */
    public function supportsDependentFiles(): bool
    {
        return $this->file_stage === FileStage::BodyText || ! in_array($this->file_stage, [FileStage::Dependent, FileStage::Discussion], true)
            && ($this->file->mimetype === 'text/html' || MimeType::isXml($this->file->mimetype));
    }
}
