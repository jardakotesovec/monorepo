<?php

namespace Pkp\Core\Tasks;

use Carbon\CarbonInterface;
use Pkp\Core\Enums\EditorialTaskType;
use Pkp\Core\Models\LibraryFile;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\TemporaryFile;

/** A new task or discussion, as somebody has written it. */
final readonly class TaskInput
{
    /**
     * @param  string  $text  the first message, as HTML
     * @param  list<int>  $participantIds
     * @param  CarbonInterface|null  $dueDate  for a task
     * @param  int|null  $responsibleId  for a task: the participant who has to do it
     * @param  list<TemporaryFile|SubmissionFile|LibraryFile>  $files  attached to the first message; those that are kept elsewhere are copied
     */
    public function __construct(
        public string $title,
        public string $text,
        public array $participantIds = [],
        public EditorialTaskType $type = EditorialTaskType::Discussion,
        public ?CarbonInterface $dueDate = null,
        public ?int $responsibleId = null,
        public array $files = [],
        public bool $isStarted = false,
        public ?int $templateId = null,
    ) {}
}
