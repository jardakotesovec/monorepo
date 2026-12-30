<?php

namespace Pkp\Core\Files;

use Illuminate\Support\Str;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use Pkp\Core\Support\Localized;

/** The settings of a context or the site that are files: the logo, the favicon, the style sheet and so on. */
final readonly class WebsiteFiles
{
    /** Fields with an image for each language. */
    public const array IMAGES = ['page_header_logo_image', 'homepage_image', 'favicon', 'context_thumbnail', 'page_header_title_image'];

    public const string STYLE_SHEET = 'style_sheet';

    public function __construct(private PublicFiles $files) {}

    /**
     * Put the uploads that a form names in their place. Call it in the
     * transaction that saves the result; files that are replaced go when it ends.
     *
     * @param  array<string, mixed>  $changes  with ['uploadId' => 5, 'altText' => '…'] for a file
     * @return array<string, mixed> the changes with what is to be stored instead
     */
    public function take(Context|Site $owner, array $changes, User $user): array
    {
        foreach (array_intersect(self::IMAGES, array_keys($changes)) as $field) {
            $images = $owner->getAttribute($field)->all();
            $new = $changes[$field] ?? array_fill_keys(array_keys($images), null);

            foreach ($new as $locale => $image) {
                $new[$locale] = $this->files->replace($owner, $images[$locale] ?? null, $image, Str::camel("{$field}_$locale"), $user);
            }

            $changes[$field] = $new;
        }

        if (array_key_exists(self::STYLE_SHEET, $changes)) {
            $changes[self::STYLE_SHEET] = $this->files->replace($owner, $owner->style_sheet, $changes[self::STYLE_SHEET], Str::camel(self::STYLE_SHEET), $user, 'css');
        }

        return $changes;
    }

    /**
     * For the API.
     *
     * @return array<string, mixed>|null
     */
    public function describe(Context|Site $owner, string $field): ?array
    {
        $value = $owner->getAttribute($field);

        if ($value instanceof Localized) {
            return array_filter(array_map(fn ($image) => $this->files->describe($owner, $image), $value->all()));
        }

        return $this->files->describe($owner, $value);
    }
}
