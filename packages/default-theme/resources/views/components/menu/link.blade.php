@use('Pkp\Core\Enums\NavigationMenuItemType')
@props([
    /** @var Pkp\Core\Website\MenuEntry */
    'item',
    /** Of new notifications, beside the link to the dashboard */
    'showsCount' => false,
])

@if ($item->type === NavigationMenuItemType::Logout->value)
    {{-- A form, because no link may change something. --}}
    <form method="post" action="{{ $item->url }}">
        @csrf
        <button type="submit">{{ $item->title }}</button>
    </form>
@else
    <a href="{{ $item->url }}" @if ($frame->isCurrent($item->url)) aria-current="page" @endif>
        {{ $item->title }}
        @if ($showsCount && $item->type === NavigationMenuItemType::Dashboard->value)
            <span class="task_count">{{ $frame->unreadNotifications }}</span>
        @endif
    </a>
@endif
