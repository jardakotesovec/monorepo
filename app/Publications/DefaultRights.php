<?php

namespace App\Publications;

use App\Models\Contributor;
use App\Models\Publication;

/** Copyright and licence as the journal sets them for its articles. An editor can enter others for one version. */
final readonly class DefaultRights
{
    /** A version that gets them when it is published. */
    public const array NONE = ['copyright_holder' => null, 'copyright_year' => null, 'license_url' => null];

    /** @return array{copyright_holder: array<string, string>, copyright_year: int|null, license_url: string|null} */
    public function of(Publication $publication): array
    {
        $journal = $publication->submission->journal;

        return [
            'copyright_holder' => match ($journal->copyright_holder_type) {
                'author' => [$journal->primary_locale => $this->authors($publication, $journal->primary_locale)],
                'other' => $journal->copyright_holder_other->all(),
                default => $journal->name->all(),
            },
            'copyright_year' => $this->year($publication, $journal->copyright_year_basis === 'issue'),
            'license_url' => $journal->license_url ?: null,
        ];
    }

    /**
     * Those that the version does not have yet.
     *
     * @return array<string, mixed>
     */
    public function missing(Publication $publication): array
    {
        return array_filter(
            $this->of($publication),
            fn (string $name) => blank($name === 'copyright_holder' ? $publication->copyright_holder->all() : $publication->getAttribute($name)),
            ARRAY_FILTER_USE_KEY,
        );
    }

    private function authors(Publication $publication, string $locale): string
    {
        return $publication->contributors
            ->map(fn (Contributor $contributor) => $contributor->name($locale))
            ->filter()
            ->implode(__('common.commaListSeparator', locale: $locale));
    }

    /** Null as long as there is no date. */
    private function year(Publication $publication, bool $ofIssue): ?int
    {
        return ($ofIssue ? $publication->issue?->date_published?->year : null) ?? $publication->date_published?->year;
    }
}
