<?php

namespace App\Http\Requests;

use App\Enums\IssueAccess;
use App\Models\Issue;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Fields\Field;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Http\Requests\Concerns\TakesWebsiteFiles;
use Pkp\Core\Identifiers\PublicIdentifiers;
use Pkp\Core\Rules\UnusedPublisherId;
use Pkp\Core\Rules\UrlPath;
use Pkp\Core\Support\CurrentContext;

final class SaveIssueRequest extends ApiRequest
{
    use TakesWebsiteFiles;

    protected const array ATTRIBUTES = ['publicationDate' => 'date_published'];

    /** What an issue can be called by, and what has to be filled in for it. */
    private const array IDENTIFICATION = [
        'show_volume' => ['volume', 'editor.issues.volumeRequired'],
        'show_number' => ['number', 'editor.issues.numberRequired'],
        'show_year' => ['year', 'editor.issues.yearRequired'],
        'show_title' => ['title', 'editor.issues.titleRequired'],
    ];

    public function rules(CurrentContext $journal): array
    {
        return [
            ...$this->fieldRules(Issue::class, only: fn (Field $field) => $field->name !== 'cover_image_alt_text'),
            'volume' => ['nullable', 'integer', 'between:1,32767'],
            'number' => ['nullable', 'string', 'max:40'],
            'year' => ['nullable', 'integer', 'between:1,32767'],
            'showVolume' => ['boolean'],
            'showNumber' => ['boolean'],
            'showYear' => ['boolean'],
            'showTitle' => ['boolean'],
            'urlPath' => ['nullable', new UrlPath, Rule::unique(Issue::class, 'url_path')
                ->where('journal_id', $journal->id())
                ->ignore($this->route('issue'))],
            'publisherId' => ['nullable', 'string', 'max:255', new UnusedPublisherId(PublicIdentifiers::othersOf($this->route('issue') ?? new Issue, $journal->get()))],
            'publicationDate' => ['nullable', 'date_format:Y-m-d'],
            'access' => ['filled', $this->enumRule(IssueAccess::class)],
            'openAccessDate' => ['nullable', 'date_format:Y-m-d'],
            ...$this->imageRules(['coverImage'], $journal->get()->formLocales()),
        ];
    }

    public function messages(): array
    {
        return [
            'volume.between' => __('editor.issues.volumeOutOfRange'),
            'year.between' => __('editor.issues.volumeOutOfRange'),
            'urlPath.unique' => __('publication.urlPath.duplicate'),
        ];
    }

    /** @return list<\Closure> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $issue = $this->result();

            if ($issue->published && $issue->date_published === null) {
                $validator->errors()->add('publicationDate', __('editor.issues.datePublished.requiredWhenPublished'));
            }

            if (! collect(self::IDENTIFICATION)->contains(fn (array $part, string $shown) => $issue->getAttribute($shown))) {
                $validator->errors()->add('showVolume', __('editor.issues.issueIdentificationRequired'));
            }

            foreach (self::IDENTIFICATION as $shown => [$name, $message]) {
                if ($issue->getAttribute($shown) && blank((string) $issue->getAttribute($name))) {
                    $validator->errors()->add($name, __($message));
                }
            }
        }];
    }

    /** What the issue is without its cover. See covers(). */
    public function changes(): array
    {
        $changes = Arr::except(parent::changes(), ['cover_image', 'access']);
        $issue = $this->route('issue');

        if ($access = $this->enumCase(IssueAccess::class, $this->validated('access'))) {
            $changes['access_status'] = $access;
        }

        // The API knows the day only. The time of the publication stays.
        if (isset($changes['date_published']) && $issue?->date_published?->toDateString() === $changes['date_published']) {
            unset($changes['date_published']);
        }

        return $changes;
    }

    /** @return array<string, array{uploadId?: int, altText?: string|null}|null> by language */
    public function covers(): array
    {
        $covers = $this->validated('coverImage', []);

        return $covers ?? array_fill_keys(array_keys($this->route('issue')?->cover_image->all() ?? []), null);
    }

    /** Before the first change: whether readers have to pay follows from the journal. */
    public function newIssue(): Issue
    {
        $journal = app(CurrentContext::class)->get();

        return $journal->issues()->make([
            'published' => false,
            'access_status' => $journal->publishing_mode === PublishingMode::OpenAccess ? IssueAccess::Open : IssueAccess::Subscription,
            'show_volume' => false,
            'show_number' => false,
            'show_year' => false,
            'show_title' => false,
        ])->setRelation('context', $journal);
    }

    private function result(): Issue
    {
        $issue = $this->route('issue');

        return ($issue instanceof Issue ? clone $issue : $this->newIssue())->patch($this->changes());
    }
}
