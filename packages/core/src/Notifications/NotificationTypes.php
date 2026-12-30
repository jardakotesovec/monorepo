<?php

namespace Pkp\Core\Notifications;

use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Str;
use LogicException;
use Pkp\Core\Enums\NotificationCategory;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Context;
use Pkp\Core\Plugins\PluginManager;

/** All kinds of notifications. An application adds its own in a provider, a plugin with Plugin::addNotifications(). */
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

    /**
     * @param  class-string<NotificationKind>  $enum
     * @param  string|null  $plugin  null for those of the application itself
     */
    public function add(string $enum, ?string $plugin = null): void
    {
        foreach ($enum::cases() as $type) {
            if (isset($this->types[$type->value])) {
                throw new LogicException("The number [$type->value] of the notification [$type->name] is in use already.");
            }

            $this->types[$type->value] = $type;
            $plugin !== null && $this->owners[$type->value] = $plugin;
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

    /** @return list<NotificationKind> those of the core and of the application, not those of plugins */
    public function ofCategory(NotificationCategory $category): array
    {
        // Nobody is told about reviews where there are none.
        if ($category === NotificationCategory::Reviewing && WorkflowStage::reviews() === []) {
            return [];
        }

        $ofApplication = array_filter(
            array_diff_key($this->types, $this->owners),
            fn (NotificationKind $type) => ! $type instanceof NotificationType && $type->category() === $category,
        );

        return [...$category->types(), ...array_values($ofApplication)];
    }

    /** @return list<NotificationKind> what users of this context can turn off, in the order of the categories */
    public function optionalIn(Context $context): array
    {
        $ofPlugins = array_filter(
            array_intersect_key($this->types, $this->owners),
            fn (NotificationKind $type) => $this->plugins->isActive($this->owners[$type->value], $context),
        );

        return array_merge(...array_map(fn (NotificationCategory $category) => [
            ...$this->ofCategory($category),
            ...array_values(array_filter($ofPlugins, fn (NotificationKind $type) => $type->category() === $category)),
        ], NotificationCategory::cases()));
    }
}
