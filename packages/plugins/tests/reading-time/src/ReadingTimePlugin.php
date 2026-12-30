<?php

namespace ReadingTime;

use Pkp\Core\Events\PublicationPublished;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Publication;
use Pkp\Core\Plugins\Plugin;
use Pkp\Core\Queries\WorkPage;

/** How long it takes to read a work: an article, a book or a preprint. */
final class ReadingTimePlugin extends Plugin
{
    public static function settings(): array
    {
        return [
            Field::boolean('is_shown')->default(true)
                ->label('plugins.readingTime.settings.isShown'),
        ];
    }

    public function boot(): void
    {
        $this->addFields(Publication::class, Field::string('reading_time')->rules('max:100'));
        $this->listen(PublicationPublished::class, LogReadingTime::class);
        $this->fill('work.sidebar', view: 'reading-time::reading-time', data: fn (WorkPage $work) => $this->dataFor($work->publication));
    }

    /** @return array{readingTime: string}|null */
    private function dataFor(Publication $publication): ?array
    {
        $readingTime = $publication->getAttribute('reading_time');

        return $this->setting('is_shown') && filled($readingTime) ? ['readingTime' => $readingTime] : null;
    }
}
