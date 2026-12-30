<?php

namespace Pkp\Core\Support;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Queue\Factory as Queues;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Support\Facades\DB;
use PDO;
use Pkp\Core\Background\TaskHistory;
use Pkp\Core\Models\FailedJob;
use Pkp\Core\Models\InstalledVersion;
use Pkp\Core\Models\ScheduledTask;

/**
 * What an administrator, or whoever helps them, needs to know of the server.
 * Settings are named one by one, so that no password or key gets in by accident.
 */
final readonly class SystemInformation
{
    /** What the application cannot do without. The others are for certain functions. */
    public const array REQUIRED_EXTENSIONS = ['ctype', 'curl', 'dom', 'fileinfo', 'filter', 'gd', 'hash', 'iconv', 'intl', 'json', 'mbstring', 'openssl', 'pdo', 'session', 'simplexml', 'tokenizer', 'xml', 'xmlwriter', 'zip'];

    private const array SETTINGS = [
        'app.env', 'app.debug', 'app.url', 'app.timezone', 'app.locale', 'cache.default', 'session.driver', 'queue.default',
        'mail.default', 'logging.default', 'pkp.sandbox', 'pkp.force_https', 'pkp.trusted_hosts', 'pkp.web_runner.enabled',
        'pkp.queue_in_schedule', 'pkp.oai.enabled',
    ];

    public function __construct(
        private LatestVersion $latest,
        private FilesystemManager $files,
        private Queues $queues,
        private Kernel $console,
    ) {}

    /** @return array<string, mixed> */
    public function all(): array
    {
        return [
            'version' => config('pkp.version'),
            'latestVersion' => $this->latest->get(),
            'isUpdateAvailable' => $this->latest->isNewer(),
            'warnings' => $this->warnings(),
            'versionHistory' => $this->history(),
            'server' => $this->server(),
            'extensions' => $this->extensions(),
            'storage' => $this->storage(),
            'queue' => $this->queue(),
            'schedule' => $this->schedule(),
            'settings' => collect(self::SETTINGS)->mapWithKeys(fn (string $name) => [$name => config($name)])->all(),
        ];
    }

    /**
     * Without worker or cron nothing fails, only no email is sent. The web
     * runner needs neither, and it begins when somebody asks for this page.
     *
     * @return list<string>
     */
    private function warnings(): array
    {
        if (config('pkp.web_runner.enabled') || config('pkp.sandbox')) {
            return [];
        }

        $oldestJob = $this->queues->connection()->creationTimeOfOldestPendingJob();
        $lastTask = ScheduledTask::query()->max('last_started_at') ?? InstalledVersion::current()?->date_installed;

        return array_values(array_filter([
            $oldestJob !== null && $oldestJob < now()->subHour()->timestamp ? __('admin.warning.noWorker') : null,
            // Some tasks run every day.
            $lastTask !== null && now()->subHours(25)->isAfter($lastTask) ? __('admin.warning.noCron') : null,
        ]));
    }

    /** @return list<array{version: string, installedAt: string}> the newest first */
    private function history(): array
    {
        return InstalledVersion::query()->ofApplication()->orderByDesc('date_installed')->orderByDesc('version_id')->get()
            ->map(fn (InstalledVersion $version) => ['version' => $version->number(), 'installedAt' => $version->date_installed->toIso8601String()])
            ->all();
    }

    /** @return array<string, string|null> */
    private function server(): array
    {
        $pdo = DB::connection()->getPdo();

        return [
            'operatingSystem' => PHP_OS_FAMILY.' '.php_uname('r'),
            'webServer' => request()->server('SERVER_SOFTWARE'),
            'php' => PHP_VERSION,
            'database' => DB::connection()->getDriverName().' '.$pdo->getAttribute(PDO::ATTR_SERVER_VERSION),
            'memoryLimit' => ini_get('memory_limit') ?: null,
            'maxExecutionTime' => ini_get('max_execution_time') ?: null,
            'uploadMaxFilesize' => ini_get('upload_max_filesize') ?: null,
            'postMaxSize' => ini_get('post_max_size') ?: null,
        ];
    }

    /** @return array<string, bool> */
    private function extensions(): array
    {
        return collect(self::REQUIRED_EXTENSIONS)->mapWithKeys(fn (string $name) => [$name => extension_loaded($name)])->all();
    }

    /** @return array<string, array{isWritable: bool, freeBytes: float|null}> */
    private function storage(): array
    {
        return collect(['private' => 'local', 'public' => 'public'])
            ->map(function (string $disk) {
                $path = $this->files->disk($disk)->path('');

                return ['isWritable' => is_writable($path), 'freeBytes' => @disk_free_space($path) ?: null];
            })
            ->all();
    }

    /** @return array<string, int|string|null> */
    private function queue(): array
    {
        $queue = $this->queues->connection();
        $oldest = $queue->creationTimeOfOldestPendingJob();

        return [
            'waiting' => $queue->pendingSize(),
            'oldestAt' => $oldest === null ? null : now()->setTimestamp($oldest)->toIso8601String(),
            'failed' => FailedJob::query()->count(),
        ];
    }

    /** @return list<array<string, string|null>> */
    private function schedule(): array
    {
        $this->console->bootstrap();
        $runs = ScheduledTask::all()->keyBy('name');

        return collect(app(Schedule::class)->events())
            ->filter(fn (Event $task) => $task->filtersPass(app()))
            ->map(function (Event $task) use ($runs) {
                $run = $runs->get(TaskHistory::name($task));

                return [
                    'name' => TaskHistory::name($task),
                    'nextRunAt' => $task->nextRunDate()->toIso8601String(),
                    'lastStartedAt' => $run?->last_started_at->toIso8601String(),
                    'lastFinishedAt' => $run?->last_finished_at?->toIso8601String(),
                    'lastError' => $run?->last_error,
                ];
            })
            ->values()->all();
    }
}
