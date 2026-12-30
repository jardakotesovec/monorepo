<?php

namespace Pkp\Core\Mail;

use Attribute;
use Closure;
use ReflectionClass;

/**
 * A public method whose result can be used in the text of an email: submissionTitle()
 * fills {$submissionTitle}. It is called only if a text has the placeholder.
 *
 * A string is escaped, an HtmlString is inserted as it is. Null means that there
 * is nothing to say; the placeholder stays, so that the writer notices.
 */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class Variable
{
    /**
     * @param  string|null  $description  translation key, null if it only keeps older texts working
     * @param  bool  $secret  opens something for whoever has it. The log keeps the placeholder.
     */
    public function __construct(public ?string $description = null, public bool $secret = false) {}

    /**
     * @param  class-string  $class
     * @return array<string, self> by name
     */
    public static function in(string $class): array
    {
        static $found = [];

        if (! isset($found[$class])) {
            $found[$class] = [];

            foreach (new ReflectionClass($class)->getMethods() as $method) {
                foreach ($method->getAttributes(self::class) as $attribute) {
                    $found[$class][$method->getName()] = $attribute->newInstance();
                }
            }
        }

        return $found[$class];
    }

    /**
     * For people who write a text. Those without a description are left out.
     *
     * @param  array<string, self>  $variables  by name
     * @return list<array{name: string, description: string}>
     */
    public static function describe(array $variables): array
    {
        return collect($variables)
            ->filter(fn (self $variable) => $variable->description !== null)
            ->map(fn (self $variable, string $name) => ['name' => $name, 'description' => __($variable->description)])
            ->sortBy('name')
            ->values()
            ->all();
    }

    /** @return array<string, Closure(): mixed> by name */
    public static function valuesOf(object $source): array
    {
        return array_map(
            fn (string $name) => fn () => $source->$name(),
            array_combine($names = array_keys(self::in($source::class)), $names),
        );
    }
}
