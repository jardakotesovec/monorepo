<?php

namespace App\Website;

use App\Models\Journal;
use App\Models\Site;
use App\Models\User;
use App\Support\Localized;
use App\Website\Blocks\ShownBlock;

/** What is around the content of every public page. The layouts get it as `$frame`, see SiteComposer. */
final readonly class Frame
{
    /**
     * @param  array{url: string, altText: string|null, width: int|null, height: int|null}|null  $logo
     * @param  array{url: string, altText: string|null, width: int|null, height: int|null}|null  $homepageImage  only on the home page
     * @param  array{url: string}|null  $favicon
     * @param  list<string>  $styleSheets  addresses
     * @param  array<string, list<MenuEntry>>  $menus  by area
     * @param  list<PageLanguage>  $languages
     * @param  list<ShownBlock>  $sidebar
     */
    public function __construct(
        public Journal|Site $owner,
        public string $name,
        public string $homeUrl,
        public string $searchUrl,
        public Localized $description,
        public ?array $logo,
        public ?array $homepageImage,
        public ?array $favicon,
        public array $styleSheets,
        private array $menus,
        public ?User $reader,
        /** Somebody works as this reader, see Impersonation. */
        public bool $isImpersonated,
        public int $unreadNotifications,
        public array $languages,
        public array $sidebar,
        public bool $isHome,
        /** Of this page, without a query. */
        private string $address,
    ) {}

    public function journal(): ?Journal
    {
        return $this->owner instanceof Journal ? $this->owner : null;
    }

    /** @return list<MenuEntry> */
    public function menu(string $area): array
    {
        return $this->menus[$area] ?? [];
    }

    public function hasPrivacyStatement(): bool
    {
        return ! PrivacyStatement::of($this->owner)->isEmpty();
    }

    /** Address of a page of this journal or site, e.g. `$frame->url('about/privacy')`. */
    public function url(string $path): string
    {
        return url(($this->owner->path ?? 'index')."/$path");
    }

    /** Whether a link leads to the page that is shown. */
    public function isCurrent(string $url): bool
    {
        return strtok($url, '?') === $this->address;
    }

    /** Long names are written smaller. */
    public function nameSize(): string
    {
        $length = mb_strlen($this->name);

        return match (true) {
            $length <= 20 => 'xs',
            $length <= 40 => 'sm',
            $length <= 80 => 'md',
            default => 'lg',
        };
    }
}
