<?php

namespace Pkp\Core\Enums;

/**
 * What a user group is for. The numbers are stored in user_groups.role_id.
 *
 * A context can have several groups with the same role, e.g. "Context editor"
 * and "Production editor" are both managers. What a role allows is listed in
 * Pkp\Core\Access\PermissionMatrix and nowhere else.
 */
enum Role: int
{
    case SiteAdmin = 1;
    case Manager = 16;
    case SectionEditor = 17;
    case Reviewer = 4096;
    case Assistant = 4097;
    case Author = 65536;
    case Reader = 1048576;
    case SubscriptionManager = 2097152;

    /** The level of the groups with this role, as on the page of the roles. */
    public function label(): string
    {
        return __(match ($this) {
            self::SiteAdmin => 'user.role.siteAdmin',
            self::Manager => 'user.role.manager',
            self::SectionEditor => 'user.role.subEditor',
            self::Reviewer => 'user.role.reviewer',
            self::Assistant => 'user.role.assistant',
            self::Author => 'user.role.author',
            self::Reader => 'user.role.reader',
            self::SubscriptionManager => 'user.role.subscriptionManager',
        });
    }

    /** Roles that work on submissions of others. */
    public function isEditorial(): bool
    {
        return in_array($this, [self::Manager, self::SectionEditor, self::Assistant], true);
    }

    /** Roles that decide on submissions, or recommend a decision. */
    public function decides(): bool
    {
        return $this === self::Manager || $this === self::SectionEditor;
    }

    /** @return list<self> those that decide */
    public static function deciding(): array
    {
        return array_values(array_filter(self::cases(), fn (self $role) => $role->decides()));
    }

    /** People may take these roles on their own, if the context wants it. */
    public function allowsSelfRegistration(): bool
    {
        return in_array($this, [self::Author, self::Reviewer, self::Reader], true);
    }

    /**
     * The stages of the workflow in which people with this role can take part.
     *
     * @return list<WorkflowStage>
     */
    public function possibleStages(): array
    {
        return match ($this) {
            self::Reviewer => WorkflowStage::reviews(),
            self::SiteAdmin, self::Reader, self::SubscriptionManager => [],
            default => WorkflowStage::configurable(),
        };
    }
}
