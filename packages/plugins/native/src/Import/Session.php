<?php

namespace NativeXml\Import;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use NativeXml\Format;
use NativeXml\PluginFields;
use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\ImportExport\Run;
use Pkp\Core\ImportExport\Xml\Element;
use Pkp\Core\ImportExport\Xml\RecordReader;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ContributorRole;
use Pkp\Core\Models\User;

/** The import of one file: where it goes, whose it is, and where in the file it is just now. */
final class Session
{
    /** What messages are about at the moment, e.g. 'Preprint "On moss"'. */
    public ?string $place = null;

    public readonly Context $context;

    /** @var array<string, Contributor> those of the present version, by their number in the file */
    public array $contributors = [];

    /** Who does it. Null for a command without a user. */
    public readonly ?User $actor;

    /** @var Collection<int, ContributorRole>|null */
    private ?Collection $contributorRoles = null;

    /** @param array<string, list<string>> $elements what can be in an element, see Format::ELEMENTS */
    public function __construct(
        public readonly Run $run,
        public readonly RecordReader $reader,
        private readonly array $elements,
        public readonly Identifiers $identifiers,
        public readonly PluginFields $pluginFields,
        public readonly Sections $sections,
    ) {
        $this->context = $run->context;
        $this->actor = $run->user;
    }

    /** @return Collection<int, ContributorRole> of the context */
    public function contributorRoles(): Collection
    {
        return $this->contributorRoles ??= $this->context->contributorRoles()->orderBy('contributor_role_id')->get();
    }

    /** What a number of a contributor role means in the context that the file is from, if the file says it. */
    public function meaningOfRole(int $number): ?ContributorRoleType
    {
        return preg_match("/(?:^| )$number=([A-Z_]+)(?: |$)/", $this->reader->instruction(Format::ROLES) ?? '', $match) === 1
            ? ContributorRoleType::tryFrom($match[1])
            : null;
    }

    /** @param array<string, mixed> $values */
    public function error(string $key, array $values = []): void
    {
        $this->run->report->error(__($key, $values), $this->place);
    }

    /** @param array<string, mixed> $values */
    public function warning(string $key, array $values = []): void
    {
        $this->run->report->warning(__($key, $values), $this->place);
    }

    /**
     * About something that the import did besides, see Report::warnIfDone().
     *
     * @param  array<string, mixed>  $values
     */
    public function warnIfDone(string $key, array $values = []): void
    {
        $this->run->report->warnIfDone(__($key, $values), $this->place);
    }

    /** Elements that the format does not have are left out. What is in the wrong place or misspelt would go missing without a word. */
    public function reportUnknown(Element $element): void
    {
        $known = $this->elements[$element->name] ?? [];

        foreach ($known === ['*'] ? [] : $element->children as $child) {
            if (in_array($child->name, $known, true)) {
                $this->reportUnknown($child);
            } else {
                $this->warning('plugins.importexport.common.error.unknownElement', ['param' => $child->name]);
            }
        }
    }

    /** A day as the format has it. Anything else is left out and reported. */
    public function date(?string $value): ?CarbonImmutable
    {
        if ($value === null) {
            return null;
        }

        // Some programs write the time as well.
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[T ].*)?$/s', $value, $match) && checkdate((int) $match[2], (int) $match[3], (int) $match[1])) {
            return CarbonImmutable::create((int) $match[1], (int) $match[2], (int) $match[3]);
        }

        $this->warning('plugins.importexport.native.import.warning.invalidValue', ['value' => $value]);

        return null;
    }

    /**
     * The value if it fits the rules that hold in the forms, otherwise null with a warning.
     *
     * @param  list<string|ValidationRule>  $rules
     */
    public function valid(?string $value, array $rules): ?string
    {
        if ($value === null || Validator::make(['value' => $value], ['value' => $rules])->passes()) {
            return $value;
        }

        $this->warning('plugins.importexport.native.import.warning.invalidValue', ['value' => $value]);

        return null;
    }

    /** A small number, e.g. a year. */
    public function number(?string $value, int $max = 32767): ?int
    {
        return $value === null || $this->valid($value, ['integer', 'min:0', "max:$max"]) === null ? null : (int) $value;
    }

    /** The place of something among others, which can be between two numbers. */
    public static function seq(?string $value, int $otherwise): float
    {
        return is_numeric($value) && abs((float) $value) < 1e9 ? (float) $value : $otherwise;
    }

    /** "true" and "1" are both in use. */
    public static function isTrue(?string $value): bool
    {
        return in_array($value, ['true', '1'], true);
    }
}
