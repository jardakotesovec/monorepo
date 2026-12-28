<?php

namespace App\Website;

use App\Enums\NavigationMenuItemType;
use App\Models\Journal;
use App\Models\NavigationMenuItem;
use App\Models\Site;
use Illuminate\Http\Request;

/** A page that the managers wrote themselves, as the item of a menu. */
final readonly class CustomPage
{
    /** What the managers can write instead of the present names and addresses. */
    private const array PLACEHOLDERS = [
        '{$contactName}' => 'contact_name',
        '{$contactEmail}' => 'contact_email',
        '{$supportName}' => 'support_name',
        '{$supportPhone}' => 'support_phone',
        '{$supportEmail}' => 'support_email',
    ];

    private const array PAGES = [
        'admin', 'announcement', 'api', 'article', 'authorDashboard', 'catalog', 'dashboard', 'decision', 'dois', 'gateway',
        'index', 'information', 'install', 'invitation', 'issue', 'libraryFiles', 'login', 'logout', 'management', 'notification',
        'oai', 'orcid', 'payment', 'payments', 'reviewer', 'search', 'sitemap', 'stats', 'submission', 'submissions',
        'unsubscribe', 'user', 'workflow',
    ];

    /** Not the whole of about/, where journals like to have pages of their own. */
    private const array ABOUT_PAGES = [
        'about', 'about/contact', 'about/editorialHistory', 'about/editorialMasthead', 'about/privacy',
        'about/submissions', 'about/subscriptions', 'about/aboutThisPublishingSystem',
    ];

    private function __construct(public string $title, public string $content) {}

    /** The one at the address of the request. */
    public static function requested(Request $request, Journal|Site $owner): ?self
    {
        return self::at(implode('/', array_slice($request->segments(), 1)), $owner);
    }

    /** Null if there is none at this address. */
    public static function at(string $path, Journal|Site $owner): ?self
    {
        $item = NavigationMenuItem::query()
            ->ofOwner($owner)
            ->where('type', NavigationMenuItemType::Custom->value)
            ->where('path', trim($path, '/'))
            ->orderBy('navigation_menu_item_id')
            ->first();

        return $item === null ? null : self::of($item, $owner);
    }

    /** Also of an item that is not saved yet, to look at it. */
    public static function of(NavigationMenuItem $item, Journal|Site $owner): self
    {
        $values = $owner instanceof Journal
            ? array_map(fn (string $name) => e($owner->getAttribute($name)), self::PLACEHOLDERS)
            : [];

        return new self($item->displayTitle(), strtr((string) $item->content->best(), $values));
    }

    /** Whether the application has a page of its own at this address, which the custom one would hide or never replace. */
    public static function isTaken(string $path): bool
    {
        return in_array(strtolower(strtok($path, '/')), array_map(strtolower(...), self::PAGES), true)
            || in_array(strtolower($path), array_map(strtolower(...), self::ABOUT_PAGES), true);
    }
}
