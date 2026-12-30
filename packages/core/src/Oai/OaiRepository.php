<?php

namespace Pkp\Core\Oai;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Extensions\Contracts\OaiFormat;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\OaiResumptionToken;
use Pkp\Core\Models\Site;
use Pkp\Core\Publications\WorkMetadata;
use Pkp\Core\Support\LocalePreference;
use Pkp\Core\Xml\XmlBuilder;

/**
 * Answers harvesters with version 2.0 of the OAI-PMH protocol, for one context
 * or for the whole site. https://www.openarchives.org/OAI/openarchivesprotocol.html
 */
final class OaiRepository
{
    private const string TIME = 'Y-m-d\TH:i:s\Z';

    /** Headers without metadata are cheap. */
    private const int IDENTIFIERS_PER_PAGE = 500;

    private readonly OaiRecords $records;

    private XmlBuilder $xml;

    /** @param Context|null $context the address asked is the one of this context */
    public function __construct(
        private readonly ApplicationDefinition $application,
        private readonly OaiSource $source,
        private readonly OaiFormats $formats,
        private readonly ?Context $context,
        private readonly string $address,
    ) {
        $this->records = new OaiRecords($source, $context);
    }

    public function answer(Request $request): string
    {
        try {
            $asked = OaiRequest::from($request);

            return $this->document(['verb' => $asked->verb, ...$asked->arguments], fn () => $this->{lcfirst($asked->verb)}($asked));
        } catch (OaiException $exception) {
            // What was not understood is not repeated.
            $arguments = isset($asked) && $exception->error !== 'badArgument' ? ['verb' => $asked->verb, ...$asked->arguments] : [];

            return $this->document($arguments, fn () => $this->xml->leaf('error', $exception->getMessage(), ['code' => $exception->error]));
        }
    }

    /** @param array<string, string> $arguments of the request */
    private function document(array $arguments, Closure $content): string
    {
        $this->xml = new XmlBuilder()->instruction('xml-stylesheet', 'type="text/xsl" href="'.route('site.oai.style').'"');

        return $this->xml->group('OAI-PMH', [
            'xmlns' => 'http://www.openarchives.org/OAI/2.0/',
            'xmlns:xsi' => 'http://www.w3.org/2001/XMLSchema-instance',
            'xsi:schemaLocation' => 'http://www.openarchives.org/OAI/2.0/ http://www.openarchives.org/OAI/2.0/OAI-PMH.xsd',
        ], function () use ($arguments, $content) {
            $this->xml
                ->leaf('responseDate', $this->time(CarbonImmutable::now()))
                ->leaf('request', $this->address, $arguments);
            $content();
        })->toString();
    }

    // Verbs

    private function identify(): void
    {
        $site = Site::current();
        $email = $this->context?->contact_email ?: $site->contact_email->best();

        $this->xml->group('Identify', [], fn () => $this->xml
            ->required('repositoryName', WorkMetadata::plain($this->context ? OaiSets::nameOf($this->context, $this->context) : (string) $site->title->best()))
            ->leaf('baseURL', $this->address)
            ->leaf('protocolVersion', '2.0')
            ->required('adminEmail', (string) $email)
            ->leaf('earliestDatestamp', $this->time($this->records->earliest()))
            ->leaf('deletedRecord', 'persistent')
            ->leaf('granularity', 'YYYY-MM-DDThh:mm:ssZ')
            ->group('description', [], fn () => $this->xml->group('oai-identifier', [
                'xmlns' => 'http://www.openarchives.org/OAI/2.0/oai-identifier',
                'xsi:schemaLocation' => 'http://www.openarchives.org/OAI/2.0/oai-identifier http://www.openarchives.org/OAI/2.0/oai-identifier.xsd',
            ], fn () => $this->xml
                ->leaf('scheme', 'oai')
                ->leaf('repositoryIdentifier', config('pkp.oai.repository_id'))
                ->leaf('delimiter', ':')
                ->leaf('sampleIdentifier', new OaiIdentifier($this->source->names()->record, 1))))
            // Directories of repositories and PKP itself recognize the application by it.
            ->group('description', [], fn () => $this->xml->group('toolkit', [
                'xmlns' => 'http://oai.dlib.vt.edu/OAI/metadata/toolkit',
                'xsi:schemaLocation' => 'http://oai.dlib.vt.edu/OAI/metadata/toolkit http://oai.dlib.vt.edu/OAI/metadata/toolkit.xsd',
            ], fn () => $this->xml
                ->leaf('title', $this->application->name())
                ->group('author', [], fn () => $this->xml->leaf('name', 'Public Knowledge Project')->leaf('email', 'pkp.contact@gmail.com'))
                ->leaf('version', config('pkp.version'))
                ->leaf('URL', $this->application->homepage()))));
    }

    private function listMetadataFormats(OaiRequest $request): void
    {
        $formats = $this->formats->all();

        if ($identifier = $request->get('identifier')) {
            $name = $this->identifier($identifier) ?? throw OaiException::unknownId();
            $record = $this->records->find($name) ?? throw OaiException::unknownId();
            // What is deleted has no metadata in any of them.
            $formats = array_filter($formats, fn (OaiFormat $format) => ! $record->isDeleted() && $format->supports($record));
        }

        if ($formats === []) {
            throw new OaiException('noMetadataFormats', 'No metadata formats are available');
        }

        $this->xml->group('ListMetadataFormats', [], function () use ($formats) {
            foreach ($formats as $format) {
                $this->xml->group('metadataFormat', [], fn () => $this->xml
                    ->leaf('metadataPrefix', $format->prefix())
                    ->leaf('schema', $format->schema())
                    ->leaf('metadataNamespace', $format->namespace()));
            }
        });
    }

