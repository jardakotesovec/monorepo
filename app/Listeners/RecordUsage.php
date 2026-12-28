<?php

namespace App\Listeners;

use App\Events\ContentViewed;
use App\Models\Institution;
use App\Usage\GeoDatabase;
use App\Usage\UsageFiles;
use App\Usage\VisitorHash;
use Illuminate\Http\Request;

use function Illuminate\Support\defer;

/** Writes what readers open into the log of the day. Jobs count it later. */
final readonly class RecordUsage
{
    public function __construct(
        private Request $request,
        private UsageFiles $files,
        private VisitorHash $visitors,
        private GeoDatabase $places,
    ) {}

    public function handle(ContentViewed $event): void
    {
        if ($this->request->header('DNT') === '1' || ! $event->isPublic()) {
            return;
        }

        $ip = (string) $this->request->ip();
        $userAgent = (string) $this->request->userAgent();
        $url = $this->request->url();
        $time = now();

        // The reader does not wait for it.
        defer(fn () => $this->write($event, $ip, $userAgent, $url, $time->toDateTimeString()));
    }

    private function write(ContentViewed $event, string $ip, string $userAgent, string $url, string $time): void
    {
        $place = $this->places->locate($ip, $event->journal);
        $withInstitutions = $event->journal->hasInstitutionStatistics();

        $line = json_encode([
            'time' => $time,
            'ip' => $this->visitors->of($ip),
            'userAgent' => $userAgent,
            'canonicalUrl' => $url,
            'assocType' => $event->type->value,
            'contextId' => $event->journal->id,
            'submissionId' => $event->publication?->submission_id,
            'representationId' => $event->galley?->id,
            'submissionFileId' => $event->file?->id,
            'fileType' => $event->fileType()?->value,
            'country' => $place->country,
            'region' => $place->region,
            'city' => $place->city,
            'institutionIds' => $withInstitutions
                ? Institution::query()->where('context_id', $event->journal->id)->withIp($ip)->pluck('institution_id')->all()
                : [],
            'version' => config('ojs.version'),
            'issueId' => $event->issue?->id,
            'issueGalleyId' => $event->issueGalley?->id,
        ], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);

        $this->files->disk()->makeDirectory(dirname($this->files->today()));
        file_put_contents($this->files->disk()->path($this->files->today()), $line.PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}
