<?php

namespace Pkp\Core\Usage;

use Illuminate\Http\Request;
use Pkp\Core\Enums\UsageFileType;
use Pkp\Core\Models\Institution;

use function Illuminate\Support\defer;

/** Writes what readers open into the log of the day. Jobs count it later. */
final readonly class VisitLog
{
    public function __construct(
        private Request $request,
        private UsageFiles $files,
        private VisitorHash $visitors,
        private GeoDatabase $places,
    ) {}

    public function add(Visit $visit): void
    {
        if ($this->request->header('DNT') === '1') {
            return;
        }

        $ip = (string) $this->request->ip();
        $userAgent = (string) $this->request->userAgent();
        $url = $this->request->url();
        $time = now();

        // The reader does not wait for it.
        defer(fn () => $this->write($visit, $ip, $userAgent, $url, $time->toDateTimeString()));
    }

    private function write(Visit $visit, string $ip, string $userAgent, string $url, string $time): void
    {
        $place = $this->places->locate($ip, $visit->context);

        $line = json_encode([
            'time' => $time,
            'ip' => $this->visitors->of($ip),
            'userAgent' => $userAgent,
            'canonicalUrl' => $url,
            'assocType' => $visit->type,
            'contextId' => $visit->context->id,
            ...$visit->ids,
            'submissionFileId' => $visit->file?->id,
            'fileType' => $visit->file === null ? null : UsageFileType::of($visit->file->loadMissing('file')->file->mimetype)->value,
            'country' => $place->country,
            'region' => $place->region,
            'city' => $place->city,
            'institutionIds' => $visit->context->hasInstitutionStatistics()
                ? Institution::query()->where('context_id', $visit->context->id)->withIp($ip)->pluck('institution_id')->all()
                : [],
            'version' => config('pkp.version'),
        ], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);

        $this->files->disk()->makeDirectory(dirname($this->files->today()));
        file_put_contents($this->files->disk()->path($this->files->today()), $line.PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}
