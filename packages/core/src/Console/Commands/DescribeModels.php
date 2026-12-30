<?php

namespace Pkp\Core\Console\Commands;

use Closure;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\File;
use Pkp\Core\Application\ApplicationDefinition;
use ReflectionClass;

/**
 * Writes for IDEs and PHPStan what the models of the core have in this application, `$publication->chapters`. Composer runs
 * it. Run it again after a change of ApplicationDefinition::relations(). Nothing loads the file.
 */
final class DescribeModels extends Command
{
    protected $signature = 'core:models';

    protected $description = 'Write the relations and columns that this application adds to the models of the core into vendor/_models.php, for IDEs';

    /** Other casts are classes, those of enums. */
    private const array TYPES = [
        'boolean' => 'bool', 'integer' => 'int', 'float' => 'float', 'array' => 'array', 'date' => '\Illuminate\Support\Carbon|null', 'datetime' => '\Illuminate\Support\Carbon|null',
    ];

    public function handle(ApplicationDefinition $application): void
    {
        $classes = [];
        $imports = [];

        foreach (array_unique([...array_keys($application->relations()), ...array_keys($application->casts())]) as $model) {
            $class = new ReflectionClass($model);
            $relations = $application->relations()[$model] ?? [];
            $casts = $application->casts()[$model] ?? [];
            // The comment here takes the place of the one in the class, so its short names need the same imports.
            preg_match_all('/^\s*\* (@(?:property|method|mixin).*)$/m', (string) $class->getDocComment(), $own);
            preg_match_all('/^use \S+( as \w+)?;$/m', File::get((string) $class->getFileName()), $used);
            $imports[$class->getNamespaceName()] = array_unique([...$imports[$class->getNamespaceName()] ?? [], ...$used[0]]);
            $lines = [
                ...$own[1],
                ...array_map(fn (string $column, string $cast) => '@property '.(self::TYPES[$cast] ?? "\\$cast|null")." \$$column", array_keys($casts), $casts),
                ...array_merge(...array_map($this->describe(...), array_fill(0, count($relations), $model), array_keys($relations), $relations)),
            ];
            $classes[$class->getNamespaceName()][] = "    /**\n".implode('', array_map(fn (string $line) => "     * $line\n", $lines))
                ."     */\n    final class {$class->getShortName()} extends \\{$class->getParentClass()->name} {}\n";
        }

        File::put(base_path('vendor/_models.php'), "<?php\n\n/* Written by `php artisan core:models`. For IDEs and PHPStan, never loaded. */\n\n".implode("\n", array_map(
            fn (string $namespace, array $models) => "namespace $namespace {\n".implode("\n", $imports[$namespace])."\n\n".implode("\n", $models)."}\n",
            array_keys($classes),
            $classes,
        )));
    }

    /**
     * @param  class-string<Model>  $model
     * @param  Closure  $relation  Chapter::of(...)
     * @return list<string>
     */
    private function describe(string $model, string $name, Closure $relation): array
    {
        $relation = Relation::noConstraints(fn () => $relation(new $model));
        $related = '\\'.$relation->getRelated()::class;
        $isOne = $relation instanceof BelongsTo || $relation instanceof HasOne;

        return [
            '@property-read '.($isOne ? "$related|null" : "\\Illuminate\\Database\\Eloquent\\Collection<int, $related>")." \$$name",
            '@method \\'.$relation::class."<$related, \\$model> $name()",
        ];
    }
}
