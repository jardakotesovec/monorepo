<?php

namespace NativeXml\Import;

use Carbon\CarbonInterface;
use NativeXml\Format;
use NativeXml\Identity;
use Pkp\Core\Actions\Publications\SaveReferences;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Context\ContextIdentity;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\ImportExport\Xml\Element;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Publications\VersionNumbers;
use Pkp\Core\Rules\UrlPath;

/** Takes what a version has in every application out of the file. */
final readonly class Publications
{
    public function __construct(
        private Contributors $contributors,
        private Covers $covers,
        private SaveReferences $references,
        private VersionNumbers $versions,
        private ContextIdentity $context,
        private Identity $identity,
    ) {}

    /** What the file says. Whether that can be so here says the application. */
    public static function statusOf(Element $element): PublicationStatus
    {
        return PublicationStatus::tryFrom((int) $element->attribute('status')) ?? PublicationStatus::Queued;
    }

    /** What was scheduled for a day that has passed would go online within the hour, and without a day never. For applications in which only the day counts. */
    public static function statusOn(?CarbonInterface $date, PublicationStatus $status, Session $session): PublicationStatus
    {
        if ($status !== PublicationStatus::Scheduled || $date?->isFuture()) {
            return $status;
        }

        $session->warning('plugins.importexport.native.import.warning.dateHasPassed');

        return PublicationStatus::Queued;
    }

    /**
     * @param  CarbonInterface|null  $otherwise  the date of what is published without one, today if null
     */
    public static function dateOf(Element $element, PublicationStatus $status, ?CarbonInterface $otherwise, Session $session): ?CarbonInterface
    {
        $date = $session->date($element->attribute('date_published'));

        if ($date !== null || $status !== PublicationStatus::Published) {
            return $date;
        }

        $date = $otherwise ?? today();
        $session->warning('plugins.importexport.native.import.warning.dateMissing', ['date' => $date->format('Y-m-d')]);

        return $date;
    }

    /** @param array<string, mixed> $attributes what else it has in this application, with its status, its date and its section */
    public function take(Element $element, Submission $submission, array $attributes, Session $session): Publication
    {
        $locale = $submission->locale;

        $publication = $submission->publications()->make([
            ...$attributes,
            'last_modified' => now(),
            'url_path' => $this->urlPath($element, $submission, $session),
            'publisher_id' => $session->identifiers->publisherId($element),
            'title' => $this->titles($element, $locale),
            'license_url' => $session->valid($element->text('licenseUrl'), ['url:http,https']),
            'copyright_holder' => $element->localized('copyrightHolder', $locale),
            'copyright_year' => $session->number($element->text('copyrightYear'), 9999),
            ...$this->version($element, $submission, $attributes['status'], $session),
        ]);
        $publication->fill($this->identity->read($element, $publication, $locale));

        foreach (Format::TEXTS as $attribute => $name) {
            $publication->$attribute = $element->localized($name, $locale);
        }

        foreach (Format::TERMS as $attribute => [$list, $single]) {
            $publication->$attribute = $this->terms($element, $list, $single, $locale);
        }

        if ($publication->isPublished()) {
            $this->context->giveTo($publication, $session->context);
        }

        $publication->doi()->associate($session->identifiers->doi($element, $session));
        $publication->save();
        $session->identifiers->takeFurther($element, $publication, $session);
        $session->pluginFields->take($element, $publication, $session);

        $this->contributors->take($element, $publication, $session);
        $publication->update(['cover_image' => $this->covers->take(
            $element, "submission_{$submission->id}_{$publication->id}_coverImage", $locale, $session,
        )]);

        foreach ($element->allIn('citations', 'citation') as $position => $citation) {
            $text = trim((string) preg_replace('/\s+/u', ' ', $citation->text));

            if ($text !== '') {
                $this->references->add($publication, $text, $position + 1);
            }
        }

        return $publication;
    }

    /** Files of 3.6 are the first with stages. Those before have one number, which became this when they were upgraded. */
    private function version(Element $element, Submission $submission, PublicationStatus $status, Session $session): array
    {
        $stage = array_find(ApplicationDefinition::current()->versionStages(), fn (VersionStage $stage) => $stage->value === $element->attribute('version_stage'));
        $number = $session->number($element->attribute('version'));

        return match (true) {
            $stage !== null => [
                'version_stage' => $stage,
                'version_major' => $session->number($element->attribute('version_major')) ?? 1,
                'version_minor' => $session->number($element->attribute('version_minor')) ?? 0,
            ],
            $number !== null => ['version_stage' => VersionStage::final(), 'version_major' => $number, 'version_minor' => 0],
            in_array($status, [PublicationStatus::Scheduled, PublicationStatus::Published], true) => $this->versions->next($submission, VersionStage::final(), isMinor: false),
            default => [],
        };
    }

    /**
     * Files of 3.4 to 3.6 have the prefix twice: by itself and in the title.
     *
     * @return array<string, string>
     */
    private function titles(Element $element, string $locale): array
    {
        $titles = $element->localized('title', $locale);

        foreach ($element->localized('prefix', $locale) as $language => $prefix) {
            if (str_starts_with($titles[$language] ?? '', "$prefix ")) {
                $titles[$language] = ltrim(substr($titles[$language], strlen($prefix)));
            }
        }

        return $titles;
    }

    /** All versions of a work can have the same path, other works cannot. */
    private function urlPath(Element $element, Submission $submission, Session $session): ?string
    {
        $path = $session->valid($element->attribute('url_path'), [new UrlPath]);

        $isTaken = $path !== null && Publication::query()
            ->where('url_path', $path)
            ->where('submission_id', '<>', $submission->id)
            ->whereRelation('submission', 'context_id', $session->context->id)
            ->exists();

        if ($isTaken) {
            $session->warning('plugins.importexport.native.import.warning.pathInUse', ['path' => $path]);
        }

        return $isTaken ? null : $path;
    }

    /** @return array<string, list<array{name: string, source: string|null, identifier: string|null}>> by language */
    private function terms(Element $element, string $list, string $single, string $locale): array
    {
        $terms = [];

        foreach ($element->all($list) as $group) {
            foreach ($group->all($single) as $term) {
                // Up to 3.5 it is only the text.
                $name = $term->text('name') ?? $term->value();

                if ($name !== null) {
                    $terms[$group->attribute('locale') ?? $locale][] = ['name' => $name, 'source' => $term->text('source'), 'identifier' => $term->text('identifier')];
                }
            }
        }

        return $terms;
    }
}