    private function listSets(OaiRequest $request): void
    {
        $list = OaiList::start($request, $this->context);
        $sets = OaiSets::all($this->context, $this->source->names()->sets);
        $page = $sets->slice($list->position, config('pkp.oai.max_records'));

        if ($page->isEmpty()) {
            throw $list->position > 0 ? OaiException::badToken() : new OaiException('noSetHierarchy', 'This repository does not support sets');
        }

        $list->total = $sets->count();
        $position = $list->position + $page->count();

        $this->xml->group('ListSets', [], function () use ($list, $sets, $page, $position) {
            foreach ($page as $set => $name) {
                $this->xml->group('set', [], fn () => $this->xml->leaf('setSpec', $set)->leaf('setName', WorkMetadata::plain($name) ?: $set));
            }

            $this->end($list, $position < $sets->count() ? $list->tokenAfter(['live', $position], $position) : null);
        });
    }

    private function getRecord(OaiRequest $request): void
    {
        $format = $this->formats->get($request->get('metadataPrefix'));
        $identifier = $this->identifier($request->get('identifier')) ?? throw OaiException::badArgument('Identifier is not in a valid format');
        $record = $this->records->find($identifier, $format->relations()) ?? throw OaiException::unknownId();

        if (! $record->isDeleted() && ! $format->supports($record)) {
            throw OaiException::unknownFormat();
        }

        $this->xml->group('GetRecord', [], fn () => $this->record($record, $format));
    }

    private function listIdentifiers(OaiRequest $request): void
    {
        $this->list($request, self::IDENTIFIERS_PER_PAGE, fn (OaiRecord $record) => $this->header($record));
    }

    private function listRecords(OaiRequest $request): void
    {
        $this->list($request, config('pkp.oai.max_records'), fn (OaiRecord $record, OaiFormat $format) => $this->record($record, $format));
    }

    /** @param callable(OaiRecord, OaiFormat): void $write */
    private function list(OaiRequest $request, int $size, callable $write): void
    {
        $list = OaiList::start($request, $this->context);
        $format = $this->formats->get((string) $list->prefix);
        $list->total ??= $this->records->count($list->filter);
        $position = $list->position;

        // A page without any record is not allowed, so go on until there is one.
        do {
            $page = $this->records->page($list->filter, $list->after, $size, $format->relations());
            $position += $page->count();
            $list->after = ($last = $page->last()) ? [$last->isDeleted() ? 'deleted' : 'live', $last->key] : $list->after;
            $records = $page->filter(fn (OaiRecord $record) => $record->isDeleted() || $format->supports($record));
        } while ($records->isEmpty() && $page->count() === $size);

        if ($records->isEmpty()) {
            throw OaiException::noRecords();
        }

        $hasMore = $page->count() === $size && $this->records->page($list->filter, $list->after, 1)->isNotEmpty();

        $this->xml->group($request->verb, [], function () use ($list, $records, $write, $format, $hasMore, $position) {
            $records->each(fn (OaiRecord $record) => $write($record, $format));
            $this->end($list, $hasMore ? $list->tokenAfter($list->after, $position) : null);
        });
    }

    private function identifier(string $identifier): ?OaiIdentifier
    {
        return OaiIdentifier::parse($identifier, $this->source->names()->record);
    }

    // Parts of an answer

    private function header(OaiRecord $record): void
    {
        $this->xml->group('header', ['status' => $record->isDeleted() ? 'deleted' : null], function () use ($record) {
            $this->xml->leaf('identifier', $record->identifier)->leaf('datestamp', $this->time($record->changed));

            foreach ($record->sets as $set) {
                $this->xml->leaf('setSpec', $set);
            }
        });
    }

    private function record(OaiRecord $record, OaiFormat $format): void
    {
        $this->xml->group('record', [], function () use ($record, $format) {
            $this->header($record);

            if (! $record->isDeleted()) {
                $this->xml->group('metadata', [], fn () => $this->inLanguageOf($record, fn () => $format->write($this->xml, $record)));
            }
        });
    }

    /** The last page of a list in several pages has an empty token. */
    private function end(OaiList $list, ?OaiResumptionToken $token): void
    {
        if ($token === null && $list->position === 0) {
            return;
        }

        $this->xml->required('resumptionToken', $token->token ?? '', [
            ...($token ? ['expirationDate' => $this->time($token->expire->toImmutable())] : []),
            'completeListSize' => (string) $list->total,
            'cursor' => (string) $list->position,
        ]);
    }

    private function time(CarbonImmutable $time): string
    {
        return $time->utc()->format(self::TIME);
    }

    /** So the answer does not depend on who asks. */
    private function inLanguageOf(OaiRecord $record, callable $callback): void
    {
        $before = app()->getLocale();
        app()->setLocale($record->work()->submission->locale);
        app(LocalePreference::class)->useContextLocale($record->work()->submission->context->primary_locale);

        try {
            $callback();
        } finally {
            app()->setLocale($before);
        }
    }
}
