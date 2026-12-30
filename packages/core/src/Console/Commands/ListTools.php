<?php

namespace Pkp\Core\Console\Commands;

use Pkp\Core\Console\Commands\Concerns\WorksInContext;
use Pkp\Core\Fields\Field;
use Pkp\Core\ImportExport\Import;
use Pkp\Core\ImportExport\Tools;
use Pkp\Core\Models\Context;

final class ListTools extends ApplicationCommand
{
    use WorksInContext;

    protected $signature = 'app:tools {context : Its path in the address, e.g. publicknowledge}';

    protected $description = 'Show what can be imported and exported';

    public function handle(Tools $tools): int
    {
        return $this->inContext(function (Context $context) use ($tools) {
            $rows = [];

            foreach ($tools->all() as $tool) {
                foreach ($tool->operations() as $operation) {
                    $options = array_map(fn (Field $field) => $field->jsonName(), $operation->options($context, null));
                    $rows[] = [self::named($operation instanceof Import ? 'import' : 'export'), $tool->name(), $operation->name(), $operation->title(), implode(', ', $options)];
                }
            }

            $this->table(['Command', 'Tool', 'Operation', '', 'Options'], $rows);

            return self::SUCCESS;
        });
    }
}
