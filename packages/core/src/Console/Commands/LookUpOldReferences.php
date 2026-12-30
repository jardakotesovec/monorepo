<?php

namespace Pkp\Core\Console\Commands;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Pkp\Core\Actions\Publications\LookUpReferences;
use Pkp\Core\Enums\CitationProcessingStatus as Status;
use Pkp\Core\Models\Citation;
use Pkp\Core\Models\Context;

/** References are looked up when they are added. This is for those that were there before, such as those of version 3. */
final class LookUpOldReferences extends ApplicationCommand
{
    protected $signature = 'app:references:lookup
        {context? : Its path, if only the references of one are meant}
        {--submission=* : Only those of these submissions}
        {--unfinished : Also those that failed, and those whose jobs were lost. What is still in the queue is looked up only once}
        {--limit= : Not more than so many, the others when this runs again}
        {--status : Change nothing, only show how far it is}';

    protected $description = 'Find out what the references are that nobody has looked up yet, and show how far this is';

    public function handle(LookUpReferences $lookUp): int
    {
        $path = $this->argument('context');
        $contexts = Context::query()->when($path, fn (Builder $query) => $query->where('path', $path))->orderBy('path')->get();
        $limit = $this->option('limit');

        if ($path !== null && $contexts->isEmpty()) {
            $this->components->error("There is nothing with the path [$path].");

            return self::INVALID;
        }

        $wrong = array_find([...$this->option('submission'), $limit ?? '0'], fn (string $number) => ! ctype_digit($number));

        if ($wrong !== null) {
            $this->components->error("[$wrong] is no number.");

            return self::INVALID;
        }

        $left = $limit === null ? PHP_INT_MAX : (int) $limit;

        foreach ($contexts as $context) {
            $this->components->info($context->path);

            if (! LookUpReferences::isPossibleIn($context)) {
                $this->components->warn('References are not looked up here: the setting for it is off, or this is a sandbox.');
            } elseif (! $this->option('status')) {
                $left -= $queued = $this->queue($context, $lookUp, $left);
                $this->components->twoColumnDetail('Given to the queue', (string) $queued);
            }

            foreach (Status::cases() as $status) {
                if ($count = $this->references($context)->where(fn (Builder $query) => $this->are($query, $status))->count()) {
                    $this->components->twoColumnDetail(Str::headline($status->name), (string) $count);
                }
            }
        }

        return self::SUCCESS;
    }

    private function queue(Context $context, LookUpReferences $lookUp, int $limit): int
    {
        $queued = 0;
        $references = $this->references($context)->where(fn (Builder $query) => $this->option('unfinished')
            ? $query->whereNot(fn (Builder $query) => $query->whereField('processing_status', Status::Processed))
            : $this->are($query, Status::NotProcessed));

        while ($queued < $limit) {
            $some = (clone $references)->where('citation_id', '>', $last ?? 0)->orderBy('citation_id')->limit(min(500, $limit - $queued))->get();

            if ($some->isEmpty()) {
                break;
            }

            $lookUp->start($some);
            $queued += $some->count();
            $last = $some->last()->id;
        }

        return $queued;
    }

    /** @return Builder<Citation> */
    private function references(Context $context): Builder
    {
        return Citation::query()->whereHas('publication', fn (Builder $query) => $query
            ->whereIn('submission_id', $context->submissions()->getQuery()->select('submission_id'))
            ->when($this->option('submission'), fn (Builder $query, array $numbers) => $query->whereIn('submission_id', $numbers)));
    }

    /** @param Builder<Citation> $query */
    private function are(Builder $query, Status $status): void
    {
        $query->whereField('processing_status', $status);

        if ($status === Status::NotProcessed) {
            // Those of version 3.5 and older say nothing.
            $query->orWhereDoesntHave('settingRows', fn (Builder $query) => $query->where('setting_name', 'processingStatus'));
        }
    }
}
