<?php

namespace Example;

use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Plugins\Plugin;

final class ExamplePlugin extends Plugin
{
    /** @var list<string> */
    public static array $heard = [];

    public static function settings(): array
    {
        return [
            Field::string('greeting')->localized(),
            Field::integer('limit')->default(5),
            Field::string('size')->label('common.name')->options(['small' => 'common.yes', 'large' => 'common.no']),
            Field::list('places')->options(['top' => 'common.yes', 'bottom' => 'common.no'])->default([]),
            Field::string('api_key')->encrypted()->hidden()->rules('required'),
            Field::string('last_run')->hidden()->readOnly(),
        ];
    }

    public function boot(): void
    {
        $this->addFields(Category::class, Field::string('example_code')->rules('max:10'));
        $this->listen(ExampleEvent::class, function (ExampleEvent $event) {
            self::$heard[] = "$event->text {$this->setting('limit')}";
        });
        $this->repeat('greet', 'daily', function (Journal $journal) {
            self::$heard[] = "$journal->path {$this->setting('limit')}";
        });
        $this->extend(ExampleContract::class, ExampleImplementation::class);
    }
}
