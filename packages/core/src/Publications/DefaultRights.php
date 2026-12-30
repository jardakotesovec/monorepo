<?php

namespace Pkp\Core\Publications;

use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;

/** Copyright and licence as the context sets them for its articles. An editor can enter others for one version. */
final readonly class DefaultRights
{
    public function __construct(private Release $release) {}

    /** A version that gets them when it is published. */
    public const array NONE = ['copyright_holder' => null, 'copyright_year' => null, 'license_url' => null];

    /** @return array{copyright_holder: array<string, string>, copyright_year: int|null, license_url: string|null} */
    public function of(Publication $publication): array
    {
        $context = $publication->submission->context;

        return [
            'copyright_holder' => match ($context->copyright_holder_type) {
                'author' => [$context->primary_locale => $this->authors($publication, $context->primary_locale)],
                'other' => $context->copyright_holder_other->all(),
                default => $context->name->all(),
            },
            'copyright_year' => $this->release->copyrightDate($publication)?->year,
            'license_url' => $context->license_url ?: null,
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
}
