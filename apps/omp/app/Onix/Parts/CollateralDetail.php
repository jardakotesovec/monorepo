<?php

namespace App\Onix\Parts;

use App\Onix\Product;
use Illuminate\Support\Str;
use Pkp\Core\Files\PublicFiles;

/** What helps to sell it: the abstract, whole and as its beginning, and the cover. */
final readonly class CollateralDetail
{
    private const string FOR_EVERYBODY = '00';

    private const int SHORT = 250;

    public function __construct(private PublicFiles $files) {}

    /** @return array<string, mixed> */
    public function of(Product $product): array
    {
        $abstract = Str::squish($product->text($product->publication->abstract));
        $cover = $this->files->url($product->press, $product->publication->cover_image->best($product->locale));

        return [
            'TextContent' => $abstract === '' ? [] : [
                ['TextType' => '02', 'ContentAudience' => self::FOR_EVERYBODY, 'Text' => mb_substr($abstract, 0, self::SHORT)],
                ['TextType' => '03', 'ContentAudience' => self::FOR_EVERYBODY, 'Text' => $abstract],
            ],
            'SupportingResource' => $cover === null ? [] : [
                'ResourceContentType' => '01',
                'ContentAudience' => self::FOR_EVERYBODY,
                'ResourceMode' => '03',
                'ResourceVersion' => ['ResourceForm' => '01', 'ResourceLink' => $cover],
            ],
        ];
    }
}
