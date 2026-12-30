<?php

namespace App\Onix;

use App\Models\IdentificationCode;
use App\Models\PublicationFormat;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Publications\WorkMetadata;
use Pkp\Core\Support\Localized;

/**
 * A publication format on its way into a file. What was typed in before there were checks can be anything, so all codes, numbers
 * and addresses go through here, and what ONIX does not allow is left out.
 */
final class Product
{
    private const string DOI = '06';

    /** The schema allows less than there is. */
    private const string EMAIL = '/^\w+([-+.\']\w+)*@\w+([-.]\w+)*\.\w+([-.]\w+)*$/D';

    public readonly Publication $publication;

    public readonly Submission $book;

    public readonly Press $press;

    /** That of the book. Texts are in it if they can be. */
    public readonly string $locale;

    /** @var array<string, string> */
    private array $leftOut = [];

    public function __construct(public readonly PublicationFormat $format, private readonly CodeLists $codes)
    {
        $this->publication = $format->publication;
        $this->book = $this->publication->submission;
        $this->press = $this->book->context;
        $this->locale = $this->book->locale;
    }

    /** @return array<string, string> the name of the message by its text */
    public function leftOut(): array
    {
        return $this->leftOut;
    }

    /**
     * @param  string  $why  sentence with the name of the format
     * @param  array<string, string>  $what  that it names besides
     */
    public function leaveOut(string $why, array $what = []): null
    {
        $this->leftOut[__($why, ['format' => (string) $this->format->name, ...$what])] = $why;

        return null;
    }

    /** @param string $element for what it is meant, to name it if it is left out */
    public function code(string $element, CodeList $list, ?string $code): ?string
    {
        return $this->check($element, $code, fn (string $code) => $this->codes->has($list, $code));
    }

    /**
     * @param  list<string>|null  $codes
     * @return string|null with spaces between them
     */
    public function codes(string $element, CodeList $list, ?array $codes): ?string
    {
        return implode(' ', array_filter(array_map(fn (string $code) => $this->code($element, $list, $code), $codes ?? []))) ?: null;
    }

    /** Also one that is not to be written, because zero says nothing. */
    public function number(string $element, int|float|string|null $number, float $highest = INF): ?string
    {
        $number = $this->check($element, $number, fn (string $number) => preg_match('/^(\d+(\.\d*)?|\.\d+)$/D', $number) === 1 && (float) $number <= $highest);

        return (float) $number > 0 ? $number : null;
    }

    public function email(?string $address): ?string
    {
        return $this->check('EmailAddress', $address, fn (string $address) => preg_match(self::EMAIL, $address) === 1);
    }

    public function website(string $role, ?string $address): array
    {
        $address = $this->check('WebsiteLink', $address, fn (string $address) => filter_var($address, FILTER_VALIDATE_URL) !== false);

        return $address === null ? [] : ['WebsiteRole' => $role, 'WebsiteLink' => $address];
    }

    /** Where the book is read. */
    public function address(): string
    {
        return url()->forAnyLanguage($this->publication->url(...));
    }

    /** That of the press. */
    public function home(): string
    {
        return url()->forAnyLanguage(fn () => url($this->press->path));
    }

    /** Plain text in the language of the book, or in another one if there is none in it. */
    public function text(?Localized $texts): string
    {
        return WorkMetadata::plain($texts?->best($this->locale));
    }

    /**
     * By which others know a format, e.g. its ISBN and its DOI.
     *
     * @return list<array<string, string>>
     */
    public function identifiersOf(PublicationFormat $format): array
    {
        $doi = $this->press->enable_dois ? $format->doi?->doi : null;
        $codes = $format->identificationCodes
            ->reject(fn (IdentificationCode $code) => blank($code->value) || ($code->code === self::DOI && $doi !== null))
            ->map(fn (IdentificationCode $code) => ['ProductIDType' => $this->code('ProductIDType', CodeList::IdentificationCodeTypes, $code->code), 'IDValue' => $code->value])
            ->filter(fn (array $code) => $code['ProductIDType'] !== null);

        return [...$codes->values(), ...$doi === null ? [] : [['ProductIDType' => self::DOI, 'IDValue' => $doi]]];
    }

    /** @param callable(string): bool $isAllowed */
    private function check(string $element, int|float|string|null $value, callable $isAllowed): ?string
    {
        $value = trim((string) $value);

        return match (true) {
            $value === '' => null,
            $isAllowed($value) => $value,
            default => $this->leaveOut('onix.leftOut.value', ['element' => $element, 'value' => $value]),
        };
    }
}
