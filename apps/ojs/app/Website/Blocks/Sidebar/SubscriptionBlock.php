<?php

namespace App\Website\Blocks\Sidebar;

use App\Models\Subscription;
use App\Payments\Access;
use Illuminate\Http\Request;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Extensions\Contracts\SidebarBlock;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;

/** By which subscription the reader has access, or how to get one. */
final readonly class SubscriptionBlock implements SidebarBlock
{
    public function __construct(private Access $access, private Request $request) {}

    public function key(): string
    {
        return 'subscriptionblockplugin';
    }

    public function title(): string
    {
        return __('plugins.block.subscription.displayName');
    }

    public function view(): string
    {
        return 'components.sidebar.subscription';
    }

    public function data(Journal|Site $owner, ?User $reader): ?array
    {
        if ($owner instanceof Site || $owner->publishing_mode !== PublishingMode::Subscription) {
            return null;
        }

        $own = $reader === null ? null : Subscription::query()
            ->individual()
            ->where('journal_id', $owner->id)
            ->where('user_id', $reader->id)
            ->with('type')
            ->latest('subscription_id')
            ->first();

        return [
            'subscription' => $own,
            'institution' => $this->access->reader($owner, $reader, $this->request->ip())->institution(),
            'ip' => $this->request->ip(),
            'reader' => $reader,
            'subscriptionsUrl' => url("$owner->path/user/subscriptions"),
            'aboutUrl' => url("$owner->path/about/subscriptions"),
        ];
    }
}
