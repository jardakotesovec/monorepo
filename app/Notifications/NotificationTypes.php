<?php

namespace App\Notifications;

use App\Enums\NotificationCategory;
use App\Enums\NotificationType;
use App\Models\Journal;
use App\Plugins\PluginManager;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Str;
use LogicException;

/** All kinds of notifications. A plugin adds its own with Plugin::addNotifications(). */
#[Singleton]
final class NotificationTypes
{
    /** @var array<int, NotificationKind> by their number */
    private array $types;

    /** @var array<int, string> the plugin that a number belongs to */
    private array $owners = [];

    public function __construct(private readonly PluginManager $plugins)
    {
        $this->types = array_column(NotificationType::cases(), null, 'value');
    }

    /** @param class-string<NotificationKind> $enum */
    public function add(string $enum, string $plugin): void
    {
        foreach ($enum::cases() as $type) {
            if (isset($this->types[$type->value])) {
                throw new LogicException("The number [$type->value] of the notification [$type->name] is in use already.");
            }

            $this->types[$type->value] = $type;
            $this->owners[$type->value] = $plugin;
        }
    }

    public function find(int $number): ?NotificationKind
    {
        return $this->types[$number] ?? null;
    }

    /** In the API: "newTask", and "funding:reportDue" for one of a plugin. */
    public function nameOf(NotificationKind $type): string
    {
        $plugin = $this->owners[$type->value] ?? null;

        return ($plugin === null ? '' : "$plugin:").Str::camel($type->name);
    }

    /** @return list<int> the numbers of those that appear in the application */
    public function listed(): array
    {
        return array_keys(array_filter($this->types, fn (NotificationKind $type) => $type->isListed()));
    }

    /** @return list<NotificationKind> what users of this journal can turn off, in the order of the categories */
    public function optionalIn(Journal $journal): array
    {
        $ofPlugins = array_filter(
            array_intersect_key($this->types, $this->owners),
            fn (NotificationKind $type) => $this->plugins->isActive($this->owners[$type->value], $journal),
        );

        return array_merge(...array_map(fn (NotificationCategory $category) => [
            ...$category->types(),
            ...array_values(array_filter($ofPlugins, fn (NotificationKind $type) => $type->category() === $category)),
        ], NotificationCategory::cases()));
    }
}
