<?php

namespace NativeXml\Import;

use App\Actions\Publications\SaveReferences;
use App\Enums\PublicationAccess;
use App\Enums\PublicationStatus;
use App\Enums\VersionStage;
use App\ImportExport\Xml\Element;
use App\Journal\JournalIdentity;
use App\Models\Issue;
use App\Models\Publication;
use App\Models\Submission;
use App\Publications\VersionNumbers;
use App\Rules\UrlPath;
use NativeXml\Format;

/** Takes a version of an article out of the file. */
final readonly class Publications
{
    public function __construct(
        private Issues $issues,
        private Contributors $contributors,
        private Covers $covers,
        private SaveReferences $references,
        private VersionNumbers $versions,
        private JournalIdentity $identity,
    ) {}

    /** @param Issue|null $around the issue in which the article is written, if any */
    public function take(Element $element, Submission $submission, ?Issue $around, ArticleFiles $files, Session $session): Publication
    {
        $issue = $this->issue($element, $around, $session);
        $status = $this->status($element, $issue);
        $locale = $submission->locale;

        $publication = $submission->publications()->make([
            'status' => $status,
            'section_id' => $this->section($element, $submission, $session),
            'issue_id' => $issue?->id,
            'access_status' => PublicationAccess::tryFrom((int) $element->attribute('access_status')) ?? PublicationAccess::AsIssue,
            'seq' => is_numeric($seq = $element->attribute('seq')) ? (float) $seq : 0,
            'date_published' => $this->datePublished($element, $status, $issue, $session),
            'last_modified' => now(),
            'url_path' => $this->urlPath($element, $submission, $session),
            'publisher_id' => $session->identifiers->publisherId($element),
            'title' => $this->titles($element, $locale),
            'license_url' => $session->valid($element->text('licenseUrl'), ['url:http,https']),
            'copyright_holder' => $element->localized('copyrightHolder', $locale),
            'copyright_year' => $session->number($element->text('copyrightYear'), 9999),
            'pages' => $element->text('pages'),
            ...Session::journalIdentity($element, $locale),
            ...$this->version($element, $submission, $status),
        ]);

        foreach (Format::TEXTS as $attribute => $name) {
            $publication->$attribute = $element->localized($name, $locale);
        }

        foreach (Format::TERMS as $attribute => [$list, $single]) {
            $publication->$attribute = $this->terms($element, $list, $single, $locale);
        }

        if ($publication->isPublished()) {
            $this->identity->giveTo($publication, $session->journal);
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

        foreach ($element->all('article_galley') as $position => $galley) {
            $this->takeGalley($galley, $position, $publication, $files, $session);
        }

        return $publication;
    }

    private function issue(Element $element, ?Issue $around, Session $session): ?Issue
    {
        $identification = $element->child('issue_identification');

        return match (true) {
            // An empty one says that this version is in no issue, although others are.
            $identification === null => $around,
            Issues::identifies($identification) => $this->issues->forArticle($identification, $session),
            default => null,
        };
    }

    private function status(Element $element, ?Issue $issue): PublicationStatus
    {
        $status = PublicationStatus::tryFrom((int) $element->attribute('status')) ?? PublicationStatus::Queued;

        // What waits for an issue that is out already would wait forever, and without an issue as well.
        return match (true) {
            $status !== PublicationStatus::Scheduled => $status,
            $issue === null => PublicationStatus::Queued,
            $issue->published => PublicationStatus::Published,
            default => $status,
        };
    }

    private function section(Element $element, Submission $submission, Session $session): ?int
    {
        $name = $element->attribute('section_ref');
        $title = (string) array_first($element->localized('title', $submission->locale));

        if ($name === null) {
            $submission->isDraft() || $session->error('plugins.importexport.native.error.missingSection', ['articleTitle' => $title]);

            return null;
        }

        $section = $session->sections->find($name, $session);

        if ($section === null) {
            $session->error('plugins.importexport.native.import.error.sectionNotFound', ['sectionAbbrev' => $name, 'articleTitle' => $title]);
        }

        return $section?->id;
    }

    private function datePublished(Element $element, PublicationStatus $status, ?Issue $issue, Session $session): mixed
    {
        $date = $session->date($element->attribute('date_published'));

        if ($date !== null || $status !== PublicationStatus::Published) {
            return $date;
        }

        $date = $issue->date_published ?? today();
        $session->warning('plugins.importexport.native.import.warning.dateMissing', ['date' => $date->format('Y-m-d')]);

        return $date;
    }

    /** Files of 3.6 are the first with stages. Those before have one number, which became this when they were upgraded. */
    private function version(Element $element, Submission $submission, PublicationStatus $status): array
    {
        $stage = VersionStage::tryFrom($element->attribute('version_stage') ?? '');
        $number = $element->attribute('version');

        return match (true) {
            $stage !== null => [
                'version_stage' => $stage,
                'version_major' => (int) ($element->attribute('version_major') ?? 1),
                'version_minor' => (int) $element->attribute('version_minor'),
            ],
            $number !== null && ctype_digit($number) => ['version_stage' => VersionStage::VersionOfRecord, 'version_major' => (int) $number, 'version_minor' => 0],
            $status === PublicationStatus::Published => $this->versions->next($submission, VersionStage::VersionOfRecord, isMinor: false),
            default => [],
        };
    }

    /**
     * Files of OJS 3.4 to 3.6 have the prefix twice: by itself and in the title.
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

    /** All versions of an article can have the same path, other articles cannot. */
    private function urlPath(Element $element, Submission $submission, Session $session): ?string
    {
        $path = $session->valid($element->attribute('url_path'), [new UrlPath]);

        $isTaken = $path !== null && Publication::query()
            ->where('url_path', $path)
            ->where('submission_id', '<>', $submission->id)
            ->whereRelation('submission', 'context_id', $session->journal->id)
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

    private function takeGalley(Element $element, int $position, Publication $publication, ArticleFiles $files, Session $session): void
    {
        $locale = $element->attribute('locale') ?? $publication->submission->locale;
        $names = $element->localized('name', $locale);
        $path = $session->valid($element->attribute('url_path'), [new UrlPath]);

        if ($path !== null && $publication->galleys()->where('url_path', $path)->exists()) {
            $session->warning('plugins.importexport.native.import.warning.pathInUse', ['path' => $path]);
            $path = null;
        }

        $galley = $publication->galleys()->make([
            'label' => $names[$locale] ?? array_first($names) ?? '',
            'locale' => $locale,
            'url_path' => $path,
            'is_approved' => Session::isTrue($element->attribute('approved')),
            'seq' => is_numeric($seq = $element->text('seq')) ? (float) $seq : $position,
            'remote_url' => $session->valid($element->child('remote')?->attribute('src'), ['url:http,https']),
            'publisher_id' => $session->identifiers->publisherId($element),
        ]);
        $galley->doi()->associate($session->identifiers->doi($element, $session));
        $galley->save();
        $session->identifiers->takeFurther($element, $galley, $session);
        $session->pluginFields->take($element, $galley, $session);

        $file = $element->child('submission_file_ref')?->attribute('id');

        if ($file !== null && ! $galley->isRemote()) {
            $files->giveTo($galley, $file);
        }
    }
}
